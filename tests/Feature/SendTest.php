<?php

use Bernskiold\LaravelAccessReview\Exceptions\MissingRecipients;
use Bernskiold\LaravelAccessReview\Facades\AccessReview;
use Bernskiold\LaravelAccessReview\Notifications\AccessReviewNotification;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Permission;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

function sentEmail(): Email
{
    $messages = Mail::mailer('array')->getSymfonyTransport()->messages();

    expect($messages)->toHaveCount(1);

    return $messages->first()->getOriginalMessage();
}

it('sends one e-mail to all the recipients, with the CSV file', function () {
    $this->travelTo('2027-01-01 08:00:00');
    config(['access-review.url' => 'https://app.example.com/admin/users']);

    Permission::findOrCreate('publish posts');
    user('Ada Lovelace', 'Administrator');
    user('Grace Hopper')->givePermissionTo('publish posts');

    $this->artisan('access-review:send')->assertSuccessful();

    $email = sentEmail();

    expect(array_map(fn (Address $address) => $address->getAddress(), $email->getTo()))->toBe(['security@example.com', 'cto@example.com'])
        ->and($email->getSubject())->toBe('Access review Q1 2027: Acme')
        ->and($email->getHtmlBody())->toContain('Administrator (1)', 'Ada Lovelace', 'ada.lovelace@example.com', 'publish posts', 'href="https://app.example.com/admin/users"')
        ->and($email->getTextBody())->toContain('| Ada Lovelace (ada.lovelace@example.com) |')
        ->and($email->getAttachments()[0]->getFilename())->toBe('access-review-2027-01-01.csv')
        ->and($email->getAttachments()[0]->getBody())->toContain('Ada Lovelace', 'Grace Hopper');
});

it('does not let a name change the e-mail', function () {
    $name = '[Click](https://evil.test) | **x** <img src=x>';
    user($name, 'Editor', ['email' => 'eve@example.com']);

    AccessReview::send();

    expect(sentEmail()->getHtmlBody())
        ->toContain('[Click](https://evil.test) | **x** &lt;img src=x&gt;')
        ->not->toContain('href="https://evil.test"', '<img src=x>')
        ->and(sentEmail()->getTextBody())->toContain($name);
});

it('limits the users in the e-mail, but not in the CSV file', function () {
    config(['access-review.users_per_role' => 1]);
    user('Ada Lovelace', 'Editor');
    user('Grace Hopper', 'Editor');
    user('Joan Clarke', 'Editor');

    AccessReview::send();

    expect(sentEmail()->getHtmlBody())->toContain('Editor (3)', 'Ada Lovelace', 'and 2 more')->not->toContain('Grace Hopper')
        ->and(sentEmail()->getAttachments()[0]->getBody())->toContain('Grace Hopper', 'Joan Clarke');
});

it('warns about roles that do not exist or are not in the review', function () {
    config(['access-review.roles' => ['Editor', 'Auditor']]);
    user('Ada Lovelace', 'Editor');
    user('Grace Hopper', 'Customer');

    AccessReview::send();

    expect(sentEmail()->getHtmlBody())
        ->toContain('do not exist: Auditor.', 'does not include these roles: Customer.');
});

it('sends to each channel that has a recipient', function () {
    Notification::fake();
    config(['access-review.recipients.slack' => '#security']);

    AccessReview::send();

    Notification::assertSentOnDemand(
        AccessReviewNotification::class,
        fn ($notification, array $channels, AnonymousNotifiable $notifiable) => $channels === ['mail', 'slack']
            && $notifiable->routes === ['mail' => ['security@example.com', 'cto@example.com'], 'slack' => '#security'],
    );
});

it('fails if there are no recipients', function () {
    config(['access-review.recipients' => ['mail' => ' , ', 'slack' => null]]);

    AccessReview::send();
})->throws(MissingRecipients::class);

it('shows the review and warns about missing recipients with --dry-run', function () {
    Notification::fake();
    config(['access-review.recipients' => []]);
    user('Ada Lovelace', 'Editor');

    $this->artisan('access-review:send', ['--dry-run' => true])
        ->expectsOutputToContain('Ada Lovelace')
        ->expectsOutputToContain('has no recipients')
        ->assertSuccessful();

    Notification::assertNothingSent();
});

<?php

use Bernskiold\LaravelAccessReview\Exceptions\MissingRecipients;
use Bernskiold\LaravelAccessReview\Facades\AccessReview;
use Bernskiold\LaravelAccessReview\Notifications\AccessReviewNotification;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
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
        ->and($email->getTextBody())->toContain("## Administrator (1)\n\n- **Ada Lovelace** (ada.lovelace@example.com)\n", "- **Grace Hopper** (grace.hopper@example.com)  \n  publish posts\n")
        ->and($email->getAttachments()[0]->getFilename())->toBe('access-review-2027-01-01.csv')
        ->and($email->getAttachments()[0]->getBody())->toContain('Ada Lovelace', 'Grace Hopper');
});

it('does not let a name change the e-mail', function () {
    $name = '[Click](https://evil.test) | **x** <img src=x>';
    user($name, 'Editor', ['email' => 'eve@example.com']);

    AccessReview::send();

    expect(sentEmail()->getHtmlBody())
        ->toContain('[Click](https://evil.test) | **x** &lt;img src=x&gt;</strong>')
        ->not->toContain('href="https://evil.test"', '<img src=x>')
        ->and(sentEmail()->getTextBody())->toContain($name);
});

it('lists the users of the smallest roles first, and gives a number for the other roles', function () {
    config(['access-review.users_in_mail' => 5, 'access-review.columns' => ['Active' => 'is_active']]);
    user('Ada Lovelace', 'Administrator');
    user('Grace Hopper', 'Editor');
    user('Joan Clarke', 'Editor');
    user('Alan Turing', 'Author');
    user('Edsger Dijkstra', 'Author');
    Role::findOrCreate('Viewer');

    AccessReview::send();

    expect(sentEmail()->getTextBody())
        ->toContain('Administrator (1)', "- **Ada Lovelace** (ada.lovelace@example.com)  \n  Active: Yes\n", "## Author (2)\n\n- **Alan Turing**")
        ->toContain('shows the users of these roles: Editor (2).', 'No users have these roles: Viewer.')
        ->not->toContain('Grace Hopper', '## Editor', '## Viewer')
        ->and(sentEmail()->getAttachments()[0]->getBody())->toContain('Grace Hopper', 'Joan Clarke');
});

it('sends an e-mail that Gmail does not cut off', function (int $usersInRole) {
    config(['access-review.columns' => ['Active' => 'is_active', 'Last login' => 'last_login_at', 'Created' => 'created_at']]);

    foreach (range(1, 99) as $number) {
        user("Person With A Long Name {$number}", 'Role '.intdiv($number - 1, $usersInRole));
    }

    foreach (range(1, 100) as $number) {
        user("Person {$number}", 'Large role');
        Role::findOrCreate("Role without users {$number}");
    }

    AccessReview::send();

    expect(strlen(sentEmail()->getHtmlBody()))->toBeLessThan(102_000)
        ->and(sentEmail()->getHtmlBody())->toContain('Person With A Long Name 1<', 'Large role (100)');
})->with(['many small roles' => 1, 'one role' => 99]);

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
        ->expectsOutputToContain('The access review has no recipients')
        ->assertSuccessful();

    Notification::assertNothingSent();
});

it('warns about missing recipients in the language of the application', function () {
    app()->setLocale('sv');
    config(['access-review.recipients' => []]);

    $this->artisan('access-review:send', ['--dry-run' => true])
        ->expectsOutputToContain('Behörighetsgranskningen har inga mottagare')
        ->assertSuccessful();
});

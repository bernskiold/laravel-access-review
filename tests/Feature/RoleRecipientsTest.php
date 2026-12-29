<?php

use Bernskiold\LaravelAccessReview\Facades\AccessReview;
use Bernskiold\LaravelAccessReview\Notifications\AccessReviewNotification;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

/**
 * @return array<string, Email> The recipients => the e-mail.
 */
function emailsByRecipient(): array
{
    return Mail::mailer('array')->getSymfonyTransport()->messages()
        ->map(fn (SentMessage $message) => $message->getOriginalMessage())
        ->keyBy(fn (Email $email) => implode(',', array_map(fn (Address $address) => $address->getAddress(), $email->getTo())))
        ->all();
}

beforeEach(function () {
    Permission::findOrCreate('publish posts');

    user('Ada Lovelace', 'Administrator')->assignRole(Role::findOrCreate('Editor'));
    user('Grace Hopper', 'Editor')->givePermissionTo('publish posts');
    user('Joan Clarke', 'finance-reader');
    user('Alan Turing', 'finance-admin');
});

it('sends each role to its recipients, and all the roles to the main recipients', function () {
    config(['access-review.roles' => [
        '*',
        'Editor' => 'editors@example.com, cfo@example.com',
        'finance-*' => ['cfo@example.com'],
    ]]);

    AccessReview::send();

    $emails = emailsByRecipient();

    expect(array_keys($emails))->toBe(['security@example.com,cto@example.com', 'editors@example.com', 'cfo@example.com']);

    [$main, $editors, $cfo] = array_values($emails);

    expect($main->getTextBody())
        ->toContain('4 users', 'Administrator (1)', 'Editor (2)', 'finance-admin (1)', 'finance-reader (1)', 'publish posts')
        ->not->toContain('only the roles');

    expect($editors->getTextBody())
        ->toContain('2 users', 'only the roles', 'Editor (2)', 'Ada Lovelace', 'Grace Hopper')
        ->not->toContain('Administrator', 'finance', 'publish posts', 'Joan Clarke');

    expect($editors->getAttachments()[0]->getBody())
        ->toContain('Role,Editor')
        ->not->toContain('Administrator', 'publish posts', 'Joan Clarke');

    expect($cfo->getTextBody())
        ->toContain('4 users', 'Editor (2)', 'finance-admin (1)', 'finance-reader (1)')
        ->not->toContain('Administrator');
});

it('reviews a role with recipients without a wildcard, and a role whose recipient is empty', function () {
    config(['access-review.roles' => ['Editor' => ['mail' => 'editors@example.com'], 'Administrator' => null]]);

    $review = AccessReview::send();

    expect($review->roles)->toBe(['Administrator', 'Editor'])
        ->and($review->excludedRoles)->toBe(['finance-admin', 'finance-reader'])
        ->and(array_keys(emailsByRecipient()))->toBe(['security@example.com,cto@example.com', 'editors@example.com']);
});

it('sends a role to a recipient of a different channel', function () {
    Notification::fake();
    config(['access-review.roles' => ['*', 'Editor' => ['slack' => '#editors']]]);

    AccessReview::send();

    Notification::assertSentOnDemand(
        AccessReviewNotification::class,
        fn (AccessReviewNotification $notification, array $channels, AnonymousNotifiable $notifiable) => $notifiable->routes === ['slack' => '#editors']
            && $notification->review->roles === ['Editor'],
    );
});

it('does not send a second review to a main recipient', function () {
    config(['access-review.roles' => ['*', 'Editor' => 'cto@example.com']]);

    AccessReview::send();

    expect(array_keys(emailsByRecipient()))->toBe(['security@example.com,cto@example.com']);
});

it('names a role with recipients that does not exist, and sends no empty review', function () {
    config(['access-review.roles' => ['*', 'Edtior' => 'editors@example.com']]);

    $review = AccessReview::send();

    expect($review->unknownRoles)->toBe(['Edtior'])
        ->and(array_keys(emailsByRecipient()))->toBe(['security@example.com,cto@example.com']);
});

it('shows who gets which roles with --dry-run', function () {
    config(['access-review.roles' => ['*', 'finance-*' => 'cfo@example.com']]);

    $this->artisan('access-review:send', ['--dry-run' => true])
        ->expectsOutputToContain('cto@example.com')
        ->expectsOutputToContain('cfo@example.com')
        ->assertSuccessful();

    expect(emailsByRecipient())->toBe([]);
});

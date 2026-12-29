<?php

use Bernskiold\LaravelAccessReview\Tests\Fixtures\User;
use Bernskiold\LaravelAccessReview\Tests\TestCase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Role;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

uses(TestCase::class)->in(__DIR__);

/**
 * @param  array<string, mixed>  $attributes
 */
function user(string $name, ?string $role = null, array $attributes = []): User
{
    $user = User::query()->create([
        'name' => $name,
        'email' => str($name)->slug('.').'@example.com',
        ...$attributes,
    ]);

    if ($role !== null) {
        $user->assignRole(Role::findOrCreate($role));
    }

    return $user;
}

/**
 * @return Collection<int, Email>
 */
function sentMessages(): Collection
{
    return Mail::mailer('array')->getSymfonyTransport()->messages()
        ->map(fn (SentMessage $message) => $message->getOriginalMessage());
}

/**
 * @return array<string, Email> The recipients => the e-mail.
 */
function emailsByRecipient(): array
{
    return sentMessages()
        ->keyBy(fn (Email $email) => implode(',', array_map(fn (Address $address) => $address->getAddress(), $email->getTo())))
        ->all();
}

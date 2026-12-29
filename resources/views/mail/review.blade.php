@use(Bernskiold\LaravelAccessReview\Support\MarkdownText)
<x-mail::message>
# {{ MarkdownText::escape($review->title()) }}

{{ trans_choice('access-review::access-review.summary', count($review->users)) }}
@if ($review->partial)

{{ __('access-review::access-review.partial') }}
@endif

1. {{ __('access-review::access-review.steps.needed') }}
2. {{ __('access-review::access-review.steps.correct') }}
3. {{ __('access-review::access-review.steps.remove') }}
4. {{ __('access-review::access-review.steps.record') }}

@if ($url)
<x-mail::button :url="$url">
{{ __('access-review::access-review.action') }}
</x-mail::button>
@endif

@if ($review->unknownRoles !== [])
<x-mail::panel>
{!! __('access-review::access-review.unknown_roles', ['roles' => MarkdownText::list($review->unknownRoles)]) !!}
</x-mail::panel>
@endif

@if ($review->hiddenUsers > 0)
<x-mail::panel>
{{ trans_choice('access-review::access-review.hidden_users', $review->hiddenUsers) }}
</x-mail::panel>
@endif

@foreach ($review->roles as $role)
@include('access-review::mail.users', ['heading' => $role, 'users' => $review->usersWithRole($role), 'withPermissions' => false])

@endforeach
@if ($review->usersWithDirectPermissions() !== [])
@include('access-review::mail.users', ['heading' => __('access-review::access-review.direct_permissions'), 'users' => $review->usersWithDirectPermissions(), 'withPermissions' => true])

@endif
@if ($review->excludedRoles !== [])
{!! __('access-review::access-review.excluded_roles', ['roles' => MarkdownText::list($review->excludedRoles)]) !!}

@endif
<x-mail::subcopy>
{!! __('access-review::access-review.footer', ['app' => MarkdownText::escape($review->app), 'environment' => MarkdownText::escape($review->environment), 'date' => $review->date->format('Y-m-d H:i')]) !!}
</x-mail::subcopy>
</x-mail::message>

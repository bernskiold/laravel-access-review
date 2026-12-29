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

@foreach ($groups as $group)
@if ($group['listed'])
## {{ MarkdownText::escape($group['heading']) }}

@foreach ($group['users'] as $user)
- **{{ MarkdownText::escape($user->name) }}** ({{ MarkdownText::escape($user->email) }}){!! MarkdownText::details($user, $group['direct']) !!}
@endforeach

@endif
@endforeach
@if ($unlisted !== [])
{!! __('access-review::access-review.unlisted_roles', ['roles' => MarkdownText::list($unlisted)]) !!}

@endif
@if ($emptyRoles !== [])
{!! __('access-review::access-review.empty_roles', ['roles' => MarkdownText::list($emptyRoles)]) !!}

@endif
@if ($review->deletedUsers > 0)
{{ trans_choice('access-review::access-review.deleted_users', $review->deletedUsers) }}

@endif
@if ($review->excludedRoles !== [])
{!! __('access-review::access-review.excluded_roles', ['roles' => MarkdownText::list($review->excludedRoles)]) !!}

@endif
<x-mail::subcopy>
{!! __('access-review::access-review.footer', ['app' => MarkdownText::escape($review->app), 'environment' => MarkdownText::escape($review->environment), 'date' => $review->date->format('Y-m-d H:i')]) !!}
</x-mail::subcopy>
</x-mail::message>

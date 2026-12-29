@use(Bernskiold\LaravelAccessReview\Support\MarkdownText)
@php
    $columns = [
        __('access-review::access-review.columns.user'),
        ...$review->columns,
        ...($withPermissions ? [__('access-review::access-review.columns.permissions')] : []),
    ];
@endphp
## {!! __('access-review::access-review.heading', ['name' => MarkdownText::escape($heading), 'count' => count($users)]) !!}

@if ($users === [])
{{ __('access-review::access-review.no_users') }}
@else
<x-mail::table>
|@foreach ($columns as $column) {{ MarkdownText::escape($column) }} |@endforeach

|@foreach ($columns as $column) :--- |@endforeach

@foreach (array_slice($users, 0, $limit) as $user)
| {{ MarkdownText::escape($user->name) }} ({{ MarkdownText::escape($user->email) }}) |@foreach ($user->details as $detail) {{ MarkdownText::escape($detail) }} |@endforeach @if ($withPermissions){{ MarkdownText::list($user->permissions) }} |@endif

@endforeach
</x-mail::table>
@if (count($users) > $limit)

{{ __('access-review::access-review.more_users', ['count' => count($users) - $limit]) }}
@endif
@endif

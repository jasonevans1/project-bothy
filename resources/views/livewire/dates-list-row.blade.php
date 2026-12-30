<li wire:key="event-{{ $event->id }}" class="rounded-lg border border-zinc-200 p-3 dark:border-zinc-700">
    <div class="break-words font-medium">{{ $event->title }}</div>
    <div class="flex flex-wrap gap-x-3 text-sm">
        <span>{{ __($event->type->label()) }}</span>
        <span>{{ $event->date->format('D j M') }}</span>
        @if ($time = $event->timeLabel())
            <span>{{ $time }}</span>
        @endif
        <span>{{ $event->trip->relativeDay($event->date) }}</span>
        @if ($event->type === \App\Enums\EventType::Personal && $event->owner)
            <span>{{ $event->owner->user->name }}</span>
        @endif
    </div>
    @if ($event->idea)
        <a class="block min-h-11 break-words py-2 text-sm underline" href="{{ route('trips.ideas.show', [$event->trip, $event->idea]) }}">{{ $event->idea->title }}</a>
    @endif
    @if ($event->system_key)
        <div class="text-sm">{{ __('Set in trip settings') }}</div>
    @else
        @can('update', $event)
            <a class="inline-flex min-h-11 items-center text-sm underline" href="{{ route('trips.dates.edit', [$event->trip, $event]) }}">{{ __('Edit') }}</a>
        @endcan
    @endif
</li>

<div class="mx-auto max-w-5xl space-y-6">
    <header>
        <flux:heading size="xl" class="break-words">{{ $trip->name }}</flux:heading>
        <flux:text>{{ $trip->dateLabel() }}</flux:text>
        @if (($days = $trip->daysToGo()) !== null)
            <flux:text>{{ trans_choice(':count day to go|:count days to go', $days) }}</flux:text>
        @endif
    </header>

    <section>
        @php($attention = $unvoted + $todos->count() + $events->count())
        <flux:modal.trigger name="attention">
            <flux:button class="min-h-11 w-full justify-between! ps-4 pe-2">
                {{ __('Needs your attention') }}
                <flux:badge size="sm">{{ $attention }}</flux:badge>
            </flux:button>
        </flux:modal.trigger>

        <flux:modal name="attention" class="w-full space-y-4">
            <flux:heading size="lg">{{ __('Needs your attention') }}</flux:heading>
            @if ($attention === 0)
                <p>{{ __('Nothing needs you right now') }}</p>
            @endif
            @if ($unvoted > 0)
                <p>{{ trans_choice(':count idea you haven\'t voted on|:count ideas you haven\'t voted on', $unvoted) }}</p>
                <flux:button variant="primary" class="min-h-11 w-full" :href="route('trips.ideas', [$trip, 'filter' => 'not-voted'])">{{ __('Vote on ideas') }}</flux:button>
            @endif
            @if ($todos->isNotEmpty() || $events->isNotEmpty())
                <ul class="space-y-2">
                    @foreach ($todos as $todo)
                        <li wire:key="todo-{{ $todo->id }}" class="break-words">
                            {{ $todo->title }} · {{ $todo->due_on->format('j M') }}
                            @if ($todo->due_on->toDateString() < $today->toDateString())
                                <flux:badge color="red">{{ __('overdue') }}</flux:badge>
                            @endif
                        </li>
                    @endforeach
                    @foreach ($events as $event)
                        <li wire:key="event-{{ $event->id }}" class="break-words">{{ $event->title }} · {{ $event->date->format('j M') }}</li>
                    @endforeach
                </ul>
            @endif
            <div class="flex flex-wrap gap-x-4 text-sm text-zinc-500 dark:text-zinc-400">
                <a class="flex min-h-11 items-center underline" href="{{ route('trips.todos', $trip) }}">{{ __('All to-dos') }}</a>
                <a class="flex min-h-11 items-center underline" href="{{ route('trips.dates', $trip) }}">{{ __('All dates') }}</a>
            </div>
        </flux:modal>
    </section>

    <section class="space-y-2">
        <flux:heading size="lg">{{ __('Members') }}</flux:heading>
        <ul class="space-y-2">
            @foreach ($members as $member)
                <li wire:key="member-{{ $member->id }}" class="flex items-center gap-2">
                    <span class="size-3 shrink-0 rounded-full {{ $member->color->dotClass() }}"></span>
                    <span class="break-words">{{ $member->user->name }}</span>
                    <flux:badge>{{ $member->isOrganizer() ? __('Organizer') : __('Member') }}</flux:badge>
                </li>
            @endforeach
        </ul>
    </section>

    <livewire:status-blocks :trip="$trip" />

    <section class="space-y-2">
        <flux:heading size="lg">{{ __('Activity') }}</flux:heading>
        @forelse ($activities as $activity)
            <div wire:key="activity-{{ $activity->id }}" class="break-words">
                {{ $activity->summary() }}
                <flux:text inline>{{ $activity->created_at->diffForHumans() }}</flux:text>
            </div>
        @empty
            <flux:text>{{ __('No activity yet') }}</flux:text>
        @endforelse
    </section>
</div>

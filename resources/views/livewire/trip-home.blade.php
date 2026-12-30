<div class="mx-auto max-w-5xl space-y-6">
    <header class="relative overflow-hidden rounded-2xl bg-linear-to-br from-sky-900 to-emerald-900 p-5 pb-20 text-white sm:p-8 sm:pb-24">
        <svg class="absolute inset-x-0 bottom-0 h-16 w-full text-emerald-950 sm:h-20" viewBox="0 0 400 80" preserveAspectRatio="none" fill="currentColor" aria-hidden="true">
            <path opacity=".45" d="M0 80V50L55 22l40 24 65-40 60 42 45-22 60 34 75-40v60z" />
            <path d="M0 80V66l70-20 60 18 80-26 70 26 60-14 60 16v14z" />
        </svg>
        <div class="relative space-y-3">
            <h1 class="text-3xl font-semibold break-words sm:text-4xl">{{ $trip->name }}</h1>
            @if ($trip->description)
                <p class="max-w-prose break-words text-white/90">{{ $trip->description }}</p>
            @endif
            <div class="flex flex-wrap items-center gap-x-6 gap-y-2 font-medium">
                <span class="flex items-center gap-2"><flux:icon.calendar-days class="shrink-0" />{{ $trip->dateLabel() }}</span>
                @if (($days = $trip->daysToGo()) !== null)
                    <span class="flex items-center gap-2 text-xl"><flux:icon.clock class="shrink-0" />{{ trans_choice(':count day to go|:count days to go', $days) }}</span>
                @endif
            </div>
        </div>
    </header>

    <section>
        @php($attention = $unvoted + $todos->count() + $events->count())
        <flux:modal.trigger name="attention">
            <flux:button class="min-h-11 w-full justify-between! ps-4 pe-2">
                {{ __('Needs your attention') }}
                <flux:badge size="sm" :color="$attention > 0 ? 'amber' : null">{{ $attention }}</flux:badge>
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

    <section>
        <flux:modal.trigger name="members">
            <flux:button class="min-h-11 w-full justify-between! ps-4 pe-2">
                {{ __('Members') }}
                <span class="flex items-center gap-1">
                    @foreach ($members as $member)
                        <span class="size-3 shrink-0 rounded-full {{ $member->color->dotClass() }}" aria-hidden="true"></span>
                    @endforeach
                    <flux:badge size="sm" class="ms-1">{{ $members->count() }}</flux:badge>
                </span>
            </flux:button>
        </flux:modal.trigger>

        <flux:modal name="members" class="w-full space-y-4">
            <flux:heading size="lg">{{ __('Members') }}</flux:heading>
            <ul class="space-y-2">
                @foreach ($members as $member)
                    <li wire:key="member-{{ $member->id }}" class="flex items-center gap-2">
                        <span class="size-3 shrink-0 rounded-full {{ $member->color->dotClass() }}"></span>
                        <span class="min-w-0 break-words">{{ $member->user->name }}</span>
                        <flux:badge>{{ $member->isOrganizer() ? __('Organizer') : __('Member') }}</flux:badge>
                    </li>
                @endforeach
            </ul>
        </flux:modal>
    </section>

    <livewire:status-blocks :trip="$trip" />

    <section class="space-y-2">
        <flux:heading size="lg">{{ __('Activity') }}</flux:heading>
        <div class="space-y-3">
            @forelse ($activities as $activity)
                <div wire:key="activity-{{ $activity->id }}" class="text-sm break-words">
                    {{ $activity->summary() }}
                    <flux:text inline>{{ $activity->created_at->diffForHumans() }}</flux:text>
                </div>
            @empty
                <flux:text>{{ __('No activity yet') }}</flux:text>
            @endforelse
        </div>
    </section>
</div>

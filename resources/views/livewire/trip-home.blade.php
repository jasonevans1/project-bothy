@php
    $link = '-my-3 flex min-h-11 shrink-0 items-center text-sm text-zinc-500 underline underline-offset-3 dark:text-zinc-400';
    $row = 'flex items-center justify-between gap-4 border-t border-zinc-200 py-3 dark:border-zinc-700';
    // Small buttons with a 44px tap target.
    $tap = 'shrink-0 after:absolute after:-inset-2';
@endphp
<div class="mx-auto max-w-280 space-y-8 pb-8 sm:pt-2">
    <header class="relative overflow-hidden rounded-2xl bg-linear-to-br from-sky-900 to-emerald-900 p-5 pb-12 text-white sm:px-8 sm:pt-6 sm:pb-10">
        <svg class="absolute inset-x-0 bottom-0 h-12 w-full text-emerald-950" viewBox="0 0 400 80" preserveAspectRatio="none" fill="currentColor" aria-hidden="true">
            <path opacity=".45" d="M0 80V50L55 22l40 24 65-40 60 42 45-22 60 34 75-40v60z" />
            <path d="M0 80V66l70-20 60 18 80-26 70 26 60-14 60 16v14z" />
        </svg>
        <div class="relative flex flex-wrap items-center justify-between gap-x-6 gap-y-2 font-medium sm:flex-nowrap">
            <div class="min-w-0 space-y-1">
                <h1 class="text-3xl font-semibold break-words">{{ $trip->name }}</h1>
                @if ($trip->description)
                    <p class="max-w-prose font-normal break-words text-white/90">{{ $trip->description }}</p>
                @endif
                <p class="flex items-center gap-2"><flux:icon.calendar-days class="size-5 shrink-0" />{{ $trip->dateLabel() }}</p>
            </div>
            @if (($days = $trip->daysToGo()) !== null)
                <p class="flex shrink-0 items-center gap-2 text-xl"><flux:icon.clock class="size-5 shrink-0" />{{ trans_choice(':count day to go|:count days to go', $days) }}</p>
            @endif
        </div>
    </header>

    <div class="grid items-start gap-8 lg:grid-cols-[minmax(0,1fr)_20rem] lg:gap-12">
        <div class="grid min-w-0 gap-10">
            <section class="rounded-lg border border-zinc-200 bg-white px-5 pt-4 dark:border-zinc-700 dark:bg-zinc-800">
                @php($attention = ($unvoted > 0 ? 1 : 0) + $settledBlocks->count() + $todos->count() + $events->count())
                <div class="flex items-center justify-between gap-4 pb-3">
                    <flux:heading size="lg" level="2" class="flex items-center gap-2">
                        {{ __('Needs your attention') }}
                        <flux:badge size="sm" :color="$attention > 0 ? 'amber' : null">{{ $attention }}</flux:badge>
                    </flux:heading>
                    <a class="{{ $link }}" href="{{ route('trips.todos', $trip) }}">{{ __('All to-dos') }}</a>
                </div>

                @if ($attention === 0)
                    <flux:text class="{{ $row }}">{{ __('Nothing needs you right now') }}</flux:text>
                @endif
                @if ($unvoted > 0)
                    <div class="{{ $row }}">
                        <div class="min-w-0">
                            <div class="font-medium text-zinc-800 dark:text-white">{{ trans_choice(':count idea you haven\'t voted on|:count ideas you haven\'t voted on', $unvoted) }}</div>
                            <flux:text>{{ __('Your votes count towards the group score') }}</flux:text>
                        </div>
                        <flux:button size="sm" variant="primary" class="{{ $tap }}" :href="route('trips.ideas', [$trip, 'filter' => 'not-voted'])">{{ __('Vote on ideas') }}</flux:button>
                    </div>
                @endif
                @foreach ($settledBlocks as $block)
                    @php($last = $block->todos->first())
                    <div wire:key="settled-{{ $block->id }}" class="{{ $row }}">
                        <div class="min-w-0 break-words">
                            {{-- ponytail: English plural guess, "Trip dates look" but "Edinburgh hotel looks". --}}
                            <div class="font-medium text-zinc-800 dark:text-white">{{ Str::plural($block->title) === $block->title ? __(':title look settled', ['title' => $block->title]) : __(':title looks settled', ['title' => $block->title]) }}</div>
                            <flux:text>{{ __(':name completed :todo :when', ['name' => $last->done_by === $me->id ? __('You') : ($last->completer?->user->name ?? __('Someone')), 'todo' => $last->title, 'when' => $last->done_at->diffForHumans()]) }}</flux:text>
                        </div>
                        <flux:button size="sm" class="{{ $tap }}" wire:click="completeBlock({{ $block->id }})" :aria-label="__('Mark done').': '.$block->title">{{ __('Mark done') }}</flux:button>
                    </div>
                @endforeach
                @foreach ($todos as $todo)
                    <div wire:key="todo-{{ $todo->id }}" class="{{ $row }}">
                        <div class="min-w-0 break-words">
                            <div class="font-medium text-zinc-800 dark:text-white">{{ $todo->title }}</div>
                            <flux:text>
                                {{ implode(', ', array_filter([$todo->assignee_id ? __('To-do assigned to you') : __('To-do, unassigned'), $todo->due_on ? __('due :date', ['date' => $todo->due_on->format('j M')]) : null])) }}
                                @if ($todo->due_on && $todo->due_on->toDateString() < $today->toDateString())
                                    <flux:badge size="sm" color="red">{{ __('overdue') }}</flux:badge>
                                @endif
                            </flux:text>
                        </div>
                        @if ($todo->assignee_id)
                            <flux:button size="sm" class="{{ $tap }}" wire:click="completeTodo({{ $todo->id }})" :aria-label="__('Mark done').': '.$todo->title">{{ __('Mark done') }}</flux:button>
                        @else
                            <flux:button size="sm" class="{{ $tap }}" wire:click="claimTodo({{ $todo->id }})" :aria-label="__('Assign to me').': '.$todo->title">{{ __('Assign to me') }}</flux:button>
                        @endif
                    </div>
                @endforeach
                @foreach ($events as $event)
                    <div wire:key="event-{{ $event->id }}" class="{{ $row }}">
                        <div class="min-w-0 break-words">
                            <div class="font-medium text-zinc-800 dark:text-white">{{ $event->title }}</div>
                            <flux:text>{{ __($event->type->label()) }} {{ $trip->relativeDay($event->date) }}, {{ $event->date->format('j M') }}</flux:text>
                        </div>
                    </div>
                @endforeach
            </section>

            <livewire:status-blocks :trip="$trip" />
        </div>

        <aside class="grid min-w-0 gap-6 lg:pt-4.25">
            <livewire:dates-calendar :trip="$trip" />

            <section class="border-t border-zinc-200 pt-6 dark:border-zinc-700">
                <div class="flex items-center justify-between gap-4">
                    <flux:heading size="lg" level="2">{{ __('Members') }}</flux:heading>
                    @can('update', $trip)
                        <a class="{{ $link }}" href="{{ route('trips.members', $trip) }}">{{ __('Invite someone') }}</a>
                    @endcan
                </div>
                <ul class="mt-2">
                    @foreach ($members as $member)
                        <li wire:key="member-{{ $member->id }}" class="flex min-h-8 items-center gap-2 text-sm text-zinc-800 dark:text-white">
                            <span class="size-3 shrink-0 rounded-full {{ $member->color->dotClass() }}" aria-hidden="true"></span>
                            <span class="min-w-0 flex-1 break-words">{{ $member->user->name }}</span>
                            @if ($member->isOrganizer())
                                <flux:badge size="sm">{{ __('Organizer') }}</flux:badge>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>

            <section class="border-t border-zinc-200 pt-6 dark:border-zinc-700">
                <flux:heading size="lg" level="2">{{ __('Activity') }}</flux:heading>
                <ul class="mt-2">
                    @forelse ($activities as $activity)
                        <li wire:key="activity-{{ $activity->id }}" class="py-1.5 text-sm break-words text-zinc-800 dark:text-white">
                            {{ $activity->summary() }}
                            <flux:text>{{ $activity->created_at->diffForHumans() }}</flux:text>
                        </li>
                    @empty
                        <li><flux:text>{{ __('No activity yet') }}</flux:text></li>
                    @endforelse
                </ul>
            </section>
        </aside>
    </div>
</div>

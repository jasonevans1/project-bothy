@php($link = 'text-zinc-500 underline underline-offset-3 dark:text-zinc-400')
@foreach ($months as $month => $events)
    <section wire:key="month-{{ $month }}">
        <flux:heading size="lg" level="2">{{ $month }}</flux:heading>
        <ul class="mt-3 divide-y divide-zinc-200 rounded-lg border border-zinc-200 text-sm text-zinc-800 dark:divide-zinc-700 dark:border-zinc-700 dark:text-white">
            @foreach ($events as $event)
                <li wire:key="event-{{ $event->id }}" class="flex gap-3 px-3 py-4 min-[860px]:gap-4 min-[860px]:px-4">
                    <time datetime="{{ $event->date->toDateString() }}" class="w-8 shrink-0 text-center text-xs text-zinc-500 min-[860px]:w-10 dark:text-zinc-400">
                        <span class="block text-xl/6 font-medium text-zinc-800 tabular-nums dark:text-white">{{ $event->date->day }}</span>
                        {{ $event->date->format('D') }}
                    </time>
                    {{-- "Set in trip settings" drops under the countdown on phones; Edit stays at the top right. --}}
                    <div @class([
                        'grid min-w-0 flex-1 items-start gap-x-4',
                        'grid-cols-[minmax(0,1fr)_auto]' => ! $event->system_key,
                        'min-[860px]:grid-cols-[minmax(0,1fr)_auto]' => $event->system_key,
                    ])>
                        <div class="min-w-0">
                            <h3 class="text-base font-medium break-words">{{ $event->title }}</h3>
                            <div class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1 text-zinc-500 dark:text-zinc-400">
                                <flux:badge size="sm" :color="$event->type === \App\Enums\EventType::Deadline ? 'amber' : null">{{ __($event->type->label()) }}</flux:badge>
                                <span>{{ $trip->relativeDay($event->date) }}</span>
                                @if ($time = $event->timeLabel())
                                    <span>{{ $time }}</span>
                                @endif
                                @if ($event->type === \App\Enums\EventType::Personal && $event->owner)
                                    <span class="min-w-0 break-words">{{ $event->owner->user->name }}</span>
                                @endif
                            </div>
                        </div>
                        @if ($event->system_key)
                            {{-- Only organizers can open the settings. --}}
                            @can('update', $trip)
                                <a class="{{ $link }} -mt-1 -mb-3 flex min-h-11 items-center justify-self-start min-[860px]:-mt-2.5" href="{{ route('trips.settings', $trip) }}">{{ __('Set in trip settings') }}</a>
                            @else
                                <span class="mt-2 text-zinc-500 min-[860px]:mt-0.5 dark:text-zinc-400">{{ __('Set in trip settings') }}</span>
                            @endcan
                        @else
                            @can('update', $event)
                                <flux:button size="sm" class="-mt-1 after:absolute after:-inset-2 min-[860px]:mt-0" :href="route('trips.dates.edit', [$trip, $event])" :aria-label="__('Edit').': '.$event->title">{{ __('Edit') }}</flux:button>
                            @endcan
                        @endif
                        @if (filled($event->notes) || $event->idea)
                            <div class="col-span-full min-w-0">
                                @if (filled($event->notes))
                                    <p class="mt-3 max-w-[60ch] break-words whitespace-pre-line">{{ trim($event->notes) }}</p>
                                @endif
                                @if ($event->idea)
                                    <a class="{{ $link }} -mb-3 inline-block max-w-full py-3 break-words" href="{{ route('trips.ideas.show', [$trip, $event->idea]) }}">{{ $event->idea->title }}</a>
                                @endif
                            </div>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
    </section>
@endforeach

<section class="text-sm text-zinc-800 dark:text-white">
    @if ($page === 'home')
        <div class="flex items-center justify-between gap-4">
            <flux:heading size="lg" level="2">{{ __('Dates') }}</flux:heading>
            <a class="-my-3 flex min-h-11 items-center text-zinc-500 underline underline-offset-3 dark:text-zinc-400" href="{{ route('trips.dates', $trip) }}">{{ __('All dates') }}</a>
        </div>
    @endif

    <div @class(['-me-3 mb-1 flex h-8 items-center justify-between font-medium', $page === 'home' ? 'mt-2' : '-mt-1'])>
        @if ($page === 'home')
            <span aria-live="polite">{{ $firstDay->format('F Y') }}</span>
        @else
            <flux:heading size="lg" level="2" aria-live="polite">{{ $firstDay->format('F Y') }}</flux:heading>
        @endif
        <span class="flex">
            <flux:button variant="ghost" icon="chevron-left" class="size-11!" wire:click="previousMonth" :aria-label="__('Previous month')" />
            <flux:button variant="ghost" icon="chevron-right" class="size-11!" wire:click="nextMonth" :aria-label="__('Next month')" />
        </span>
    </div>

    {{-- The shaded trip days are the trip's own dates, and the marked days are listed below or on the Dates page. --}}
    <div class="grid grid-cols-7 gap-y-1 text-center leading-8 tabular-nums" aria-hidden="true">
        @foreach (['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] as $weekday)
            <span class="text-xs leading-6 text-zinc-500 dark:text-zinc-400">{{ __($weekday) }}</span>
        @endforeach
        @for ($blank = 0; $blank < $firstDay->dayOfWeek; $blank++)
            <span></span>
        @endfor
        @for ($day = $firstDay; $day->month === $firstDay->month; $day = $day->addDay())
            @php
                $date = $day->toDateString();
                $start = $trip->starts_on?->toDateString();
                $end = $trip->ends_on?->toDateString() ?? $start;
                $onTrip = $start !== null && $date >= $start && $date <= $end;
            @endphp
            <span @class([
                'bg-zinc-200 dark:bg-zinc-700' => $onTrip,
                'rounded-s-md' => $onTrip && ($date === $start || $day->dayOfWeek === 0 || $day->day === 1),
                'rounded-e-md' => $onTrip && ($date === $end || $day->dayOfWeek === 6 || $day->isLastOfMonth()),
            ])>
                @if ($events->contains(fn ($event) => $event->date->toDateString() === $date))
                    <b class="mx-auto block w-8 rounded-md bg-zinc-800 font-medium text-white dark:bg-white dark:text-zinc-800">{{ $day->day }}</b>
                @else
                    {{ $day->day }}
                @endif
            </span>
        @endfor
    </div>

    @if ($page === 'dates')
        <div class="mt-4 flex gap-4 text-xs text-zinc-500 dark:text-zinc-400" aria-hidden="true">
            <span class="flex items-center gap-1.5"><span class="size-3 rounded-[3px] bg-zinc-200 dark:bg-zinc-700"></span>{{ __('Trip') }}</span>
            <span class="flex items-center gap-1.5"><span class="size-3 rounded-[3px] bg-zinc-800 dark:bg-white"></span>{{ __('Date added') }}</span>
        </div>
    @elseif ($events->isNotEmpty())
        <ul class="mt-3">
            @foreach ($events as $event)
                <li wire:key="date-{{ $event->id }}" class="flex py-1">
                    <time datetime="{{ $event->date->toDateString() }}" class="w-12 shrink-0 text-zinc-500 dark:text-zinc-400">{{ $event->date->format('j M') }}</time>
                    <span class="min-w-0 break-words">{{ $event->title }}</span>
                </li>
            @endforeach
        </ul>
    @endif

    @if ($nextDeadline)
        <div class="mt-3 rounded-lg border border-zinc-200 p-3 dark:border-zinc-700">
            <flux:text>{{ __('Next deadline :when', ['when' => $trip->relativeDay($nextDeadline->date)]) }}</flux:text>
            <div class="font-medium break-words">{{ $nextDeadline->title }}</div>
            <flux:text>{{ $nextDeadline->date->format('D j M Y') }}</flux:text>
        </div>
    @endif
</section>

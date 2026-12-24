<div class="mx-auto max-w-5xl space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <flux:heading size="xl">{{ __('Dates') }}</flux:heading>
        <flux:button variant="primary" class="min-h-11" :href="route('trips.dates.create', $trip)">{{ __('Add date') }}</flux:button>
    </div>

    @foreach ($months as $month => $events)
        <section class="space-y-2">
            <flux:heading size="lg" level="2">{{ $month }}</flux:heading>
            <ul class="space-y-2">
                @foreach ($events as $event)
                    @include('livewire.dates-list-row')
                @endforeach
            </ul>
        </section>
    @endforeach

    @if ($past->isNotEmpty())
        <details>
            <summary class="min-h-11 cursor-pointer py-2 font-medium">{{ __('Past') }} ({{ $past->count() }})</summary>
            <ul class="space-y-2">
                @foreach ($past as $event)
                    @include('livewire.dates-list-row')
                @endforeach
            </ul>
        </details>
    @endif
</div>

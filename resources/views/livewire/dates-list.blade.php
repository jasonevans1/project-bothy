<div class="mx-auto max-w-280 pb-6 min-[860px]:pt-4 min-[860px]:pb-12">
    <div class="flex items-center justify-between gap-4">
        <flux:heading size="xl" level="1">{{ __('Dates') }}</flux:heading>
        <flux:button variant="primary" class="min-h-11" :href="route('trips.dates.create', $trip)">{{ __('Add date') }}</flux:button>
    </div>

    <div class="mt-4 grid items-start gap-8 min-[860px]:mt-6 min-[860px]:grid-cols-[minmax(0,1fr)_20rem] min-[860px]:gap-12">
        <div class="min-w-0 space-y-8">
            @include('livewire.dates-list-months', ['months' => $upcoming])

            @if ($pastCount > 0)
                <details>
                    <summary class="min-h-11 cursor-pointer py-2 font-medium text-zinc-800 dark:text-white">{{ __('Past') }} ({{ $pastCount }})</summary>
                    <div class="mt-2 space-y-8">
                        @include('livewire.dates-list-months', ['months' => $past])
                    </div>
                </details>
            @endif
        </div>

        <aside class="min-w-0 border-t border-zinc-200 pt-8 min-[860px]:border-0 min-[860px]:pt-0 dark:border-zinc-700" aria-label="{{ __('Calendar') }}">
            <livewire:dates-calendar :trip="$trip" page="dates" />
        </aside>
    </div>
</div>

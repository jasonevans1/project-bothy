<div class="mx-auto max-w-280 pb-6 min-[860px]:pt-4 min-[860px]:pb-12">
    <flux:heading size="xl" level="1" class="flex min-h-11 items-center">{{ $event ? __('Edit date') : __('New date') }}</flux:heading>

    <div class="mt-4 grid items-start gap-12 min-[860px]:mt-6 min-[860px]:grid-cols-[minmax(0,1fr)_20rem]">
        <div class="min-w-0 space-y-6">
            <form wire:submit="save" class="space-y-6 **:data-flux-label:flex [&_[data-flux-label-trailing]]:font-normal [&_[data-flux-label-trailing]]:text-zinc-500 dark:[&_[data-flux-label-trailing]]:text-zinc-400">
                <div class="grid grid-cols-2 items-start gap-x-3 gap-y-5 sm:gap-x-4">
                    <flux:input wire:model="title" field:class="col-span-2" :label="__('Title')" required maxlength="255" />
                    <flux:input wire:model.live="date" type="date" :label="__('Date')" required />
                    <flux:input wire:model="time" type="time" :label="__('Time')" :label:trailing="__('Optional')" :description:trailing="__('In :timezone time', ['timezone' => $timezone])" />

                    <flux:select wire:model.live="type" field:class="col-span-2 sm:col-span-1" :label="__('Type')" :description:trailing="__($typeHint)">
                        @foreach ($types as $option)
                            <flux:select.option value="{{ $option->value }}">{{ __($option->label()) }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:select wire:model="ideaId" field:class="col-span-2 sm:col-span-1" :label="__('Linked idea')" :label:trailing="__('Optional')">
                        <flux:select.option value="">{{ __('None') }}</flux:select.option>
                        @foreach ($ideas as $idea)
                            <flux:select.option value="{{ $idea->id }}">{{ $idea->title }}</flux:select.option>
                        @endforeach
                    </flux:select>

                    <flux:textarea wire:model="notes" rows="5" field:class="col-span-2" :label="__('Notes')" :label:trailing="__('Optional')" :description:trailing="__('Shown under this date on the Dates page.')" maxlength="5000" />
                </div>

                <div class="flex gap-2">
                    <flux:button type="submit" variant="primary" class="min-h-11">{{ __('Save') }}</flux:button>
                    <flux:button class="min-h-11" :href="route('trips.dates', $trip)">{{ __('Cancel') }}</flux:button>
                </div>
            </form>

            @if ($event)
                @can('delete', $event)
                    <flux:button wire:click="delete" wire:confirm="{{ __('Delete this date?') }}" variant="danger" class="min-h-11">{{ __('Delete') }}</flux:button>
                @endcan
            @endif
        </div>

        <aside class="hidden min-w-0 min-[860px]:block" aria-label="{{ __('Calendar') }}">
            <livewire:dates-calendar :trip="$trip" page="form" />
        </aside>
    </div>
</div>

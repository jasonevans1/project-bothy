<div class="mx-auto max-w-md space-y-6">
    <flux:heading size="xl">{{ __('Trip settings') }}</flux:heading>

    <form wire:submit="save" class="space-y-6">
        <flux:input wire:model="name" :label="__('Trip name')" class="min-h-11" required />
        <flux:textarea wire:model="description" :label="__('Description')"
            :description="__('A sentence or two, shown at the top of the trip home.')" rows="3" maxlength="500" />
        <flux:input type="date" wire:model="starts_on" :label="__('Start date')" class="min-h-11" />
        <flux:input type="date" wire:model="ends_on" :label="__('End date')" class="min-h-11" />
        <flux:input wire:model="dates_tbd_label" :label="__('Dates TBD label')"
            :description="__('Shown while the dates are not set, for example “Summer 2028”.')" class="min-h-11" />

        <flux:select wire:model="timezone" :label="__('Trip timezone')" :description="__('Used during the trip.')" class="min-h-11">
            @foreach ($timezones as $zone)
                <flux:select.option :value="$zone">{{ $zone }}</flux:select.option>
            @endforeach
        </flux:select>

        <flux:select wire:model="planning_timezone" :label="__('Planning timezone')" :description="__('Used before and after the trip.')" class="min-h-11">
            @foreach ($timezones as $zone)
                <flux:select.option :value="$zone">{{ $zone }}</flux:select.option>
            @endforeach
        </flux:select>

        <flux:button type="submit" variant="primary" class="min-h-11">{{ __('Save') }}</flux:button>
        <span wire:show="saved" role="status" class="text-sm">{{ __('Saved.') }}</span>
    </form>
</div>

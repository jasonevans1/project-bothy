<div class="mx-auto max-w-5xl space-y-6">
    <flux:heading size="xl">{{ $event ? __('Edit date') : __('New date') }}</flux:heading>

    <form wire:submit="save" class="space-y-4">
        <flux:select wire:model.live="type" :label="__('Type')">
            @foreach ($types as $option)
                <flux:select.option value="{{ $option->value }}">{{ __($option->label()) }}</flux:select.option>
            @endforeach
        </flux:select>

        <flux:input wire:model="title" :label="__('Title')" required maxlength="255" />
        <flux:input wire:model.live="date" type="date" :label="__('Date')" required />
        <flux:input wire:model="time" type="time" :label="__('Time (:timezone)', ['timezone' => $timezone])" />
        <flux:textarea wire:model="notes" :label="__('Notes')" maxlength="5000" />

        <flux:select wire:model="ideaId" :label="__('Idea')">
            <flux:select.option value="">{{ __('No idea') }}</flux:select.option>
            @foreach ($ideas as $idea)
                <flux:select.option value="{{ $idea->id }}">{{ $idea->title }}</flux:select.option>
            @endforeach
        </flux:select>

        <flux:button type="submit" variant="primary" class="min-h-11">{{ __('Save') }}</flux:button>
    </form>

    @if ($event)
        @can('delete', $event)
            <flux:button wire:click="delete" wire:confirm="{{ __('Delete this date?') }}" variant="danger" class="min-h-11">{{ __('Delete') }}</flux:button>
        @endcan
    @endif
</div>

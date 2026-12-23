<div class="space-y-4">
    <flux:heading size="xl">{{ $idea ? __('Edit idea') : __('Add an idea') }}</flux:heading>

    <form wire:submit="save" class="space-y-4">
        <flux:input wire:model="title" :label="__('Title')" required maxlength="120" />

        <flux:select wire:model="category" :label="__('Category')" required>
            <flux:select.option value="">{{ __('Choose a category') }}</flux:select.option>
            @foreach ($categories as $option)
                <flux:select.option value="{{ $option->value }}">{{ $option->label() }}</flux:select.option>
            @endforeach
        </flux:select>

        <flux:input wire:model.live.blur="url" type="url" :label="__('Link')" maxlength="2048" />
        <flux:text wire:loading wire:target="url" role="status">{{ __('Looking up the link…') }}</flux:text>
        <flux:textarea wire:model="description" :label="__('Description')" maxlength="2000" />

        <flux:input wire:model="region" :label="__('Region')" maxlength="60" list="idea-regions" />
        <datalist id="idea-regions">
            @foreach ($regions as $option)
                <option value="{{ $option }}"></option>
            @endforeach
        </datalist>

        <div class="grid grid-cols-2 gap-3">
            <flux:input wire:model="cost" :label="__('Cost per person')" inputmode="decimal" />
            <flux:select wire:model="currency" :label="__('Currency')">
                @foreach (['GBP', 'EUR', 'USD'] as $option)
                    <flux:select.option value="{{ $option }}">{{ $option }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>

        <flux:select wire:model="duration" :label="__('Duration')">
            <flux:select.option value="">{{ __('Not sure') }}</flux:select.option>
            @foreach ($durations as $option)
                <flux:select.option value="{{ $option->value }}">{{ ucfirst($option->value) }}</flux:select.option>
            @endforeach
        </flux:select>

        <flux:field variant="inline">
            <flux:checkbox wire:model="bookingRequired" />
            <flux:label class="flex min-h-11 items-center">{{ __('Booking required') }}</flux:label>
        </flux:field>
        <flux:input wire:model="bookAheadNote" :label="__('Book-ahead note')" maxlength="200" />

        @if ($idea?->photoUrl())
            <img src="{{ $idea->photoUrl() }}" alt="{{ __('Current photo') }}" class="max-h-48 rounded-lg">
            <flux:field variant="inline">
                <flux:checkbox wire:model="removePhoto" />
                <flux:label class="flex min-h-11 items-center">{{ __('Remove photo') }}</flux:label>
            </flux:field>
        @endif
        @if ($photoUrl !== '' && ! $photo)
            <img src="{{ $photoUrl }}" alt="" referrerpolicy="no-referrer" loading="lazy" class="max-h-48 rounded-lg">
            <flux:button wire:click="dropPreviewPhoto" class="min-h-11">{{ __("Don't use this photo") }}</flux:button>
        @endif
        <flux:error name="photoUrl" />
        <flux:input wire:model="photo" type="file" accept=".jpg,.jpeg,.png,.webp" :label="__('Photo')" />

        <flux:button type="submit" variant="primary" class="min-h-11" wire:loading.attr="disabled" wire:target="photo">{{ __('Save') }}</flux:button>
    </form>
</div>

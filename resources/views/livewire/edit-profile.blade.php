<div class="mx-auto max-w-md space-y-8">
    <form wire:submit="save" class="space-y-6">
        <flux:heading size="lg">{{ __('Your profile') }}</flux:heading>

        <flux:input wire:model="name" :label="__('Name')" required />

        <flux:radio.group wire:model="color" :label="__('Color')" variant="cards" class="grid grid-cols-2 gap-2">
            @foreach ($colors as $c)
                <flux:radio :value="$c->value" class="min-h-11">
                    <span class="flex items-center gap-2">
                        <span class="size-4 rounded-full {{ $c->dotClass() }}"></span>
                        {{ ucfirst($c->value) }}
                    </span>
                </flux:radio>
            @endforeach
        </flux:radio.group>
        <flux:error name="color" />

        <flux:button type="submit" variant="primary" class="min-h-11">{{ __('Save') }}</flux:button>
        <span wire:show="saved" role="status" class="text-sm">{{ __("Saved.") }}</span>
    </form>

    {{-- Stored per browser by Flux (localStorage), not on the server, so it applies before the page paints. --}}
    <div>
        <flux:radio.group x-data x-model="$flux.appearance" :label="__('Appearance')" variant="segmented">
            <flux:radio value="light" :label="__('Light')" class="min-h-11" />
            <flux:radio value="dark" :label="__('Dark')" class="min-h-11" />
            <flux:radio value="system" :label="__('System')" class="min-h-11" />
        </flux:radio.group>
    </div>
</div>

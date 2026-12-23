<section class="space-y-3">
    @foreach ($blocks as $block)
        <div wire:key="block-{{ $block->id }}" class="flex flex-wrap items-center gap-2 rounded-lg border p-3">
            <div class="grow">
                <div class="font-medium">{{ $block->title }}</div>
                @if ($block->note)
                    <div class="text-sm">{{ $block->note }}</div>
                @endif
            </div>
            <flux:badge>{{ $block->status->label() }}</flux:badge>
            @if ($canEdit)
                <div class="flex flex-wrap gap-2">
                    <flux:button wire:click="edit({{ $block->id }})" class="min-h-11">{{ __('Edit') }}</flux:button>
                    <flux:button wire:click="moveUp({{ $block->id }})" class="min-h-11">{{ __('Up') }}</flux:button>
                    <flux:button wire:click="moveDown({{ $block->id }})" class="min-h-11">{{ __('Down') }}</flux:button>
                    <flux:button wire:click="delete({{ $block->id }})" wire:confirm="{{ __('Delete this block?') }}" class="min-h-11">{{ __('Delete') }}</flux:button>
                </div>
            @endif
        </div>
    @endforeach

    @if ($canEdit)
        <form wire:submit="save" class="space-y-3">
            <flux:input wire:model="title" :label="__('Title')" required maxlength="60" />
            <flux:select wire:model="status" :label="__('Status')">
                @foreach ($statuses as $status)
                    <flux:select.option value="{{ $status->value }}">{{ $status->label() }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:input wire:model="note" :label="__('Note')" maxlength="120" />
            <div class="flex flex-wrap gap-2">
                <flux:button type="submit" variant="primary" class="min-h-11">{{ $editingId ? __('Save') : __('Add block') }}</flux:button>
                @if ($editingId)
                    <flux:button wire:click="cancel" class="min-h-11">{{ __('Cancel') }}</flux:button>
                @endif
            </div>
        </form>
    @endif
</section>

<section class="space-y-3">
    @foreach ($blocks as $block)
        <div wire:key="block-{{ $block->id }}" class="flex items-start gap-2 rounded-lg border border-zinc-200 p-3 dark:border-zinc-700">
            <div class="min-w-0 grow break-words">
                <div class="font-medium">{{ $block->title }}</div>
                @if ($block->note)
                    <div class="text-sm">{{ $block->note }}</div>
                @endif
            </div>
            <flux:badge class="shrink-0">{{ $block->status->label() }}</flux:badge>
            @if ($canEdit)
                <flux:dropdown position="bottom" align="end" class="-my-2.5 -me-2.5 shrink-0">
                    <flux:button variant="ghost" icon="ellipsis-horizontal" class="size-11!" :aria-label="__('Actions for :title', ['title' => $block->title])" />
                    <flux:menu>
                        <flux:menu.item wire:click="edit({{ $block->id }})">{{ __('Edit') }}</flux:menu.item>
                        <flux:menu.item wire:click="moveUp({{ $block->id }})">{{ __('Move up') }}</flux:menu.item>
                        <flux:menu.item wire:click="moveDown({{ $block->id }})">{{ __('Move down') }}</flux:menu.item>
                        <flux:menu.separator />
                        <flux:menu.item variant="danger" wire:click="delete({{ $block->id }})" wire:confirm="{{ __('Delete this block?') }}">{{ __('Delete') }}</flux:menu.item>
                    </flux:menu>
                </flux:dropdown>
            @endif
        </div>
    @endforeach

    @if ($canEdit)
        @if ($adding || $editingId)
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
                    <flux:button wire:click="cancel" class="min-h-11">{{ __('Cancel') }}</flux:button>
                </div>
            </form>
        @else
            <flux:button wire:click="$set('adding', true)" icon="plus" class="min-h-11 w-full">{{ __('Add block') }}</flux:button>
        @endif
    @endif
</section>

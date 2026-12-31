<section class="space-y-3">
    @if ($canEdit || $blocks->isNotEmpty() || $doneCount)
        <div>
            <flux:heading size="lg">{{ __('Planning status') }}</flux:heading>
            <flux:text>{{ __('The big pieces of the trip and where each one stands.') }}</flux:text>
        </div>
    @endif

    @if ($doneCount)
        <flux:field variant="inline">
            <flux:label class="min-h-11">{{ __('Show done (:count)', ['count' => $doneCount]) }}</flux:label>
            <flux:switch wire:model.live="showDone" class="self-center" />
        </flux:field>
    @endif

    @if ($doneCount && $blocks->isEmpty())
        <flux:text>{{ __('Everything here is done.') }}</flux:text>
    @endif

    @foreach ($blocks as $block)
        <div wire:key="block-{{ $block->id }}" class="flex flex-wrap items-start gap-x-2 rounded-lg border border-zinc-200 p-3 dark:border-zinc-700">
            <div class="min-w-0 flex-1 font-medium break-words">{{ $block->title }}</div>
            @if ($canEdit || $block->note)
                {{-- mt-2.5 clears the 10px the badge and "…" tap targets hang below the first line. --}}
                <div @class(['order-last flex basis-full items-center gap-2', 'mt-2.5 -mb-2.5 -me-2.5' => $canEdit, 'mt-0.5' => ! $canEdit])>
                    <flux:text class="min-w-0 flex-1 break-words">{{ $block->note }}</flux:text>
                    @if ($canEdit)
                        <div class="ms-auto flex shrink-0">
                            <flux:button variant="ghost" icon="chevron-up" class="size-11!" :disabled="$loop->first" wire:click="moveUp({{ $block->id }})" :aria-label="__('Move :title up', ['title' => $block->title])" />
                            <flux:button variant="ghost" icon="chevron-down" class="size-11!" :disabled="$loop->last" wire:click="moveDown({{ $block->id }})" :aria-label="__('Move :title down', ['title' => $block->title])" />
                        </div>
                    @endif
                </div>
            @endif
            @if ($canEdit)
                <button type="button" wire:click="edit({{ $block->id }})" class="-my-2.5 flex min-h-11 shrink-0 cursor-pointer items-center" aria-label="{{ __('Update :title, :status', ['title' => $block->title, 'status' => $block->status->label()]) }}">
                    <flux:badge :color="$block->status->color()" icon:trailing="chevron-down">{{ $block->status->label() }}</flux:badge>
                </button>
                <flux:dropdown position="bottom" align="end" class="-my-2.5 -me-2.5 shrink-0">
                    <flux:button variant="ghost" icon="ellipsis-horizontal" class="size-11!" :aria-label="__('Actions for :title', ['title' => $block->title])" />
                    <flux:menu>
                        <flux:menu.item wire:click="edit({{ $block->id }})">{{ __('Edit') }}</flux:menu.item>
                        <flux:menu.separator />
                        <flux:menu.item variant="danger" wire:click="delete({{ $block->id }})" wire:confirm="{{ __('Delete this planning item?') }}">{{ __('Delete') }}</flux:menu.item>
                    </flux:menu>
                </flux:dropdown>
            @else
                <flux:badge :color="$block->status->color()" class="shrink-0">{{ $block->status->label() }}</flux:badge>
            @endif
        </div>
    @endforeach

    @if ($canEdit)
        <flux:button wire:click="add" icon="plus" class="min-h-11 w-full">{{ __('Add planning item') }}</flux:button>

        <flux:modal wire:model="showForm" class="w-full">
            <form wire:submit="save" class="space-y-4">
                <flux:heading size="lg">{{ $editingId ? __('Update planning item') : __('Add planning item') }}</flux:heading>
                <flux:input wire:model="title" :label="__('Title')" required maxlength="60" />
                <flux:select wire:model="status" :label="__('Status')">
                    @foreach ($statuses as $status)
                        <flux:select.option value="{{ $status->value }}">{{ $status->label() }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:input wire:model="note" :label="__('Note')" maxlength="120" />
                <div class="flex flex-wrap gap-2">
                    <flux:button type="submit" variant="primary" class="min-h-11">{{ $editingId ? __('Save') : __('Add planning item') }}</flux:button>
                    <flux:button wire:click="cancel" class="min-h-11">{{ __('Cancel') }}</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif
</section>

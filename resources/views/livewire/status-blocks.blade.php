@php
    $total = $counts->sum();
    $done = $counts->get('done', 0);
    $underWay = $counts->get('in_progress', 0) + $counts->get('under_review', 0);
@endphp
<section>
    @if ($canEdit || $total)
        <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-3">
            <div>
                <flux:heading size="lg" level="2">{{ __('Planning status') }}</flux:heading>
                <flux:text>{{ __('The big pieces of the trip and where each one stands.') }}</flux:text>
            </div>
            @if ($canEdit)
                <flux:button wire:click="add" icon="plus" class="min-h-11">{{ __('Add planning item') }}</flux:button>
            @endif
        </div>
    @endif

    @if ($total)
        <div class="mt-5 mb-3 flex flex-wrap items-center gap-x-3 gap-y-2 text-sm">
            <span class="flex w-36 gap-0.75" aria-hidden="true">
                @for ($i = 0; $i < $total; $i++)
                    <span @class(['h-1.5 flex-1 rounded-xs', match (true) {
                        $i < $done => 'bg-zinc-800 dark:bg-white',
                        $i < $done + $underWay => 'bg-zinc-400',
                        default => 'bg-zinc-200 dark:bg-zinc-700',
                    }])></span>
                @endfor
            </span>
            <span class="font-medium text-zinc-800 dark:text-white">{{ __(':done of :total done', ['done' => $done, 'total' => $total]) }}</span>
            <flux:text>
                {{ collect(['in_progress' => __('in progress'), 'under_review' => __('under review'), 'not_started' => __('not started')])
                    ->filter(fn ($label, $status) => $counts->has($status))
                    ->map(fn ($label, $status) => $counts[$status].' '.$label)
                    ->implode(', ') }}
            </flux:text>
            @if ($done)
                <flux:field variant="inline" class="-my-3 ms-auto">
                    <flux:label class="min-h-11">{{ __('Show done (:count)', ['count' => $done]) }}</flux:label>
                    <flux:switch wire:model.live="showDone" class="self-center" />
                </flux:field>
            @endif
        </div>
    @endif

    @if ($total && $blocks->isEmpty())
        <flux:text>{{ __('Everything here is done.') }}</flux:text>
    @endif

    @if ($blocks->isNotEmpty())
        <ul class="divide-y divide-zinc-200 rounded-lg border border-zinc-200 dark:divide-zinc-700 dark:border-zinc-700" @if ($canEdit) wire:sort="sort" @endif>
            @foreach ($blocks as $block)
                <li wire:key="block-{{ $block->id }}" @if ($canEdit) wire:sort:item="{{ $block->id }}" @endif @class([
                    'grid min-h-17 items-center gap-x-3 gap-y-1 bg-zinc-50 px-3 py-2.5 first:rounded-t-lg last:rounded-b-lg dark:bg-zinc-900',
                    'grid-cols-[1.25rem_minmax(0,1fr)_2rem] sm:grid-cols-[1.25rem_minmax(0,1fr)_6.5rem_7.25rem_2rem]' => $canEdit,
                    'sm:grid-cols-[minmax(0,1fr)_6.5rem_7.25rem]' => ! $canEdit,
                ])>
                    @if ($canEdit)
                        {{-- Dragging is a shortcut: the "…" menu has the same moves for keyboards and screen readers. --}}
                        <span wire:sort:handle class="-m-3 cursor-grab touch-none p-3 text-zinc-400" aria-hidden="true"><flux:icon.bars-2 variant="mini" /></span>
                    @endif
                    <div class="min-w-0 break-words">
                        <div class="font-medium text-zinc-800 dark:text-white">{{ $block->title }}</div>
                        @if ($block->note)
                            <flux:text>{{ $block->note }}</flux:text>
                        @endif
                    </div>
                    {{-- Phones: owner and status share a second line. Wider screens: a column each. --}}
                    <div @class(['flex items-center justify-between gap-3 sm:contents', 'col-span-2 col-start-2 row-start-2' => $canEdit])>
                        @if ($block->owner)
                            <span class="flex min-w-0 items-center gap-2 text-sm text-zinc-800 dark:text-white">
                                <span class="size-3 shrink-0 rounded-full {{ $block->owner->color->dotClass() }}" aria-hidden="true"></span>
                                <span class="min-w-0 break-words">{{ $block->owner->user->name }}</span>
                            </span>
                        @else
                            <flux:text>{{ __('Unassigned') }}</flux:text>
                        @endif
                        @if ($canEdit)
                            <button type="button" wire:click="edit({{ $block->id }})" class="-my-2 flex min-h-11 cursor-pointer items-center justify-self-start" aria-label="{{ __('Update :title, :status', ['title' => $block->title, 'status' => $block->status->label()]) }}">
                                <flux:badge :color="$block->status->color()" icon:trailing="chevron-down">{{ $block->status->label() }}</flux:badge>
                            </button>
                        @else
                            <flux:badge :color="$block->status->color()" class="justify-self-start">{{ $block->status->label() }}</flux:badge>
                        @endif
                    </div>
                    @if ($canEdit)
                        <flux:dropdown position="bottom" align="end" class="col-start-3 row-start-1 -m-1.5 sm:col-auto sm:row-auto">
                            <flux:button variant="ghost" icon="ellipsis-horizontal" class="size-11!" :aria-label="__('Actions for :title', ['title' => $block->title])" />
                            <flux:menu>
                                <flux:menu.item wire:click="edit({{ $block->id }})">{{ __('Edit') }}</flux:menu.item>
                                <flux:menu.item wire:click="moveUp({{ $block->id }})" :disabled="$loop->first" :aria-label="__('Move :title up', ['title' => $block->title])">{{ __('Move up') }}</flux:menu.item>
                                <flux:menu.item wire:click="moveDown({{ $block->id }})" :disabled="$loop->last" :aria-label="__('Move :title down', ['title' => $block->title])">{{ __('Move down') }}</flux:menu.item>
                                <flux:menu.separator />
                                <flux:menu.item variant="danger" wire:click="delete({{ $block->id }})" wire:confirm="{{ __('Delete this planning item?') }}">{{ __('Delete') }}</flux:menu.item>
                            </flux:menu>
                        </flux:dropdown>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif

    @if ($canEdit)
        <flux:modal wire:model="showForm" class="w-full">
            <form wire:submit="save" class="space-y-4">
                <flux:heading size="lg">{{ $editingId ? __('Update planning item') : __('Add planning item') }}</flux:heading>
                <flux:input wire:model="title" :label="__('Title')" required maxlength="60" />
                <flux:select wire:model="status" :label="__('Status')">
                    @foreach ($statuses as $status)
                        <flux:select.option value="{{ $status->value }}">{{ $status->label() }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:select wire:model="ownerId" :label="__('Owner')">
                    <flux:select.option value="">{{ __('Unassigned') }}</flux:select.option>
                    @foreach ($members as $member)
                        <flux:select.option value="{{ $member->id }}">{{ $member->user->name }}</flux:select.option>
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

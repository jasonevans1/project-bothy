<div class="mx-auto max-w-280 space-y-6">
    <flux:heading size="xl">{{ $todo ? __('Edit to-do') : __('New to-do') }}</flux:heading>

    <form wire:submit="save" class="space-y-4">
        <flux:input wire:model="title" :label="__('Title')" required maxlength="255" />
        <flux:textarea wire:model="notes" :label="__('Notes')" maxlength="5000" />

        <flux:select wire:model="assigneeId" :label="__('Assigned to')">
            <flux:select.option value="">{{ __('Unassigned') }}</flux:select.option>
            @foreach ($members as $member)
                <flux:select.option value="{{ $member->id }}">{{ $member->user->name }}</flux:select.option>
            @endforeach
        </flux:select>

        <flux:input wire:model="dueOn" type="date" :label="__('Due date')" />

        <flux:select wire:model="ideaId" :label="__('Idea')">
            <flux:select.option value="">{{ __('No idea') }}</flux:select.option>
            @foreach ($ideas as $idea)
                <flux:select.option value="{{ $idea->id }}">{{ $idea->title }}</flux:select.option>
            @endforeach
        </flux:select>

        @if ($blocks->isNotEmpty())
            <flux:select wire:model="blockId" :label="__('Planning item')">
                <flux:select.option value="">{{ __('No planning item') }}</flux:select.option>
                @foreach ($blocks as $block)
                    <flux:select.option value="{{ $block->id }}">{{ $block->title }}</flux:select.option>
                @endforeach
            </flux:select>
        @endif

        <flux:button type="submit" variant="primary" class="min-h-11">{{ __('Save') }}</flux:button>
    </form>

    @if ($todo)
        @can('delete', $todo)
            <flux:button wire:click="delete" wire:confirm="{{ __('Delete this to-do?') }}" variant="danger" class="min-h-11">{{ __('Delete') }}</flux:button>
        @endcan
    @endif
</div>

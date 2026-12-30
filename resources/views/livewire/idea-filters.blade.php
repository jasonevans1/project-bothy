{{-- Shared by the ideas board and the matrix: one Filters button and the sort, with the active filters spelled out below. --}}
@php
    $byVote = property_exists($this, 'filter');
    $active = array_filter([
        match ($this->status) {
            'active' => __('All except passed'),
            'all' => __('All statuses'),
            default => \App\Enums\IdeaStatus::tryFrom($this->status)?->label(),
        },
        \App\Enums\IdeaCategory::tryFrom($this->category)?->label(),
        $this->region ?: null,
        $byVote && $this->filter === 'not-voted' ? __('Not voted by me') : null,
    ]);
@endphp
<div class="space-y-2">
    <div class="flex items-center gap-2">
        <flux:modal.trigger name="filters">
            <flux:button icon="funnel" class="min-h-11 shrink-0">{{ __('Filters') }}</flux:button>
        </flux:modal.trigger>
        <flux:select wire:model.live="sort" :aria-label="__('Sort by')" class="min-h-11">
            @foreach ($sorts as $value => $label)
                <flux:select.option value="{{ $value }}">{{ __('Sort by: :sort', ['sort' => $label]) }}</flux:select.option>
            @endforeach
        </flux:select>
    </div>
    <flux:text>{{ implode(' · ', $active) }}</flux:text>

    <flux:modal name="filters" class="w-full space-y-4">
        <flux:heading size="lg">{{ __('Filters') }}</flux:heading>
        <flux:select wire:model.live="category" :label="__('Category')" class="min-h-11">
            <flux:select.option value="">{{ __('All categories') }}</flux:select.option>
            @foreach ($categories as $option)
                <flux:select.option value="{{ $option->value }}">{{ $option->label() }}</flux:select.option>
            @endforeach
        </flux:select>
        <flux:select wire:model.live="region" :label="__('Region')" class="min-h-11">
            <flux:select.option value="">{{ __('All regions') }}</flux:select.option>
            @foreach ($regions as $option)
                <flux:select.option value="{{ $option }}">{{ $option }}</flux:select.option>
            @endforeach
        </flux:select>
        <flux:select wire:model.live="status" :label="__('Status')" class="min-h-11">
            <flux:select.option value="active">{{ __('All except passed') }}</flux:select.option>
            <flux:select.option value="all">{{ __('All statuses') }}</flux:select.option>
            @foreach ($statuses as $option)
                <flux:select.option value="{{ $option->value }}">{{ $option->label() }}</flux:select.option>
            @endforeach
        </flux:select>
        @if ($byVote)
            <flux:select wire:model.live="filter" :label="__('Votes')" class="min-h-11">
                <flux:select.option value="">{{ __('All ideas') }}</flux:select.option>
                <flux:select.option value="not-voted">{{ __('Not voted by me') }}</flux:select.option>
            </flux:select>
        @endif
        <flux:modal.close>
            <flux:button variant="primary" class="min-h-11 w-full">{{ __('Done') }}</flux:button>
        </flux:modal.close>
    </flux:modal>
</div>

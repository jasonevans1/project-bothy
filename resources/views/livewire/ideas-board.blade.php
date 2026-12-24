<div class="mx-auto max-w-5xl space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <flux:heading size="xl">
            {{ $filter === 'not-voted' ? "Ideas you haven't voted on" : 'Ideas' }}
        </flux:heading>
        <flux:button variant="primary" class="min-h-11" :href="route('trips.ideas.create', $trip)">{{ __('Add idea') }}</flux:button>
    </div>

    <div class="grid grid-cols-2 gap-2 lg:grid-cols-5">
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
        <flux:select wire:model.live="filter" :label="__('Votes')" class="min-h-11">
            <flux:select.option value="">{{ __('All ideas') }}</flux:select.option>
            <flux:select.option value="not-voted">{{ __('Not voted by me') }}</flux:select.option>
        </flux:select>
        <flux:select wire:model.live="sort" :label="__('Sort by')" class="min-h-11">
            <flux:select.option value="score">{{ __('Group score') }}</flux:select.option>
            <flux:select.option value="newest">{{ __('Newest') }}</flux:select.option>
            <flux:select.option value="title">{{ __('Title') }}</flux:select.option>
        </flux:select>
    </div>

    <ul class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($ideas as $idea)
            <li wire:key="idea-{{ $idea->id }}" class="overflow-hidden rounded-lg border">
                @if ($photo = $idea->photoUrl())
                    <img src="{{ $photo }}" alt="{{ $idea->title }}" loading="lazy" class="aspect-video w-full object-cover">
                @endif
                <div class="space-y-1 p-3">
                    <a class="block min-h-11 break-words py-2 font-medium underline" href="{{ route('trips.ideas.show', [$trip, $idea]) }}">{{ $idea->title }}</a>
                    <div class="flex items-center gap-1 text-sm">
                        <flux:icon :icon="$idea->category->icon()" variant="mini" />
                        {{ $idea->category->label() }}
                    </div>
                    @if ($idea->region)
                        <div class="break-words text-sm">{{ $idea->region }}</div>
                    @endif
                    @if ($cost = $idea->costLabel())
                        <div class="text-sm">{{ $cost }}</div>
                    @endif
                    <div class="text-sm">{{ __('Group score') }} {{ $idea->group_score }}</div>
                    @php($score = $idea->votes->first()?->score)
                    @php($mine = $score === null ? null : \App\Enums\VoteScore::from($score))
                    <div class="text-sm">{{ $mine ? __('Your vote').': '.$mine->emoji().' '.$mine->label() : __('Not voted') }}</div>
                    <livewire:vote-buttons :trip="$trip" :idea="$idea->withoutRelations()" :score="$score" :compact="true" :key="'vote-buttons-'.$idea->id" />
                </div>
            </li>
        @endforeach
    </ul>
</div>

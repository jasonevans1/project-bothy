<div class="mx-auto max-w-5xl space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <flux:heading size="xl">
            {{ $filter === 'not-voted' ? "Ideas you haven't voted on" : 'Ideas' }}
        </flux:heading>
        <flux:button variant="primary" class="min-h-11" :href="route('trips.ideas.create', $trip)">{{ __('Add idea') }}</flux:button>
    </div>

    <div>
        <flux:text>{{ __("Vote on each idea to give it points. The group score is everyone's points added up.") }}</flux:text>
        <flux:text class="mt-1 flex flex-wrap gap-x-4 gap-y-1">
            @foreach (\App\Enums\VoteScore::cases() as $case)
                <span class="whitespace-nowrap"><span aria-hidden="true">{{ $case->emoji() }}</span> {{ $case->label() }}: {{ $case->value }}</span>
            @endforeach
        </flux:text>
    </div>

    @include('livewire.idea-filters', ['sorts' => ['score' => __('Group score'), 'newest' => __('Newest'), 'title' => __('Title')]])

    <ul class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($ideas as $idea)
            <li wire:key="idea-{{ $idea->id }}" class="overflow-hidden rounded-lg border border-zinc-200 dark:border-zinc-700">
                @if ($photo = $idea->photoUrl())
                    <img src="{{ $photo }}" alt="{{ $idea->title }}" loading="lazy" class="aspect-video w-full object-cover">
                @endif
                <div class="space-y-3 p-3">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <a class="-my-2.5 block w-fit max-w-full break-words py-2.5 font-medium underline" href="{{ route('trips.ideas.show', [$trip, $idea]) }}">{{ $idea->title }}</a>
                            <flux:text class="mt-1 flex items-start gap-1.5">
                                <flux:icon :icon="$idea->category->icon()" variant="micro" class="mt-0.5 shrink-0" />
                                <span class="break-words">{{ implode(' · ', array_filter([$idea->category->label(), $idea->region, $idea->costLabel()])) }}</span>
                            </flux:text>
                        </div>
                        {{-- Label first in the markup so it reads "Group score 10"; shown under the number. --}}
                        <div class="flex shrink-0 flex-col-reverse text-right">
                            <flux:text class="mt-1">{{ __('Group score') }}</flux:text>
                            <div class="text-xl leading-6 font-medium tabular-nums">{{ $idea->group_score }}</div>
                        </div>
                    </div>
                    <livewire:vote-buttons :trip="$trip" :idea="$idea->withoutRelations()" :score="$idea->votes->first()?->score" :compact="true" :key="'vote-buttons-'.$idea->id" />
                </div>
            </li>
        @endforeach
    </ul>
</div>

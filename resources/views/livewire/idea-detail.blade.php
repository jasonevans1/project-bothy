<div class="space-y-4">
    <flux:heading size="xl" class="break-words">{{ $idea->title }}</flux:heading>

    <div class="flex flex-wrap gap-2">
        <flux:badge :icon="$idea->category->icon()">{{ $idea->category->label() }}</flux:badge>
        <flux:badge>{{ $idea->status->label() }}</flux:badge>
    </div>

    @if ($idea->photoUrl())
        <img src="{{ $idea->photoUrl() }}" alt="{{ $idea->title }}" class="w-full rounded-lg">
    @endif

    <dl class="space-y-2">
        @foreach ([
            __('Region') => $idea->region,
            __('Description') => $idea->description,
            __('Cost per person') => $idea->costLabel(),
            __('Duration') => $idea->duration?->value,
            __('Booking required') => $idea->booking_required ? __('Yes') : __('No'),
            __('Book-ahead note') => $idea->book_ahead_note,
            __('Added by') => $idea->creator?->user->name,
        ] as $term => $value)
            @if ($value !== null)
                <div>
                    <dt class="text-sm font-medium">{{ $term }}</dt>
                    <dd class="whitespace-pre-line break-words">{{ $value }}</dd>
                </div>
            @endif
        @endforeach
    </dl>

    @if ($idea->url)
        <a href="{{ $idea->url }}" target="_blank" rel="noopener noreferrer" class="flex min-h-11 items-center break-all underline">{{ $idea->url }}</a>
    @endif

    @if ($idea->decider && $idea->decided_at)
        <p>{{ __('Decided by :name', ['name' => $idea->decider->user->name]) }}, {{ $idea->decided_at->setTimezone($trip->currentTimezone())->format('j M Y, H:i') }}</p>
    @endif

    <div class="flex flex-wrap gap-2">
        @can('update', $idea)
            <flux:button :href="route('trips.ideas.edit', [$trip, $idea])" class="min-h-11">{{ __('Edit') }}</flux:button>
        @endcan
        @can('delete', $idea)
            <flux:button wire:click="delete" wire:confirm="{{ __('Delete this idea?') }}" class="min-h-11">{{ __('Delete') }}</flux:button>
        @endcan
    </div>

    @can('changeStatus', $idea)
        <form wire:submit="changeStatus" class="flex flex-wrap items-end gap-2">
            <flux:select wire:model="status" :label="__('Status')" class="min-h-11">
                @foreach ($statuses as $case)
                    <flux:select.option value="{{ $case->value }}">{{ $case->label() }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:button type="submit" class="min-h-11">{{ __('Change status') }}</flux:button>
        </form>
    @endcan

    <section class="space-y-2">
        <flux:heading size="lg">{{ __('Votes') }}</flux:heading>
        <p>{{ __('Group score: :score', ['score' => $groupScore]) }}</p>
        <ul class="space-y-2">
            @foreach ($votes as $vote)
                <li wire:key="vote-{{ $vote->id }}">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="size-3 rounded-full {{ $vote->member?->color->dotClass() }}" aria-hidden="true"></span>
                        <span class="font-medium">{{ $vote->member?->user->name }}</span>
                        <span>{{ $voteLabels[$vote->score] }} ({{ $vote->score }})</span>
                    </div>
                    @if ($vote->note)
                        <p class="text-sm break-words">{{ $vote->note }}</p>
                    @endif
                </li>
            @endforeach
        </ul>
    </section>

    <livewire:idea-comments :trip="$trip" :idea="$idea" />
</div>

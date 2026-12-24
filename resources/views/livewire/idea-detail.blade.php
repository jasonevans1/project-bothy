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
        <p>{{ __('Decided by :name', ['name' => $idea->decider->user->name]) }}, {{ $idea->decided_at->setTimezone($trip->currentTimezone())->format('j M Y, g:i A T') }}</p>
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
        <livewire:vote-buttons :trip="$trip" :idea="$idea" :with-note="true" :score="$myVote?->score" :note="$myVote?->note ?? ''" :key="'vote-buttons-'.$idea->id.'-'.$idea->status->value" />
        <p>{{ __('Group score: :score', ['score' => $score->groupScore()]) }}</p>
        <p>{{ __(':in of :members voted', ['in' => $score->votesIn(), 'members' => $score->members()]) }}</p>
        @if ($idea->status !== \App\Enums\IdeaStatus::Passed)
            @if ($score->hasConsensus())
                <flux:badge color="green" icon="check">{{ __('Consensus') }}</flux:badge>
            @endif
            <p>{{ __('Suggested: :mode', ['mode' => $score->mode()->label()]) }}</p>
            @if ($score->mode() === \App\Enums\SuggestedMode::Split)
                <p class="break-words">{{ __('Interested: :names', ['names' => $interestedNames]) }}</p>
            @endif
        @endif
        <ul class="space-y-2">
            @foreach ($votes as $vote)
                <li wire:key="vote-{{ $vote->id }}">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="size-3 rounded-full {{ $vote->member?->color->dotClass() }}" aria-hidden="true"></span>
                        <span class="font-medium">{{ $vote->member?->user->name }}</span>
                        @php($choice = \App\Enums\VoteScore::from($vote->score))
                        <span><span aria-hidden="true">{{ $choice->emoji() }}</span> {{ $choice->label() }} ({{ $vote->score }})</span>
                    </div>
                    @if ($vote->note)
                        <p class="text-sm break-words">{{ $vote->note }}</p>
                    @endif
                </li>
            @endforeach
        </ul>
    </section>

    <section class="space-y-2">
        <flux:heading size="lg">{{ __('To-dos') }}</flux:heading>
        <ul class="space-y-2">
            @foreach ($todos as $todo)
                <li wire:key="todo-{{ $todo->id }}">
                    @can('update', $todo)
                        <a href="{{ route('trips.todos.edit', [$trip, $todo]) }}" class="flex min-h-11 items-center break-words underline">{{ $todo->title }}</a>
                    @else
                        <p class="break-words">{{ $todo->title }}</p>
                    @endcan
                    <p class="flex flex-wrap gap-x-3 text-sm">
                        <span>{{ $todo->assignee?->user->name ?? __('Unassigned') }}</span>
                        @if ($todo->due_on)
                            <span>{{ __('Due :date', ['date' => $todo->due_on->format('j M Y')]) }}</span>
                        @endif
                        @if ($todo->done_at)
                            <span>{{ __('Done') }}</span>
                        @endif
                    </p>
                </li>
            @endforeach
        </ul>
        <flux:button :href="route('trips.todos.create', [$trip, 'idea' => $idea->id])" class="min-h-11">{{ __('Add to-do') }}</flux:button>
    </section>

    <livewire:idea-comments :trip="$trip" :idea="$idea" />
</div>

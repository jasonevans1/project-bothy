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

    <section class="space-y-2">
        <flux:heading size="lg">{{ __('Votes') }}</flux:heading>
        <livewire:vote-buttons :trip="$trip" :idea="$idea" :with-note="true" :score="$myVote?->score" :note="$myVote?->note ?? ''" :key="'vote-buttons-'.$idea->id.'-'.$idea->status->value" />
        <div class="flex items-start justify-between gap-3 border-b border-zinc-200 pt-2 pb-3 dark:border-zinc-700">
            <div>
                <p class="text-sm font-medium">{{ __('Group score') }}</p>
                <p class="text-2xl font-medium tabular-nums">{{ $score->groupScore() }}</p>
            </div>
            <div class="space-y-1 text-right">
                <flux:text>{{ __(':in of :members voted', ['in' => $score->votesIn(), 'members' => $score->members()]) }}</flux:text>
                @if ($idea->status !== \App\Enums\IdeaStatus::Passed)
                    @if ($score->hasConsensus())
                        <flux:badge color="green" icon="check">{{ __('Consensus') }}</flux:badge>
                    @endif
                    <flux:text>{{ __('Suggested: :mode', ['mode' => $score->mode()->label()]) }}</flux:text>
                    @if ($score->mode() === \App\Enums\SuggestedMode::Split)
                        <flux:text class="break-words">{{ __('Interested: :names', ['names' => $interestedNames]) }}</flux:text>
                    @endif
                @endif
            </div>
        </div>
        <ul class="space-y-2">
            @foreach ($votes as $vote)
                <li wire:key="vote-{{ $vote->id }}">
                    <div class="flex items-center justify-between gap-2">
                        <span class="flex min-w-0 items-center gap-2">
                            <span class="size-3 shrink-0 rounded-full {{ $vote->member?->color->dotClass() }}" aria-hidden="true"></span>
                            <span class="break-words font-medium">{{ $vote->member?->user->name }}</span>
                        </span>
                        @php($choice = \App\Enums\VoteScore::from($vote->score))
                        <span class="shrink-0"><span aria-hidden="true">{{ $choice->emoji() }}</span> {{ $choice->label() }} ({{ $vote->score }})</span>
                    </div>
                    @if ($vote->note)
                        <flux:text class="break-words">{{ $vote->note }}</flux:text>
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

    @if (auth()->user()->can('changeStatus', $idea) || auth()->user()->can('update', $idea) || auth()->user()->can('delete', $idea))
        <section class="space-y-3">
            <flux:heading size="lg" level="2">{{ __('Manage idea') }}</flux:heading>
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
            <div class="flex flex-wrap gap-2">
                @can('update', $idea)
                    <flux:button :href="route('trips.ideas.edit', [$trip, $idea])" class="min-h-11">{{ __('Edit') }}</flux:button>
                @endcan
                @can('delete', $idea)
                    <flux:button wire:click="delete" wire:confirm="{{ __('Delete this idea?') }}" variant="danger" class="ms-auto min-h-11">{{ __('Delete') }}</flux:button>
                @endcan
            </div>
        </section>
    @endif
</div>

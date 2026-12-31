<div class="mx-auto max-w-280 space-y-6 pb-8 text-zinc-800 sm:pt-4 dark:text-white">
    <header class="flex items-start justify-between gap-6">
        <div class="min-w-0 space-y-3">
            <flux:heading size="xl" level="1" class="break-words">{{ $idea->title }}</flux:heading>
            <div class="flex flex-wrap items-center gap-2">
                <flux:badge :icon="$idea->category->icon()">{{ $idea->category->label() }}</flux:badge>
                @can('changeStatus', $idea)
                    <flux:dropdown class="-my-2.5">
                        <button type="button" class="flex min-h-11 cursor-pointer items-center" aria-label="{{ __('Status: :status. Change status', ['status' => $idea->status->label()]) }}">
                            <flux:badge icon:trailing="chevron-down">{{ $idea->status->label() }}</flux:badge>
                        </button>
                        <flux:menu>
                            @foreach ($statuses as $case)
                                <flux:menu.item wire:key="status-{{ $case->value }}" x-on:click="$wire.status = '{{ $case->value }}'; $wire.changeStatus()">{{ $case->label() }}</flux:menu.item>
                            @endforeach
                        </flux:menu>
                    </flux:dropdown>
                @else
                    <flux:badge>{{ $idea->status->label() }}</flux:badge>
                @endcan
                @if ($idea->creator)
                    <flux:text class="sm:ms-1">{{ __('Added by :name', ['name' => $idea->creator->user->name]) }}</flux:text>
                @endif
                @if ($idea->decider && $idea->decided_at)
                    <flux:text class="sm:ms-1">{{ __('Decided by :name', ['name' => $idea->decider->user->name]) }}, {{ $idea->decided_at->setTimezone($trip->currentTimezone())->format('j M Y, g:i A T') }}</flux:text>
                @endif
            </div>
        </div>
        @if (auth()->user()->can('update', $idea) || auth()->user()->can('delete', $idea))
            <div class="flex shrink-0 gap-2">
                @can('update', $idea)
                    <flux:button :href="route('trips.ideas.edit', [$trip, $idea])" class="min-h-11">{{ __('Edit') }}</flux:button>
                @endcan
                @can('delete', $idea)
                    <flux:dropdown position="bottom" align="end">
                        <flux:button icon="ellipsis-horizontal" class="size-11!" :aria-label="__('More actions')" />
                        <flux:menu>
                            <flux:menu.item variant="danger" wire:click="delete" wire:confirm="{{ __('Delete this idea?') }}">{{ __('Delete') }}</flux:menu.item>
                        </flux:menu>
                    </flux:dropdown>
                @endcan
            </div>
        @endif
    </header>

    <section aria-label="{{ __('Group result') }}" class="flex items-center justify-between gap-4 rounded-lg border border-zinc-200 p-4 sm:gap-8 sm:px-6 sm:py-5 dark:border-zinc-700">
        <div class="min-w-0 space-y-2">
            @if ($idea->status !== \App\Enums\IdeaStatus::Passed)
                <div class="flex flex-wrap items-center gap-2 font-medium">
                    {{ __('Suggested:') }}
                    <flux:badge :color="$score->mode()->color()">{{ $score->mode()->label() }}</flux:badge>
                    @if ($score->hasConsensus())
                        <flux:badge color="green" icon="check">{{ __('Consensus') }}</flux:badge>
                    @endif
                </div>
            @endif
            <p class="break-words">{{ $summary }}</p>
        </div>
        <div class="shrink-0 text-right">
            <flux:text>{{ __('Group score') }}</flux:text>
            <p><span class="text-2xl font-medium tabular-nums">{{ $score->groupScore() }}</span> <span class="text-zinc-500 dark:text-zinc-400">{{ __('of :max', ['max' => $score->maxScore()]) }}</span></p>
        </div>
    </section>

    <div class="grid items-start gap-8 lg:grid-cols-[minmax(0,1fr)_--spacing(100)] lg:gap-12 lg:pt-2">
        {{-- First in the markup, so voting comes before the details on phones. --}}
        <aside class="min-w-0 space-y-4 lg:order-last">
            <section class="space-y-3 rounded-lg border border-zinc-200 p-4 sm:p-5 dark:border-zinc-700">
                <flux:heading size="lg" level="2">{{ __('Your vote') }}</flux:heading>
                <livewire:vote-buttons :trip="$trip" :idea="$idea" :with-note="true" :score="$myVote?->score" :note="$myVote?->note ?? ''" :key="'vote-buttons-'.$idea->id.'-'.$idea->status->value" />
            </section>

            <section class="rounded-lg border border-zinc-200 p-4 sm:p-5 dark:border-zinc-700">
                <div class="flex items-center justify-between gap-2">
                    <flux:heading size="lg" level="2">{{ __('Group votes') }}</flux:heading>
                    <flux:text>{{ __(':in of :members voted', ['in' => $score->votesIn(), 'members' => $score->members()]) }}</flux:text>
                </div>
                @if ($votes->isNotEmpty())
                    <ul class="mt-2 -mb-2 divide-y divide-zinc-200 text-sm dark:divide-zinc-700">
                        @foreach ($votes as $vote)
                            @php($choice = \App\Enums\VoteScore::from($vote->score))
                            <li wire:key="vote-{{ $vote->id }}" class="py-2.5">
                                <div class="flex items-center gap-2">
                                    <span class="size-3 shrink-0 rounded-full {{ $vote->member?->color->dotClass() }}" aria-hidden="true"></span>
                                    <span class="min-w-0 flex-1 break-words font-medium">{{ $vote->member?->user->name }}</span>
                                    <span class="shrink-0"><span class="me-1" aria-hidden="true">{{ $choice->emoji() }}</span> {{ $choice->label() }}</span>
                                    <span class="w-4 shrink-0 text-right text-zinc-500 tabular-nums dark:text-zinc-400">{{ $vote->score }}</span>
                                </div>
                                @if ($vote->note)
                                    <flux:text class="ms-5 break-words">{{ $vote->note }}</flux:text>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </aside>

        <div class="min-w-0 divide-y divide-zinc-200 *:py-8 *:first:pt-0 *:last:pb-0 dark:divide-zinc-700">
            <section class="space-y-6">
                <div class="space-y-3">
                    <flux:heading size="lg" level="2">{{ __('About this idea') }}</flux:heading>
                    <div class="flex flex-col gap-4 sm:flex-row sm:gap-8">
                        <div class="min-w-0 flex-1 space-y-1">
                            @if ($idea->description)
                                <p class="whitespace-pre-line break-words">{{ $idea->description }}</p>
                            @else
                                <flux:text>{{ __('No description yet.') }}</flux:text>
                            @endif
                            @if ($idea->url)
                                <a href="{{ $idea->url }}" target="_blank" rel="noopener noreferrer" class="flex min-h-11 w-fit max-w-full items-center gap-1.5 text-sm font-medium underline underline-offset-3">
                                    <span class="min-w-0 break-all">{{ $idea->linkLabel() }}</span>
                                    <flux:icon.arrow-top-right-on-square variant="micro" class="shrink-0 text-zinc-500 dark:text-zinc-400" />
                                </a>
                            @endif
                        </div>
                        @if ($idea->photoUrl())
                            <img src="{{ $idea->photoUrl() }}" alt="{{ $idea->title }}" class="w-full shrink-0 self-start rounded-lg sm:w-56">
                        @else
                            @can('update', $idea)
                                <div class="flex min-h-38 shrink-0 flex-col items-center justify-center gap-3 rounded-lg border border-dashed border-zinc-300 p-4 text-center sm:w-56 dark:border-zinc-600">
                                    <flux:text>{{ __('No photo yet. Help the group picture it.') }}</flux:text>
                                    <flux:button :href="route('trips.ideas.edit', [$trip, $idea])" class="min-h-11">{{ __('Add photo') }}</flux:button>
                                </div>
                            @endcan
                        @endif
                    </div>
                </div>

                <dl class="grid grid-cols-2 gap-x-6 gap-y-4 sm:grid-cols-[repeat(4,auto)] sm:justify-between">
                    @foreach ([
                        __('Region') => $idea->region,
                        __('Duration') => $idea->duration ? ucfirst($idea->duration->value) : null,
                        __('Cost per person') => $idea->cost(),
                        __('Booking required') => $idea->booking_required ? __('Yes') : __('No'),
                        __('Book-ahead note') => $idea->book_ahead_note,
                    ] as $term => $value)
                        @if ($value !== null)
                            <div @class(['min-w-0', 'col-span-full' => $loop->last])>
                                <dt class="text-sm text-zinc-500 dark:text-zinc-400">{{ $term }}</dt>
                                <dd class="mt-0.5 break-words font-medium">{{ $value }}</dd>
                            </div>
                        @endif
                    @endforeach
                </dl>
            </section>

            <section class="space-y-2">
                <div class="flex items-center justify-between gap-6">
                    <div class="min-w-0 space-y-1">
                        <flux:heading size="lg" level="2">{{ __('To-dos') }}</flux:heading>
                        @if ($todos->isEmpty())
                            <flux:text>{{ $idea->category === \App\Enums\IdeaCategory::Golf ? __('No to-dos yet. Add anything to sort out first, like club hire.') : __('No to-dos yet. Add anything to sort out first.') }}</flux:text>
                        @endif
                    </div>
                    <flux:button :href="route('trips.todos.create', [$trip, 'idea' => $idea->id])" class="min-h-11 shrink-0">{{ __('Add to-do') }}</flux:button>
                </div>
                @if ($todos->isNotEmpty())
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
                @endif
            </section>

            <livewire:idea-comments :trip="$trip" :idea="$idea" :split="$split" :key="'comments-'.$idea->id" />
        </div>
    </div>
</div>

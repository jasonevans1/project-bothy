<div class="mx-auto max-w-5xl space-y-4">
    <flux:heading size="xl">{{ __('Interest matrix') }}</flux:heading>

    @include('livewire.idea-filters', ['sorts' => ['score' => __('Group score'), 'title' => __('Title')]])

    <div class="overflow-x-auto">
        <table class="w-full border-separate border-spacing-1 text-sm">
            <thead>
                <tr class="align-bottom">
                    <th scope="col" class="sticky left-0 z-10 min-w-30 max-w-40 bg-zinc-50 text-left dark:bg-zinc-900">{{ __('Idea') }}</th>
                    @foreach ($members as $member)
                        <th scope="col" class="w-10.5 min-w-10.5" title="{{ $member->user->name }}">
                            <span class="mx-auto mb-1 block size-2.5 rounded-full {{ $member->color->dotClass() }}" aria-hidden="true"></span>
                            <span aria-hidden="true">{{ $member->initials() }}</span>
                            <span class="sr-only">{{ $member->user->name }}</span>
                        </th>
                    @endforeach
                    <th scope="col">{{ __('Group score') }}</th>
                    <th scope="col">{{ __('Consensus') }}</th>
                    <th scope="col">{{ __('Suggested mode') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($ideas as $idea)
                    @php($votes = $idea->votes->keyBy('member_id'))
                    @php($score = $scores[$idea->id])
                    @php($passed = $idea->status === \App\Enums\IdeaStatus::Passed)
                    <tr wire:key="idea-{{ $idea->id }}">
                        <th scope="row" class="sticky left-0 z-10 min-w-30 max-w-40 bg-zinc-50 text-left dark:bg-zinc-900 font-medium">
                            <a class="block min-h-11 py-3 underline" href="{{ route('trips.ideas.show', [$trip, $idea]) }}">{{ $idea->title }}</a>
                        </th>
                        @foreach ($members as $member)
                            @php($cast = ($vote = $votes->get($member->id)) ? \App\Enums\VoteScore::from($vote->score) : null)
                            <td data-cell class="w-10.5 min-w-10.5 rounded border p-2 text-center {{ $cast?->cellClass() ?? 'border-dashed border-zinc-400' }}">
                                <span aria-hidden="true">{{ $cast?->emoji() }}</span>
                                <span class="sr-only">{{ $member->user->name }}: {{ $cast?->label() ?? __('not voted') }}</span>
                            </td>
                        @endforeach
                        <td class="text-center">{{ $score->groupScore() }}</td>
                        <td class="text-center">
                            @if (! $passed && $score->hasConsensus())
                                <flux:badge>{{ __('Consensus') }}</flux:badge>
                            @endif
                        </td>
                        <td class="text-center">{{ $passed ? '' : $score->mode()->label() }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @if ($splitGroups->isNotEmpty())
        <section class="space-y-3">
            <flux:heading size="lg" level="2">{{ __('Split ideas') }}</flux:heading>
            @foreach ($splitGroups as $group)
                <div wire:key="split-{{ $loop->index }}">
                    <flux:heading level="3">{{ $group['label'] }}: {{ trans_choice(':count idea|:count ideas', $group['ideas']->count()) }}</flux:heading>
                    <ul>
                        @foreach ($group['ideas'] as $idea)
                            <li wire:key="split-idea-{{ $idea->id }}">
                                <a class="block min-h-11 py-3 underline" href="{{ route('trips.ideas.show', [$trip, $idea]) }}">{{ $idea->title }}</a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </section>
    @endif
</div>

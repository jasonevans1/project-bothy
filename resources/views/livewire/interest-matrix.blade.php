<div class="mx-auto max-w-5xl space-y-4">
    <flux:heading size="xl">{{ __('Interest matrix') }}</flux:heading>

    <div class="grid grid-cols-2 gap-2 lg:grid-cols-4">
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
        <flux:select wire:model.live="sort" :label="__('Sort by')" class="min-h-11">
            <flux:select.option value="score">{{ __('Group score') }}</flux:select.option>
            <flux:select.option value="title">{{ __('Title') }}</flux:select.option>
        </flux:select>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full border-separate border-spacing-1 text-sm">
            <thead>
                <tr>
                    <th scope="col" class="sticky left-0 z-10 min-w-32 max-w-40 bg-zinc-50 text-left dark:bg-zinc-900">{{ __('Idea') }}</th>
                    @foreach ($members as $member)
                        <th scope="col" class="w-11 min-w-11" title="{{ $member->user->name }}">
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
                        <th scope="row" class="sticky left-0 z-10 min-w-32 max-w-40 bg-zinc-50 text-left dark:bg-zinc-900 font-medium">
                            <a class="block min-h-11 py-3 underline" href="{{ route('trips.ideas.show', [$trip, $idea]) }}">{{ $idea->title }}</a>
                        </th>
                        @foreach ($members as $member)
                            @php($cast = ($vote = $votes->get($member->id)) ? \App\Enums\VoteScore::from($vote->score) : null)
                            <td data-cell class="w-11 min-w-11 rounded border p-2 text-center {{ $cast?->cellClass() ?? 'border-dashed border-zinc-400' }}">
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

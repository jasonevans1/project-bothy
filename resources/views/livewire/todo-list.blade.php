<div class="mx-auto max-w-5xl space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <flux:heading size="xl">{{ __('To-dos') }}</flux:heading>
        <flux:button variant="primary" class="min-h-11" :href="route('trips.todos.create', $trip)">{{ __('Add to-do') }}</flux:button>
    </div>

    <flux:select wire:model.live="filter" :label="__('Show')" class="min-h-11">
        <flux:select.option value="mine">{{ __('Mine') }}</flux:select.option>
        <flux:select.option value="open">{{ __('All open') }}</flux:select.option>
        <flux:select.option value="done">{{ __('Done') }}</flux:select.option>
    </flux:select>

    @if ($todos->isNotEmpty())
        <ul class="divide-y divide-zinc-200 rounded-lg border border-zinc-200 dark:divide-zinc-700 dark:border-zinc-700">
            @foreach ($todos as $todo)
                <li wire:key="todo-{{ $todo->id }}" class="flex min-h-15 items-center">
                    <label class="flex size-11 shrink-0 cursor-pointer items-center justify-center">
                        <flux:checkbox :checked="(bool) $todo->done_at" wire:change="toggle({{ $todo->id }}, {{ $todo->done_at ? 'false' : 'true' }})" :aria-label="($todo->done_at ? __('Mark not done') : __('Mark done')).': '.$todo->title" />
                    </label>
                    <div class="min-w-0 grow py-2 pe-3">
                        {{-- ponytail: the policy looks up the member per row; fine for five people. --}}
                        @can('update', $todo)
                            <a class="block break-words font-medium underline" href="{{ route('trips.todos.edit', [$trip, $todo]) }}">{{ $todo->title }}</a>
                        @else
                            <div class="break-words font-medium">{{ $todo->title }}</div>
                        @endcan
                        <flux:text class="flex flex-wrap items-center gap-x-3 gap-y-1">
                            <span class="flex items-center gap-1.5">
                                @if ($todo->assignee)
                                    <span class="size-2.5 shrink-0 rounded-full {{ $todo->assignee->color->dotClass() }}" aria-hidden="true"></span>
                                @endif
                                {{ $todo->assignee?->user->name ?? __('Unassigned') }}
                            </span>
                            @if ($todo->due_on)
                                <span>{{ __('Due') }} {{ $todo->due_on->format('j M') }}</span>
                            @endif
                            @if ($todo->idea)
                                <a class="break-words underline" href="{{ route('trips.ideas.show', [$trip, $todo->idea]) }}">{{ $todo->idea->title }}</a>
                            @endif
                            @if ($todo->done_at)
                                <span>{{ __('Done by :name on :date', ['name' => $todo->completer?->user->name, 'date' => $todo->done_at->setTimezone($trip->currentTimezone())->format('j M')]) }}</span>
                            @endif
                            @if (! $todo->done_at && $todo->due_on && $todo->due_on->toDateString() < $today)
                                <flux:badge size="sm" color="red">{{ __('Overdue') }}</flux:badge>
                            @endif
                        </flux:text>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</div>

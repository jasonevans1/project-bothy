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

    <ul class="space-y-3">
        @foreach ($todos as $todo)
            <li wire:key="todo-{{ $todo->id }}" class="rounded-lg border p-3">
                <div class="break-words font-medium">
                    {{-- ponytail: the policy looks up the member per row; fine for five people. --}}
                    @can('update', $todo)
                        <a class="block min-h-11 py-2 underline" href="{{ route('trips.todos.edit', [$trip, $todo]) }}">{{ $todo->title }}</a>
                    @else
                        {{ $todo->title }}
                    @endcan
                </div>
                <div class="text-sm">{{ $todo->assignee?->user->name ?? __('Unassigned') }}</div>
                @if ($todo->due_on)
                    <div class="text-sm">{{ __('Due') }} {{ $todo->due_on->format('j M') }}</div>
                @endif
                @if ($todo->idea)
                    <a class="block min-h-11 break-words py-2 text-sm underline" href="{{ route('trips.ideas.show', [$trip, $todo->idea]) }}">{{ $todo->idea->title }}</a>
                @endif
                @if ($todo->done_at)
                    <div class="text-sm">{{ __('Done by :name on :date', ['name' => $todo->completer?->user->name, 'date' => $todo->done_at->setTimezone($trip->currentTimezone())->format('j M')]) }}</div>
                @endif
                @if (! $todo->done_at && $todo->due_on && $todo->due_on->toDateString() < $today)
                    <flux:badge color="red">{{ __('Overdue') }}</flux:badge>
                @endif
                <flux:button wire:click="toggle({{ $todo->id }}, {{ $todo->done_at ? 'false' : 'true' }})" class="min-h-11" aria-label="{{ ($todo->done_at ? __('Mark not done') : __('Mark done')).': '.$todo->title }}">
                    {{ $todo->done_at ? __('Mark not done') : __('Mark done') }}
                </flux:button>
            </li>
        @endforeach
    </ul>
</div>

<?php

namespace App\Livewire;

use App\Actions\ToggleTodo;
use App\Models\Trip;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

class TodoList extends Component
{
    #[Locked]
    public Trip $trip;

    #[Url]
    public string $filter = 'open';

    public function mount(): void
    {
        $this->authorize('view', $this->trip);
    }

    /** The row sends the state it wants, so a stale page never undoes someone else's change. */
    public function toggle(int $id, bool $done, ToggleTodo $toggleTodo): void
    {
        $this->authorize('view', $this->trip);
        $todo = $this->trip->todos()->findOrFail($id);
        $this->authorize('toggle', $todo);

        $toggleTodo->handle($todo, auth()->user()->memberIn($this->trip->id) ?? abort(403), $done);
    }

    public function render(): View
    {
        $member = auth()->user()->memberIn($this->trip->id) ?? abort(403);

        // The filter comes from the query string, so anything can arrive in it.
        if (! in_array($this->filter, ['mine', 'open', 'done'], true)) {
            $this->reset('filter');
        }

        return view('livewire.todo-list', [
            'today' => $this->trip->today()->toDateString(),
            'todos' => $this->trip->todos()
                ->when($this->filter === 'done',
                    fn (Builder $query) => $query->whereNotNull('done_at')->latest('done_at')->latest('id'),
                    fn (Builder $query) => $query->whereNull('done_at')->orderByRaw('due_on is null')->orderBy('due_on')->orderBy('id'))
                ->when($this->filter === 'mine', fn (Builder $query) => $query->where('assignee_id', $member->id))
                ->with(['assignee.user', 'completer.user', 'idea'])
                ->get(),
        ]);
    }
}

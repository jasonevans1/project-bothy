<?php

namespace App\Livewire;

use App\Actions\DeleteTodo;
use App\Actions\SaveTodo;
use App\Models\Todo;
use App\Models\Trip;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

class TodoForm extends Component
{
    #[Locked]
    public Trip $trip;

    #[Locked]
    public ?Todo $todo = null;

    public string $title = '';

    public string $notes = '';

    public string $assigneeId = '';

    public string $dueOn = '';

    public string $ideaId = '';

    public string $blockId = '';

    public function mount(): void
    {
        $this->authorizeSave();

        if ($todo = $this->todo) {
            $this->title = $todo->title;
            $this->notes = $todo->notes ?? '';
            $this->assigneeId = (string) $todo->assignee_id;
            $this->dueOn = $todo->due_on?->toDateString() ?? '';
            $this->ideaId = (string) $todo->idea?->id;
            $this->blockId = (string) $todo->status_block_id;
        } else {
            $this->ideaId = (string) $this->trip->ideas()->find(request()->integer('idea'))?->id;
        }
    }

    public function save(SaveTodo $saveTodo): void
    {
        $this->authorizeSave();

        // A removed member keeps the to-do they already have; nobody can be newly assigned to them.
        $assigneeRules = $this->assigneeId === (string) $this->todo?->assignee_id
            ? []
            : [Rule::exists('members', 'id')->where('trip_id', $this->trip->id)->whereNull('deleted_at')];

        $this->validate([
            'title' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'assigneeId' => ['nullable', ...$assigneeRules],
            'dueOn' => ['nullable', 'date_format:Y-m-d'],
            'ideaId' => ['nullable', Rule::exists('ideas', 'id')->where('trip_id', $this->trip->id)->whereNull('deleted_at')],
            'blockId' => ['nullable', Rule::exists('status_blocks', 'id')->where('trip_id', $this->trip->id)],
        ]);

        $by = auth()->user()?->memberIn($this->trip->id) ?? abort(403);

        $saveTodo->handle($this->trip, $by, [
            'title' => $this->title,
            'notes' => $this->notes === '' ? null : $this->notes,
            'assignee_id' => $this->assigneeId === '' ? null : (int) $this->assigneeId,
            'due_on' => $this->dueOn === '' ? null : $this->dueOn,
            'idea_id' => $this->ideaId === '' ? null : (int) $this->ideaId,
            'status_block_id' => $this->blockId === '' ? null : (int) $this->blockId,
        ], $this->todo);

        $this->redirectRoute('trips.todos', $this->trip);
    }

    public function delete(DeleteTodo $deleteTodo): void
    {
        $todo = $this->todo ?? abort(404);
        $this->authorize('delete', $todo);

        $deleteTodo->handle($todo);

        $this->redirectRoute('trips.todos', $this->trip);
    }

    public function render(): View
    {
        $members = $this->trip->members()->with('user')->get();

        if ($this->todo?->assignee?->trashed()) {
            $members->push($this->todo->assignee);
        }

        return view('livewire.todo-form', [
            'members' => $members->sortBy('user.name'),
            'ideas' => $this->trip->ideas()->orderBy('title')->get(),
            'blocks' => $this->trip->statusBlocks()->orderBy('position')->orderBy('id')->get(),
        ]);
    }

    private function authorizeSave(): void
    {
        if ($this->todo) {
            $this->authorize('update', $this->todo);
        } else {
            $this->authorize('create', [Todo::class, $this->trip]);
        }
    }
}

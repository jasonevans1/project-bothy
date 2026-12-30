<?php

namespace App\Livewire;

use App\Models\Comment;
use App\Models\Idea;
use App\Models\Trip;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Reactive;
use Livewire\Component;

class IdeaComments extends Component
{
    #[Locked]
    public Trip $trip;

    #[Locked]
    public Idea $idea;

    /** The group is split, so an empty thread offers questions to start with. */
    #[Reactive]
    public bool $split = false;

    public string $body = '';

    public ?int $editingId = null;

    public string $editingBody = '';

    public function mount(): void
    {
        $this->authorize('view', $this->idea);
    }

    public function add(): void
    {
        $this->authorize('comment', $this->idea);
        $member = auth()->user()?->memberIn($this->trip->id) ?? abort(403);

        $data = $this->validate(['body' => ['required', 'string', 'max:2000']], attributes: ['body' => 'comment']);

        $this->idea->comments()->create([...$data, 'member_id' => $member->id]);

        $this->reset('body');
    }

    public function edit(int $id): void
    {
        $comment = $this->comment($id);
        $this->authorize('update', $comment);

        $this->editingId = $comment->id;
        $this->editingBody = $comment->body;
    }

    public function save(): void
    {
        $comment = $this->comment((int) $this->editingId);
        $this->authorize('update', $comment);

        $data = $this->validate(['editingBody' => ['required', 'string', 'max:2000']], attributes: ['editingBody' => 'comment']);

        $comment->update(['body' => $data['editingBody']]);

        $this->cancel();
    }

    public function cancel(): void
    {
        $this->reset('editingId', 'editingBody');
        $this->resetValidation();
    }

    public function delete(int $id): void
    {
        $comment = $this->comment($id);
        $this->authorize('delete', $comment);

        $comment->delete();
    }

    public function render(): View
    {
        return view('livewire.idea-comments', [
            'comments' => $this->idea->comments()->with('member.user')->orderBy('created_at')->orderBy('id')->get(),
            'timezone' => $this->trip->currentTimezone(),
        ]);
    }

    private function comment(int $id): Comment
    {
        return $this->idea->comments()->findOrFail($id);
    }
}

<?php

namespace App\Livewire;

use App\Enums\BlockStatus;
use App\Models\Member;
use App\Models\StatusBlock;
use App\Models\Trip;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;

class StatusBlocks extends Component
{
    #[Locked]
    public Trip $trip;

    #[Url]
    public bool $showDone = false;

    public ?int $editingId = null;

    public bool $showForm = false;

    public string $title = '';

    public string $status = 'not_started';

    public string $note = '';

    public string $ownerId = '';

    public function mount(): void
    {
        $this->authorize('view', $this->trip);
    }

    /** An item was marked done from Needs your attention. */
    #[On('planning-changed')]
    public function refreshBlocks(): void
    {
        $this->authorize('view', $this->trip);
    }

    public function add(): void
    {
        $this->authorize('create', [StatusBlock::class, $this->trip]);

        $this->cancel();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $block = $this->block($id);
        $this->authorize('update', $block);

        $this->resetValidation();
        $this->showForm = true;
        $this->editingId = $block->id;
        $this->title = $block->title;
        $this->status = $block->status->value;
        $this->note = $block->note ?? '';
        $this->ownerId = (string) $block->owner_member_id;
    }

    public function save(): void
    {
        $block = $this->editingId === null ? null : $this->block($this->editingId);
        $block ? $this->authorize('update', $block) : $this->authorize('create', [StatusBlock::class, $this->trip]);

        // A removed member keeps the item they already have; nobody can be newly assigned to them.
        $ownerRules = $this->ownerId === (string) $block?->owner_member_id
            ? []
            : [Rule::exists('members', 'id')->where('trip_id', $this->trip->id)->whereNull('deleted_at')];

        $data = $this->validate([
            'title' => ['required', 'string', 'max:60'],
            'status' => ['required', Rule::enum(BlockStatus::class)],
            'note' => ['nullable', 'string', 'max:120', 'not_regex:/[\r\n]/'],
            'ownerId' => ['nullable', ...$ownerRules],
        ]);
        unset($data['ownerId']);
        $data['owner_member_id'] = $this->ownerId === '' ? null : (int) $this->ownerId;

        if ($block) {
            $block->update($data);
        } else {
            $last = $this->trip->statusBlocks()->max('position');
            $this->trip->statusBlocks()->create([...$data, 'position' => is_int($last) ? $last + 1 : 0]);
        }

        $this->cancel();
        $this->dispatch('planning-changed')->to(TripHome::class);
    }

    public function cancel(): void
    {
        $this->reset('showForm', 'editingId', 'title', 'status', 'note', 'ownerId');
        $this->resetValidation();
    }

    public function moveUp(int $id): void
    {
        $this->move($id, fn (int $at): int => $at - 1);
    }

    public function moveDown(int $id): void
    {
        $this->move($id, fn (int $at): int => $at + 1);
    }

    /** Dropped at a new place among the items on screen. */
    public function sort(int $id, int $position): void
    {
        $this->move($id, fn (): int => $position);
    }

    public function delete(int $id): void
    {
        $block = $this->block($id);
        $this->authorize('delete', $block);
        $block->delete();

        if ($this->editingId === $id) {
            $this->cancel();
        }

        $this->dispatch('planning-changed')->to(TripHome::class);
    }

    public function render(): View
    {
        $all = $this->ordered()->with('owner.user')->get();
        $canEdit = Gate::allows('create', [StatusBlock::class, $this->trip]);

        return view('livewire.status-blocks', [
            'blocks' => $this->visible($all),
            'counts' => $all->countBy(fn (StatusBlock $block): string => $block->status->value),
            'canEdit' => $canEdit,
            'members' => $canEdit ? $this->members() : [],
            'statuses' => BlockStatus::cases(),
        ]);
    }

    private function block(int $id): StatusBlock
    {
        return $this->trip->statusBlocks()->findOrFail($id);
    }

    /** @return HasMany<StatusBlock, Trip> */
    private function ordered(): HasMany
    {
        return $this->trip->statusBlocks()->orderBy('position')->orderBy('id');
    }

    /**
     * @param  Collection<int, StatusBlock>  $blocks
     * @return Collection<int, StatusBlock>
     */
    private function visible(Collection $blocks): Collection
    {
        return $this->showDone ? $blocks : $blocks->reject(fn (StatusBlock $block): bool => $block->status === BlockStatus::Done)->values();
    }

    /** @return Collection<int, Member> */
    private function members(): Collection
    {
        $members = $this->trip->members()->with('user')->get();
        $owner = $this->trip->statusBlocks()->find($this->editingId)?->owner;

        if ($owner?->trashed()) {
            $members->push($owner);
        }

        return $members->sortBy('user.name');
    }

    /**
     * Hidden items keep their slots; only the items on screen trade places. Every block is
     * renumbered so duplicate positions can't turn a move into a no-op.
     *
     * @param  Closure(int): int  $target  where the item should go, given where it is on screen
     */
    private function move(int $id, Closure $target): void
    {
        $this->authorize('update', $this->block($id));

        DB::transaction(function () use ($id, $target): void {
            $blocks = $this->ordered()->lockForUpdate()->get(['id', 'status']);
            $visible = $this->visible($blocks)->modelKeys();
            $at = array_search($id, $visible, true);

            if (! is_int($at)) {
                return;
            }

            $moved = $visible;
            array_splice($moved, $at, 1);
            array_splice($moved, max(0, $target($at)), 0, [$id]);

            foreach ($blocks->modelKeys() as $position => $blockId) {
                $slot = array_search($blockId, $visible, true);
                $this->trip->statusBlocks()->whereKey(is_int($slot) ? $moved[$slot] : $blockId)->update(['position' => $position]);
            }
        });
    }
}

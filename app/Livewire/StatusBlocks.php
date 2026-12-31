<?php

namespace App\Livewire;

use App\Enums\BlockStatus;
use App\Models\StatusBlock;
use App\Models\Trip;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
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

    public function mount(): void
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
    }

    public function save(): void
    {
        $block = $this->editingId === null ? null : $this->block($this->editingId);
        $block ? $this->authorize('update', $block) : $this->authorize('create', [StatusBlock::class, $this->trip]);

        $data = $this->validate([
            'title' => ['required', 'string', 'max:60'],
            'status' => ['required', Rule::enum(BlockStatus::class)],
            'note' => ['nullable', 'string', 'max:120', 'not_regex:/[\r\n]/'],
        ]);

        if ($block) {
            $block->update($data);
        } else {
            $last = $this->trip->statusBlocks()->max('position');
            $this->trip->statusBlocks()->create([...$data, 'position' => is_int($last) ? $last + 1 : 0]);
        }

        $this->cancel();
    }

    public function cancel(): void
    {
        $this->reset('showForm', 'editingId', 'title', 'status', 'note');
        $this->resetValidation();
    }

    public function moveUp(int $id): void
    {
        $this->move($id, -1);
    }

    public function moveDown(int $id): void
    {
        $this->move($id, 1);
    }

    public function delete(int $id): void
    {
        $block = $this->block($id);
        $this->authorize('delete', $block);
        $block->delete();

        if ($this->editingId === $id) {
            $this->cancel();
        }
    }

    public function render(): View
    {
        $all = $this->ordered()->get();

        return view('livewire.status-blocks', [
            'blocks' => $this->visible($all),
            'doneCount' => $all->where('status', BlockStatus::Done)->count(),
            'canEdit' => Gate::allows('create', [StatusBlock::class, $this->trip]),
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

    /** Renumber every block so duplicate positions can't turn a swap into a no-op. */
    private function move(int $id, int $by): void
    {
        $this->authorize('update', $this->block($id));

        DB::transaction(function () use ($id, $by): void {
            $blocks = $this->ordered()->lockForUpdate()->get(['id', 'status']);
            $ids = $blocks->modelKeys();
            // Swap with the nearest item on screen, so a move always shows.
            $visible = $this->visible($blocks)->modelKeys();
            $at = array_search($id, $visible, true);

            if (! is_int($at) || ! isset($visible[$at + $by])) {
                return;
            }

            $from = array_search($id, $ids, true);
            $to = array_search($visible[$at + $by], $ids, true);

            [$ids[$from], $ids[$to]] = [$ids[$to], $ids[$from]];

            foreach ($ids as $position => $blockId) {
                $this->trip->statusBlocks()->whereKey($blockId)->update(['position' => $position]);
            }
        });
    }
}

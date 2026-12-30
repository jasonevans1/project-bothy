<?php

namespace App\Livewire;

use App\Enums\BlockStatus;
use App\Models\StatusBlock;
use App\Models\Trip;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

class StatusBlocks extends Component
{
    #[Locked]
    public Trip $trip;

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
        return view('livewire.status-blocks', [
            'blocks' => $this->ordered()->get(),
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

    /** Renumber every block so duplicate positions can't turn a swap into a no-op. */
    private function move(int $id, int $by): void
    {
        $this->authorize('update', $this->block($id));

        DB::transaction(function () use ($id, $by): void {
            $ids = $this->ordered()->lockForUpdate()->pluck('id')->all();
            $from = array_search($id, $ids, true);

            if (! is_int($from) || ! isset($ids[$from + $by])) {
                return;
            }

            $to = $from + $by;

            [$ids[$from], $ids[$to]] = [$ids[$to], $ids[$from]];

            foreach ($ids as $position => $blockId) {
                $this->trip->statusBlocks()->whereKey($blockId)->update(['position' => $position]);
            }
        });
    }
}

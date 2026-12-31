<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\TodoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property CarbonImmutable|null $due_on
 * @property CarbonImmutable|null $done_at
 */
#[Fillable(['title', 'notes', 'assignee_id', 'due_on', 'idea_id', 'status_block_id'])]
class Todo extends Model
{
    /** @use HasFactory<TodoFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'due_on' => 'date',
            'done_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Trip, $this> */
    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }

    /** @return BelongsTo<Member, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'created_by')->withTrashed();
    }

    /** @return BelongsTo<Member, $this> */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'assignee_id')->withTrashed();
    }

    /** @return BelongsTo<Member, $this> */
    public function completer(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'done_by')->withTrashed();
    }

    /** @return BelongsTo<Idea, $this> */
    public function idea(): BelongsTo
    {
        return $this->belongsTo(Idea::class);
    }
}

<?php

namespace App\Models;

use App\Enums\BlockStatus;
use Database\Factories\StatusBlockFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property BlockStatus $status
 */
#[Fillable(['title', 'status', 'note', 'position'])]
class StatusBlock extends Model
{
    /** @use HasFactory<StatusBlockFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => BlockStatus::class,
        ];
    }

    /** @return BelongsTo<Trip, $this> */
    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }
}

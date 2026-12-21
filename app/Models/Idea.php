<?php

namespace App\Models;

use App\Enums\IdeaCategory;
use App\Enums\IdeaDuration;
use App\Enums\IdeaStatus;
use Carbon\CarbonImmutable;
use Database\Factories\IdeaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property IdeaCategory $category
 * @property IdeaDuration|null $duration
 * @property IdeaStatus $status
 * @property CarbonImmutable|null $decided_at
 */
#[Fillable(['category', 'title', 'url', 'description', 'image_path', 'region', 'est_cost_pp_minor', 'currency', 'duration', 'booking_required', 'book_ahead_note'])]
class Idea extends Model
{
    /** @use HasFactory<IdeaFactory> */
    use HasFactory, SoftDeletes;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'category' => IdeaCategory::class,
            'duration' => IdeaDuration::class,
            'booking_required' => 'boolean',
            'status' => IdeaStatus::class,
            'decided_at' => 'datetime',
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
    public function decider(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'decided_by')->withTrashed();
    }

    /** @return HasMany<IdeaVote, $this> */
    public function votes(): HasMany
    {
        return $this->hasMany(IdeaVote::class);
    }

    /** @return HasMany<Comment, $this> */
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    /** @return HasMany<Todo, $this> */
    public function todos(): HasMany
    {
        return $this->hasMany(Todo::class);
    }
}

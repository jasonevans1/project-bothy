<?php

namespace App\Models;

use App\Enums\ActivityType;
use App\Enums\IdeaStatus;
use Database\Factories\ActivityFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * @property ActivityType $type
 * @property array<string, mixed>|null $meta
 */
#[Fillable(['member_id', 'type', 'meta'])]
class Activity extends Model
{
    /** @use HasFactory<ActivityFactory> */
    use HasFactory;

    const UPDATED_AT = null;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'type' => ActivityType::class,
            'meta' => 'array',
        ];
    }

    /** @return BelongsTo<Trip, $this> */
    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }

    /** @return BelongsTo<Member, $this> */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class)->withTrashed();
    }

    /** @return MorphTo<Model, $this> */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    /** Built only from type, actor and saved meta, so it survives deleted ideas and removed members. */
    public function summary(): string
    {
        $name = $this->member?->user->name ?? 'Someone';
        $title = $this->meta['title'] ?? '';
        $to = IdeaStatus::tryFrom($this->meta['to'] ?? '')?->value;

        return match ($this->type) {
            ActivityType::IdeaAdded => "{$name} added {$title}",
            ActivityType::IdeaStatusChanged => "{$name} moved {$title} to {$to}",
            ActivityType::MemberJoined => "{$name} joined the trip",
            ActivityType::TodoCompleted => "{$name} completed {$title}",
            ActivityType::DeadlineAdded => "{$name} added the deadline {$title}",
        };
    }
}

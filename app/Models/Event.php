<?php

namespace App\Models;

use App\Enums\EventType;
use Carbon\CarbonImmutable;
use Database\Factories\EventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property EventType $type
 * @property CarbonImmutable $date
 * @property CarbonImmutable|null $starts_at
 */
#[Fillable(['type', 'title', 'date', 'starts_at', 'notes', 'idea_id'])]
class Event extends Model
{
    /** @use HasFactory<EventFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'type' => EventType::class,
            'date' => 'date',
            'starts_at' => 'datetime',
        ];
    }

    public function timeLabel(): ?string
    {
        return $this->starts_at
            ?->setTimezone($this->trip->eventTimezone($this->date, $this->type))
            ?->format('g:i A T');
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
    public function owner(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'owner_member_id')->withTrashed();
    }

    /** @return BelongsTo<Idea, $this> */
    public function idea(): BelongsTo
    {
        return $this->belongsTo(Idea::class);
    }
}

<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\TripFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property CarbonImmutable|null $starts_on
 * @property CarbonImmutable|null $ends_on
 */
#[Fillable(['name', 'starts_on', 'ends_on', 'dates_tbd_label', 'timezone', 'planning_timezone'])]
class Trip extends Model
{
    /** @use HasFactory<TripFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
        ];
    }

    public function isUnderway(): bool
    {
        if ($this->starts_on === null) {
            return false;
        }

        // Compare calendar dates: starts_on is midnight UTC, "now" is not.
        $today = CarbonImmutable::now($this->timezone)->toDateString();

        return $today >= $this->starts_on->toDateString()
            && $today <= ($this->ends_on ?? $this->starts_on)->toDateString();
    }

    public function currentTimezone(): string
    {
        return $this->isUnderway() ? $this->timezone : $this->planning_timezone;
    }

    public function today(): CarbonImmutable
    {
        return CarbonImmutable::now($this->currentTimezone())->startOfDay();
    }

    public function daysToGo(): ?int
    {
        $today = CarbonImmutable::parse($this->today()->toDateString());

        return $this->starts_on === null || $today >= $this->starts_on
            ? null
            : (int) $today->diffInDays($this->starts_on);
    }

    public function dateLabel(): string
    {
        if ($this->starts_on === null) {
            return $this->dates_tbd_label ?? 'Dates TBD';
        }

        if ($this->ends_on === null || $this->ends_on->equalTo($this->starts_on)) {
            return $this->starts_on->format('j M Y');
        }

        $startFormat = $this->starts_on->year === $this->ends_on->year ? 'j M' : 'j M Y';

        return $this->starts_on->format($startFormat).' – '.$this->ends_on->format('j M Y');
    }

    /** @return HasMany<Member, $this> */
    public function members(): HasMany
    {
        return $this->hasMany(Member::class);
    }

    /** @return HasMany<Invite, $this> */
    public function invites(): HasMany
    {
        return $this->hasMany(Invite::class);
    }

    /** @return HasMany<StatusBlock, $this> */
    public function statusBlocks(): HasMany
    {
        return $this->hasMany(StatusBlock::class);
    }

    /** @return HasMany<Activity, $this> */
    public function activities(): HasMany
    {
        return $this->hasMany(Activity::class);
    }

    /** @return HasMany<Idea, $this> */
    public function ideas(): HasMany
    {
        return $this->hasMany(Idea::class);
    }

    /** @return HasMany<Event, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }

    /** @return HasMany<Todo, $this> */
    public function todos(): HasMany
    {
        return $this->hasMany(Todo::class);
    }
}

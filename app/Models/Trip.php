<?php

namespace App\Models;

use App\Enums\EventType;
use Carbon\CarbonImmutable;
use Database\Factories\TripFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * @property CarbonImmutable|null $starts_on
 * @property CarbonImmutable|null $ends_on
 */
#[Fillable(['name', 'description', 'starts_on', 'ends_on', 'dates_tbd_label', 'timezone', 'planning_timezone'])]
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

    // Set once, so renaming a trip never breaks links people have saved.
    protected static function booted(): void
    {
        static::creating(function (Trip $trip): void {
            $trip->slug ??= self::uniqueSlug($trip->name);
        });
    }

    public static function uniqueSlug(string $name): string
    {
        $base = Str::slug(Str::limit($name, 60, '')) ?: 'trip';
        $slug = $base;

        for ($n = 2; self::where('slug', $slug)->exists(); $n++) {
            $slug = "$base-$n";
        }

        return $slug;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function isUnderway(): bool
    {
        return $this->isDuringTrip(CarbonImmutable::now($this->timezone)->toDateString());
    }

    // Compare calendar dates: starts_on is midnight UTC, "now" is not.
    private function isDuringTrip(string $date): bool
    {
        return $this->starts_on !== null
            && $date >= $this->starts_on->toDateString()
            && $date <= ($this->ends_on ?? $this->starts_on)->toDateString();
    }

    public function currentTimezone(): string
    {
        return $this->isUnderway() ? $this->timezone : $this->planning_timezone;
    }

    public function today(): CarbonImmutable
    {
        return CarbonImmutable::now($this->currentTimezone())->startOfDay();
    }

    public function eventTimezone(CarbonImmutable|string $date, EventType $type): string
    {
        $date = $date instanceof CarbonImmutable ? $date->toDateString() : $date;

        return $type === EventType::Trip || $this->isDuringTrip($date) ? $this->timezone : $this->planning_timezone;
    }

    public function startsAtFor(string $date, string $time, EventType $type): CarbonImmutable
    {
        // Eloquent saves the wall-clock time as is, so convert to UTC here.
        return CarbonImmutable::parse("$date $time", $this->eventTimezone($date, $type))->utc();
    }

    public function localDateFor(CarbonImmutable $startsAt, EventType $type): string
    {
        $tripDay = $startsAt->setTimezone($this->timezone)->toDateString();

        return $this->eventTimezone($tripDay, $type) === $this->timezone
            ? $tripDay
            : $startsAt->setTimezone($this->planning_timezone)->toDateString();
    }

    public function relativeDay(CarbonImmutable|string $date): string
    {
        $date = $date instanceof CarbonImmutable ? $date->toDateString() : $date;
        $days = (int) CarbonImmutable::parse($this->today()->toDateString())->diffInDays($date);

        if ($days === 0) {
            return 'today';
        }

        $count = abs($days).' '.Str::plural('day', abs($days));

        return $days > 0 ? "in $count" : "$count ago";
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

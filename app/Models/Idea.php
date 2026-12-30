<?php

namespace App\Models;

use App\Enums\IdeaCategory;
use App\Enums\IdeaDuration;
use App\Enums\IdeaStatus;
use Carbon\CarbonImmutable;
use Database\Factories\IdeaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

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

    public function photoUrl(): ?string
    {
        return $this->image_path === null ? null : Storage::disk(config()->string('filesystems.photos'))->url($this->image_path);
    }

    /** The link's site, such as "standrews.com". */
    public function linkLabel(): ?string
    {
        $host = parse_url((string) $this->url, PHP_URL_HOST);

        return is_string($host) ? Str::chopStart($host, 'www.') : $this->url;
    }

    public function costLabel(): ?string
    {
        $cost = $this->cost();

        return $cost === null ? null : $cost.' pp';
    }

    /** For places that already say "per person". */
    public function cost(): ?string
    {
        if ($this->est_cost_pp_minor === null) {
            return null;
        }

        $symbol = ['GBP' => '£', 'EUR' => '€', 'USD' => '$'][$this->currency ?? ''] ?? '';
        $decimals = $this->est_cost_pp_minor % 100 === 0 ? 0 : 2;

        return $symbol.number_format($this->est_cost_pp_minor / 100, $decimals);
    }

    /**
     * SUM() is null with no votes and a decimal string on MySQL.
     *
     * @return Attribute<int, never>
     */
    protected function groupScore(): Attribute
    {
        return Attribute::get(fn (mixed $value): int => is_numeric($value) ? (int) $value : 0);
    }

    /** @param Builder<Idea> $query */
    #[Scope]
    protected function notVotedBy(Builder $query, Member $member): void
    {
        $query->whereDoesntHave('votes', fn ($votes) => $votes->where('member_id', $member->id));
    }

    /** @param Builder<Idea> $query */
    #[Scope]
    protected function withGroupScore(Builder $query): void
    {
        $query->withSum(['votes as group_score' => fn ($votes) => $votes->fromCurrentMembers()], 'score');
    }
}

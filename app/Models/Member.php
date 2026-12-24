<?php

namespace App\Models;

use App\Enums\MemberColor;
use App\Enums\MemberRole;
use Database\Factories\MemberFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property MemberRole $role
 * @property MemberColor $color
 */
#[Fillable(['color', 'reminders_enabled'])]
class Member extends Model
{
    /** @use HasFactory<MemberFactory> */
    use HasFactory, SoftDeletes;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'role' => MemberRole::class,
            'color' => MemberColor::class,
            'reminders_enabled' => 'boolean',
        ];
    }

    /** @return BelongsTo<Trip, $this> */
    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<IdeaVote, $this> */
    public function votes(): HasMany
    {
        return $this->hasMany(IdeaVote::class);
    }

    /** First letters of the first two words of the user's name. */
    public function initials(): string
    {
        $words = preg_split('/\s+/u', $this->user->name, 3, PREG_SPLIT_NO_EMPTY) ?: [];
        $letters = array_map(fn (string $word): string => mb_substr($word, 0, 1), array_slice($words, 0, 2));

        return $letters === [] ? '?' : mb_strtoupper(implode('', $letters));
    }

    public function isOrganizer(): bool
    {
        return $this->role === MemberRole::Organizer;
    }
}

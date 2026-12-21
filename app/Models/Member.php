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

    public function isOrganizer(): bool
    {
        return $this->role === MemberRole::Organizer;
    }
}

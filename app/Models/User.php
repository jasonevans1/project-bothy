<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email'])]
#[Hidden(['remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /** Users have no password, but the session guard hashes this into the "remember me" cookie. */
    public function getAuthPassword(): string
    {
        return '';
    }

    /** @return HasMany<Member, $this> */
    public function memberships(): HasMany
    {
        return $this->hasMany(Member::class);
    }

    /**
     * Trips the user is an active member of.
     *
     * @return BelongsToMany<Trip, $this>
     */
    public function trips(): BelongsToMany
    {
        return $this->belongsToMany(Trip::class, 'members')->wherePivotNull('deleted_at');
    }

    /**
     * The user's active membership of a trip. Every policy goes through here.
     *
     * Not cached, so a removed member loses access on the next check.
     */
    public function memberIn(int $tripId): ?Member
    {
        return $this->memberships()->where('trip_id', $tripId)->first();
    }

    public function organizes(int $tripId): bool
    {
        return $this->memberIn($tripId)?->isOrganizer() ?? false;
    }
}

<?php

namespace App\Enums;

enum SuggestedMode: string
{
    case Together = 'together';
    case Split = 'split';
    case Undecided = 'undecided';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    /** Flux badge color; null is the default gray. */
    public function color(): ?string
    {
        return match ($this) {
            self::Together => 'green',
            self::Split => 'amber',
            self::Undecided => null,
        };
    }
}

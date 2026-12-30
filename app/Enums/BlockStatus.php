<?php

namespace App\Enums;

enum BlockStatus: string
{
    case NotStarted = 'not_started';
    case InProgress = 'in_progress';
    case UnderReview = 'under_review';
    case Done = 'done';

    public function label(): string
    {
        return ucfirst(str_replace('_', ' ', $this->value));
    }

    /** Flux badge color; null is the default gray. */
    public function color(): ?string
    {
        return match ($this) {
            self::NotStarted => null,
            self::InProgress => 'lime',
            self::UnderReview => 'amber',
            self::Done => 'sky',
        };
    }
}

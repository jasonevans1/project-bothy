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
}

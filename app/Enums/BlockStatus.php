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
        return str_replace('_', ' ', $this->value);
    }
}

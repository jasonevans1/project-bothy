<?php

namespace App\Enums;

enum IdeaStatus: string
{
    case Proposed = 'proposed';
    case Shortlisted = 'shortlisted';
    case Planned = 'planned';
    case Booked = 'booked';
    case Passed = 'passed';

    public function label(): string
    {
        return ucfirst(str_replace('_', ' ', $this->value));
    }
}

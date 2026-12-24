<?php

namespace App\Enums;

enum VoteScore: int
{
    case Skip = 0;
    case HappyToGoAlong = 1;
    case Keen = 2;
    case MustDo = 3;

    public function label(): string
    {
        return match ($this) {
            self::Skip => 'Skip it',
            self::HappyToGoAlong => 'Happy to go along',
            self::Keen => 'Keen',
            self::MustDo => 'Must do',
        };
    }

    public function emoji(): string
    {
        return match ($this) {
            self::Skip => '👎',
            self::HappyToGoAlong => '🤷',
            self::Keen => '👍',
            self::MustDo => '⭐',
        };
    }

    public function cellClass(): string
    {
        return match ($this) {
            self::Skip => 'bg-red-200 text-red-950',
            self::HappyToGoAlong => 'bg-amber-200 text-amber-950',
            self::Keen => 'bg-lime-200 text-lime-950',
            self::MustDo => 'bg-green-300 text-green-950',
        };
    }
}

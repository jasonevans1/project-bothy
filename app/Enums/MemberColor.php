<?php

namespace App\Enums;

enum MemberColor: string
{
    case Red = 'red';
    case Orange = 'orange';
    case Amber = 'amber';
    case Green = 'green';
    case Teal = 'teal';
    case Blue = 'blue';
    case Violet = 'violet';
    case Pink = 'pink';

    /** Literal classes, so Tailwind can see them. */
    public function dotClass(): string
    {
        return match ($this) {
            self::Red => 'bg-red-500',
            self::Orange => 'bg-orange-500',
            self::Amber => 'bg-amber-500',
            self::Green => 'bg-green-500',
            self::Teal => 'bg-teal-500',
            self::Blue => 'bg-blue-500',
            self::Violet => 'bg-violet-500',
            self::Pink => 'bg-pink-500',
        };
    }
}

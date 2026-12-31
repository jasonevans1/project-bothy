<?php

namespace App\Enums;

enum EventType: string
{
    case Trip = 'trip';
    case Deadline = 'deadline';
    case Window = 'window';
    case Meeting = 'meeting';
    case Personal = 'personal';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function hint(): string
    {
        return match ($this) {
            self::Trip => 'A milestone of the trip itself, in local trip time.',
            self::Deadline => 'Something that must be done by this date.',
            self::Window => 'The date something opens, such as bookings.',
            self::Meeting => 'A call or get-together.',
            self::Personal => 'Your own plans. Everyone on the trip can see them.',
        };
    }
}

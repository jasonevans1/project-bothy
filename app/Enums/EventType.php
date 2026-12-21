<?php

namespace App\Enums;

enum EventType: string
{
    case Trip = 'trip';
    case Deadline = 'deadline';
    case Window = 'window';
    case Meeting = 'meeting';
    case Personal = 'personal';
}

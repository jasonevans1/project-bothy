<?php

namespace App\Enums;

enum IdeaDuration: string
{
    case OneToTwoHours = '1-2 hours';
    case HalfDay = 'half day';
    case FullDay = 'full day';
    case Evening = 'evening';
}

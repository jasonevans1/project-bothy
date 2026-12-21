<?php

namespace App\Enums;

enum IdeaCategory: string
{
    case Sight = 'sight';
    case Activity = 'activity';
    case Restaurant = 'restaurant';
    case Tour = 'tour';
    case Golf = 'golf';
    case DayTrip = 'day_trip';
    case Distillery = 'distillery';
    case Shopping = 'shopping';
    case Other = 'other';
}

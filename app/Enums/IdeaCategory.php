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

    public function label(): string
    {
        return ucfirst(str_replace('_', ' ', $this->value));
    }

    public function icon(): string
    {
        return match ($this) {
            self::Sight => 'camera',
            self::Activity => 'bolt',
            self::Restaurant => 'cake',
            self::Tour => 'map',
            self::Golf => 'flag',
            self::DayTrip => 'truck',
            self::Distillery => 'beaker',
            self::Shopping => 'shopping-bag',
            self::Other => 'sparkles',
        };
    }
}

<?php

namespace App\Enums;

enum PropertyType: string
{
    case Room = 'room';
    case Bedsitter = 'bedsitter';
    case Studio = 'studio';
    case Apartment = 'apartment';
    case House = 'house';
    case SharedHouse = 'shared_house';

    public function label(): string
    {
        return match ($this) {
            self::SharedHouse => 'Shared house',
            default => ucfirst($this->value),
        };
    }
}

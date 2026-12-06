<?php

namespace App\Enums;

enum EngineType: string
{
    case Petrol = 'petrol';
    case Diesel = 'diesel';
    case Electric = 'electric';
    case Hybrid = 'hybrid';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}

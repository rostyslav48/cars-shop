<?php

namespace App\Enums;

/** NCIC vehicle colour codes (VCO), the US standard used on registrations. */
enum CarColor: string
{
    case Amethyst = 'AME';
    case Beige = 'BGE';
    case Black = 'BLK';
    case Blue = 'BLU';
    case DarkBlue = 'DBL';
    case LightBlue = 'LBL';
    case Bronze = 'BRO';
    case Brown = 'BRN';
    case Burgundy = 'BUR';
    case Copper = 'COP';
    case Cream = 'CRM';
    case Gold = 'GLD';
    case Gray = 'GRY';
    case Green = 'GRN';
    case DarkGreen = 'DGR';
    case LightGreen = 'LGR';
    case Maroon = 'MAR';
    case Orange = 'ONG';
    case Pink = 'PNK';
    case Purple = 'PLE';
    case Red = 'RED';
    case Silver = 'SIL';
    case Tan = 'TAN';
    case Teal = 'TEA';
    case Turquoise = 'TRQ';
    case White = 'WHI';
    case Yellow = 'YEL';
    case Multicolor = 'MUL';

    public function label(): string
    {
        return match ($this) {
            self::DarkBlue => 'Dark blue',
            self::LightBlue => 'Light blue',
            self::DarkGreen => 'Dark green',
            self::LightGreen => 'Light green',
            default => $this->name,
        };
    }
}

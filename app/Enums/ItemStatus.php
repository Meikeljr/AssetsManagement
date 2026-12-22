<?php

namespace App\Enums;

enum ItemStatus: string
{
    case Available = 'Available';
    case Used = 'Used';
    case Repair = 'Perbaikan';
    case Destroyed = 'Dimusnahkan';

    public function label(): string
    {
        return $this->value;
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Available => 'bg-blue-100 text-blue-700 border-blue-200',
            self::Used => 'bg-amber-100 text-amber-700 border-amber-200',
            self::Repair => 'bg-purple-100 text-purple-700 border-purple-200',
            self::Destroyed => 'bg-red-100 text-red-700 border-red-200',
        };
    }
}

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
}

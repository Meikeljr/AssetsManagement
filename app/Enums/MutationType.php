<?php

namespace App\Enums;

enum MutationType: string
{
    case Handover = 'handover';
    case Transfer = 'transfer';
    case Return = 'return';

    public function label(): string
    {
        return match ($this) {
            self::Handover => 'Serah Terima',
            self::Transfer => 'Pindah Pengguna',
            self::Return => 'Pengembalian',
        };
    }
}

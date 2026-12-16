<?php

declare(strict_types=1);

namespace App\Enums;

enum TicketStatus: string
{
    case Waiting = 'waiting';
    case Called = 'called';
    case Serving = 'serving';
    case Done = 'done';
    case NoShow = 'no_show';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Waiting => 'Menunggu',
            self::Called => 'Dipanggil',
            self::Serving => 'Sedang dilayani',
            self::Done => 'Selesai',
            self::NoShow => 'Tidak hadir',
            self::Cancelled => 'Dibatalkan',
        };
    }
}

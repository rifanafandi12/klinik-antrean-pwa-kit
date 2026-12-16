<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

class InvalidTicketTransitionException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Perubahan status antrean tidak diizinkan. Muat ulang daftar antrean.');
    }
}

<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

class ActiveVisitAlreadyExistsException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Pasien sudah memiliki kunjungan aktif pada poli dan tanggal tersebut.');
    }
}

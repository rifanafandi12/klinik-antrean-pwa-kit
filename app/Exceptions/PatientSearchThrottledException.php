<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

class PatientSearchThrottledException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Pencarian terlalu sering. Silakan tunggu sebentar.');
    }
}

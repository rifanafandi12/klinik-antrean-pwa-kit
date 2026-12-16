<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

class DuplicatePatientIdentifierException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('NIK tersebut sudah terdaftar.');
    }
}

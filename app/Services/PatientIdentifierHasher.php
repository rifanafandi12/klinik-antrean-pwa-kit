<?php

declare(strict_types=1);

namespace App\Services;

use InvalidArgumentException;
use LogicException;

class PatientIdentifierHasher
{
    public function normalizeNik(?string $nik): ?string
    {
        if ($nik === null || trim($nik) === '') {
            return null;
        }

        $normalized = trim($nik);

        if (! ctype_digit($normalized) || strlen($normalized) !== 16) {
            throw new InvalidArgumentException('Format NIK tidak valid.');
        }

        return $normalized;
    }

    public function normalizePhone(?string $phone): ?string
    {
        if ($phone === null || trim($phone) === '') {
            return null;
        }

        $digits = preg_replace('/\D+/', '', trim($phone));
        if (! is_string($digits) || $digits === '') {
            throw new InvalidArgumentException('Format nomor telepon tidak valid.');
        }

        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
            if (! str_starts_with($digits, '62')) {
                throw new InvalidArgumentException('Format nomor telepon Indonesia tidak valid.');
            }
        } elseif (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62'.$digits;
        } elseif (! str_starts_with($digits, '62')) {
            throw new InvalidArgumentException('Format nomor telepon tidak valid.');
        }

        if (strlen($digits) < 10 || strlen($digits) > 15) {
            throw new InvalidArgumentException('Format nomor telepon tidak valid.');
        }

        return '+'.$digits;
    }

    public function phoneHash(?string $phone): ?string
    {
        $normalized = $this->normalizePhone($phone);

        return $normalized === null ? null : hash_hmac('sha256', $normalized, $this->key());
    }

    public function nikHash(?string $nik): ?string
    {
        $normalized = $this->normalizeNik($nik);

        return $normalized === null ? null : hash_hmac('sha256', $normalized, $this->key());
    }

    private function key(): string
    {
        $key = config('patients.hash_key');

        if (! is_string($key) || strlen($key) < 32 || hash_equals((string) config('app.key'), $key)) {
            throw new LogicException('Kunci pencarian pasien belum dikonfigurasi dengan benar.');
        }

        return $key;
    }
}

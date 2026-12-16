<?php

declare(strict_types=1);

use App\Services\PatientIdentifierHasher;
use InvalidArgumentException;
use LogicException;

it('[NFR-01] normalizes Indonesian phone formats to a stable HMAC input', function (): void {
    config(['patients.hash_key' => 'patient-test-hash-key-that-is-not-app-key']);
    config(['app.key' => 'base64:application-encryption-key']);
    $hasher = app(PatientIdentifierHasher::class);

    expect($hasher->normalizePhone('0812-3456-7890'))->toBe('+6281234567890')
        ->and($hasher->normalizePhone('+62 812 3456 7890'))->toBe('+6281234567890')
        ->and($hasher->normalizePhone('0062 812 3456 7890'))->toBe('+6281234567890')
        ->and($hasher->phoneHash('0812-3456-7890'))->toBe($hasher->phoneHash('+6281234567890'));
});

it('[FR-03/NFR-01] accepts only a sixteen digit NIK and rejects invalid phone values', function (): void {
    config(['patients.hash_key' => 'patient-test-hash-key-that-is-not-app-key']);
    config(['app.key' => 'base64:application-encryption-key']);
    $hasher = app(PatientIdentifierHasher::class);

    expect($hasher->normalizeNik('1234567890123456'))->toBe('1234567890123456')
        ->and(fn () => $hasher->normalizeNik('123456789012345'))
        ->toThrow(InvalidArgumentException::class)
        ->and(fn () => $hasher->normalizeNik('1234-67890123456'))
        ->toThrow(InvalidArgumentException::class)
        ->and(fn () => $hasher->normalizePhone('+1 415 555 0123'))
        ->toThrow(InvalidArgumentException::class);
});

it('[NFR-01] requires a dedicated HMAC key that differs from the Laravel encryption key', function (): void {
    config(['app.key' => 'dedicated-test-key-123456789012345']);
    config(['patients.hash_key' => 'dedicated-test-key-123456789012345']);

    expect(fn () => app(PatientIdentifierHasher::class)->nikHash('1234567890123456'))
        ->toThrow(LogicException::class);
});

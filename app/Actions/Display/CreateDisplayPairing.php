<?php

declare(strict_types=1);

namespace App\Actions\Display;

use App\Models\DisplayPairing;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateDisplayPairing
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    /** @return array{url: string, expires_at: string} */
    public function __invoke(User $actor): array
    {
        $token = Str::random(64);
        $expiresAt = now()->addMinutes(10);

        DB::transaction(function () use ($actor, $token, $expiresAt): void {
            $pairing = DisplayPairing::query()->create([
                'pairing_token_hash' => hash('sha256', $token),
                'pairing_expires_at' => $expiresAt,
            ]);

            $this->auditLogger->record('display.pairing_created', $actor, $pairing);
        });

        $path = route('public.display.pair', ['token' => $token], false);

        return [
            'url' => rtrim((string) config('app.url'), '/').$path,
            'expires_at' => $expiresAt->format('H:i'),
        ];
    }
}

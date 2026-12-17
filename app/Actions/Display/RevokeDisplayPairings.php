<?php

declare(strict_types=1);

namespace App\Actions\Display;

use App\Models\DisplayPairing;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;

class RevokeDisplayPairings
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function __invoke(User $actor): int
    {
        return DB::transaction(function () use ($actor): int {
            $revoked = DisplayPairing::query()
                ->whereNull('revoked_at')
                ->update(['revoked_at' => now()]);

            if ($revoked > 0) {
                $this->auditLogger->record('display.pairings_revoked', $actor);
            }

            return $revoked;
        });
    }
}

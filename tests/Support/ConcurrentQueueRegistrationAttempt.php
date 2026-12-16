<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Actions\Visits\RegisterVisit;
use App\Models\User;
use Closure;

class ConcurrentQueueRegistrationAttempt
{
    /** @param array{patient_id: int, poli_id: int, user_id: int, visit_date: string} $identifiers */
    public static function closure(array $identifiers): Closure
    {
        return static function () use ($identifiers): int {
            $actor = User::query()->findOrFail($identifiers['user_id']);
            $visit = app(RegisterVisit::class)(
                $identifiers['patient_id'],
                $identifiers['poli_id'],
                null,
                $identifiers['visit_date'],
                true,
                $actor,
            );

            return (int) $visit->ticket()->value('number');
        };
    }
}

<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Actions\Visits\RegisterVisit;
use App\Exceptions\ActiveVisitAlreadyExistsException;
use App\Models\User;
use Closure;

class ConcurrentVisitAttempt
{
    /** @param array{patient_id: int, poli_id: int, user_id: int, visit_date: string} $identifiers */
    public static function closure(array $identifiers): Closure
    {
        return static function () use ($identifiers): string {
            $user = User::query()->findOrFail($identifiers['user_id']);

            try {
                app(RegisterVisit::class)(
                    $identifiers['patient_id'],
                    $identifiers['poli_id'],
                    null,
                    $identifiers['visit_date'],
                    true,
                    $user,
                );

                return 'created';
            } catch (ActiveVisitAlreadyExistsException) {
                return 'duplicate';
            }
        };
    }
}

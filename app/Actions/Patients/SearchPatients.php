<?php

declare(strict_types=1);

namespace App\Actions\Patients;

use App\Exceptions\PatientSearchThrottledException;
use App\Models\Patient;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\PatientIdentifierHasher;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;

class SearchPatients
{
    private const int MAX_RESULTS = 20;

    private const int MAX_ATTEMPTS = 30;

    public function __construct(
        private readonly PatientIdentifierHasher $hasher,
        private readonly AuditLogger $auditLogger,
    ) {}

    /** @return Collection<int, Patient> */
    public function __invoke(string $term, User $actor): Collection
    {
        Gate::forUser($actor)->authorize('viewAny', Patient::class);
        $term = trim($term);
        abort_if(mb_strlen($term) < 2 || mb_strlen($term) > 150, 422);

        $request = request();
        $keys = [
            'patient-search:ip:'.hash_hmac('sha256', (string) ($request->ip() ?? 'unknown'), (string) config('app.key')),
            'patient-search:user:'.hash_hmac('sha256', (string) $actor->getKey(), (string) config('app.key')),
        ];

        foreach ($keys as $limiterKey) {
            if (RateLimiter::tooManyAttempts($limiterKey, self::MAX_ATTEMPTS)) {
                throw new PatientSearchThrottledException;
            }
        }

        foreach ($keys as $limiterKey) {
            RateLimiter::hit($limiterKey, 60);
        }

        $results = Patient::query()
            ->select(['id', 'patient_number', 'full_name', 'birth_date', 'sex', 'phone', 'nik'])
            ->where(function (Builder $query) use ($term): void {
                if (ctype_digit($term) && strlen($term) === 16) {
                    $query->where('nik_hash', $this->hasher->nikHash($term));

                    return;
                }

                if (preg_match('/^[+0-9().\s-]+$/', $term) === 1) {
                    try {
                        $phoneHash = $this->hasher->phoneHash($term);
                    } catch (\InvalidArgumentException) {
                        $phoneHash = null;
                    }

                    if ($phoneHash !== null) {
                        $query->where('phone_hash', $phoneHash);

                        return;
                    }
                }

                $query->where('full_name', 'like', '%'.$term.'%')
                    ->orWhere('patient_number', 'like', $term.'%');
            })
            ->orderBy('full_name')
            ->limit(self::MAX_RESULTS)
            ->get();

        $this->auditLogger->record('patient.searched', $actor);

        return $results;
    }

    public function mask(?string $value): string
    {
        if ($value === null || $value === '') {
            return 'Tidak tersedia';
        }

        $digits = preg_replace('/\D+/', '', $value) ?? '';

        return '********'.substr($digits, -3);
    }
}

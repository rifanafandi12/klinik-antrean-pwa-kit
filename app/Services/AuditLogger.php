<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class AuditLogger
{
    /** @var list<string> */
    private const SAFE_FIELD_NAMES = [
        'name', 'email', 'role', 'is_active', 'code', 'daily_quota', 'poli_id',
        'doctor_id', 'day_of_week', 'start_time', 'end_time', 'value', 'full_name',
        'birth_date', 'sex', 'phone', 'nik', 'consent_at', 'visit_date', 'source',
        'queue_date', 'number', 'code', 'status', 'priority', 'call_count', 'counter_id',
        'registered_at', 'called_at', 'served_at', 'finished_at',
        'verified_at', 'report_period',
        'patient_id',
    ];

    /** @param list<string> $changedFields */
    public function record(
        string $action,
        ?User $actor = null,
        ?Model $subject = null,
        array $changedFields = [],
    ): AuditLog {
        $safeFields = array_values(array_intersect(array_unique($changedFields), self::SAFE_FIELD_NAMES));
        $request = request();

        return AuditLog::query()->create([
            'user_id' => $actor?->getKey(),
            'action' => $action,
            'auditable_type' => $subject?->getMorphClass(),
            'auditable_id' => $subject?->getKey(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent() === null ? null : mb_substr($request->userAgent(), 0, 255),
            'metadata' => $safeFields === [] ? null : ['fields' => $safeFields],
        ]);
    }
}

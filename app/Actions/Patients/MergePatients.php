<?php

declare(strict_types=1);

namespace App\Actions\Patients;

use App\Models\Patient;
use App\Models\User;
use App\Models\Visit;
use App\Services\AuditLogger;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class MergePatients
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function __invoke(int $sourceId, string $targetPatientNumber, User $actor): Patient
    {
        $source = Patient::query()->findOrFail($sourceId);
        Gate::forUser($actor)->authorize('merge', $source);
        $targetId = Patient::query()->where('patient_number', trim($targetPatientNumber))->value('id');

        if (! is_numeric($targetId) || (int) $targetId === $sourceId) {
            throw ValidationException::withMessages(['targetPatientNumber' => 'Nomor pasien tujuan tidak tersedia.']);
        }

        return DB::transaction(function () use ($actor, $sourceId, $targetId): Patient {
            $locked = Patient::query()->whereIn('id', [$sourceId, (int) $targetId])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $sourcePatient = $locked->get($sourceId);
            $targetPatient = $locked->get((int) $targetId);
            if (! $sourcePatient instanceof Patient || ! $targetPatient instanceof Patient) {
                throw ValidationException::withMessages(['targetPatientNumber' => 'Nomor pasien tujuan tidak tersedia.']);
            }

            if ($sourcePatient->phone_hash !== null && $targetPatient->phone_hash !== null
                && ! hash_equals($sourcePatient->phone_hash, $targetPatient->phone_hash)) {
                throw ValidationException::withMessages(['targetPatientNumber' => 'Perbarui data kontak agar sama sebelum menggabungkan pasien.']);
            }
            if ($sourcePatient->nik_hash !== null && $targetPatient->nik_hash !== null
                && ! hash_equals($sourcePatient->nik_hash, $targetPatient->nik_hash)) {
                throw ValidationException::withMessages(['targetPatientNumber' => 'Periksa kembali identitas sebelum menggabungkan pasien.']);
            }

            $visits = Visit::query()->where('patient_id', $sourceId)->orderBy('id')->lockForUpdate()->get();
            foreach ($visits as $visit) {
                $attributes = ['patient_id' => $targetPatient->getKey()];
                if ($visit->active_key !== null) {
                    $visitDate = $visit->visit_date;
                    $visitDateString = $visitDate instanceof CarbonInterface ? $visitDate->toDateString() : substr($visitDate, 0, 10);
                    $newKey = Visit::activeKeyFor((int) $targetPatient->getKey(), $visit->poli_id, $visitDateString);
                    if (Visit::query()->where('patient_id', $targetPatient->getKey())->where('active_key', $newKey)->exists()) {
                        throw ValidationException::withMessages(['targetPatientNumber' => 'Penggabungan ditolak karena ada kunjungan aktif yang sama.']);
                    }
                    $attributes['active_key'] = $newKey;
                }
                $visit->forceFill($attributes)->save();
            }

            $sourcePhone = $sourcePatient->phone;
            $sourcePhoneHash = $sourcePatient->phone_hash;
            $sourceNik = $sourcePatient->nik;
            $sourceNikHash = $sourcePatient->nik_hash;
            $sourceVerifiedAt = $sourcePatient->verified_at;
            $sourcePatient->forceFill(['phone' => null, 'phone_hash' => null, 'nik' => null, 'nik_hash' => null])->save();

            $changedFields = [];
            if ($targetPatient->phone === null && $sourcePhone !== null) {
                $targetPatient->forceFill(['phone' => $sourcePhone, 'phone_hash' => $sourcePhoneHash]);
                $changedFields[] = 'phone';
            }
            if ($targetPatient->nik === null && $sourceNik !== null) {
                $targetPatient->forceFill(['nik' => $sourceNik, 'nik_hash' => $sourceNikHash]);
                $changedFields[] = 'nik';
            }
            if ($targetPatient->consent_at === null && $sourcePatient->consent_at !== null) {
                $targetPatient->consent_at = $sourcePatient->consent_at;
                $changedFields[] = 'consent_at';
            }
            if ($targetPatient->verified_at === null && $sourceVerifiedAt !== null) {
                $targetPatient->verified_at = $sourceVerifiedAt;
                $changedFields[] = 'verified_at';
            }
            $targetPatient->save();
            if ($changedFields !== []) {
                $this->auditLogger->record('patient.updated', $actor, $targetPatient, $changedFields);
            }

            $sourcePatient->delete();
            $this->auditLogger->record('patient.merged', $actor, $sourcePatient, ['patient_id']);

            return $targetPatient->fresh() ?? $targetPatient;
        }, attempts: 3);
    }
}

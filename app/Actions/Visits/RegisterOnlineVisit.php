<?php

declare(strict_types=1);

namespace App\Actions\Visits;

use App\Actions\Queue\IssueTicket;
use App\Enums\VisitSource;
use App\Models\Patient;
use App\Models\Poli;
use App\Models\QueueTicket;
use App\Models\Setting;
use App\Models\Visit;
use App\Services\AuditLogger;
use App\Services\PatientIdentifierHasher;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RegisterOnlineVisit
{
    public function __construct(
        private readonly PatientIdentifierHasher $hasher,
        private readonly AuditLogger $auditLogger,
        private readonly IssueTicket $issueTicket,
    ) {}

    /** @param array{full_name:string,birth_date:string,sex?:string|null,phone:string,nik?:string|null} $data */
    public function __invoke(array $data, int $poliId, string $ipAddress): QueueTicket
    {
        $phone = $this->hasher->normalizePhone($data['phone']);
        $nik = $this->hasher->normalizeNik($data['nik'] ?? null);
        $phoneHash = $this->hasher->phoneHash($phone);
        $today = now('Asia/Jakarta')->toDateString();
        $this->enforceRateLimits($ipAddress, (string) $phoneHash);
        $this->enforceCutoff();

        try {
            return $this->createRegistration($data, $poliId, $today, $phone, $phoneHash, $nik, true);
        } catch (QueryException $exception) {
            if ($nik === null || ! str_contains(strtolower($exception->getMessage()), 'nik_hash')) {
                throw $exception;
            }

            // A simultaneous registration may have claimed the unique NIK hash after the first check.
            return $this->createRegistration($data, $poliId, $today, $phone, $phoneHash, $nik, false);
        }
    }

    /** @param array{full_name:string,birth_date:string,sex?:string|null,phone:string,nik?:string|null} $data */
    private function createRegistration(
        array $data,
        int $poliId,
        string $today,
        ?string $phone,
        ?string $phoneHash,
        ?string $nik,
        bool $storeNik,
    ): QueueTicket {
        return DB::transaction(function () use ($data, $poliId, $today, $phone, $phoneHash, $nik, $storeNik): QueueTicket {
            $poli = Poli::query()->whereKey($poliId)->where('is_active', true)->lockForUpdate()->first();
            if ($poli === null) {
                throw ValidationException::withMessages(['registration' => 'Pendaftaran belum dapat diproses. Pilih poli yang tersedia.']);
            }

            $fallbackQuota = (int) (Setting::query()->where('key', 'default_daily_quota')->where('is_active', true)->value('value') ?? 0);
            $quota = $poli->daily_quota ?? $fallbackQuota;
            $registeredCount = Visit::query()
                ->where('poli_id', $poli->getKey())
                ->whereDate('visit_date', $today)
                ->where('source', VisitSource::Online)
                ->whereHas('ticket', fn ($query) => $query->where('status', '!=', 'cancelled'))
                ->count();

            if ($quota < 1 || $registeredCount >= $quota) {
                throw ValidationException::withMessages(['registration' => 'Pendaftaran belum dapat diproses. Silakan hubungi klinik.']);
            }

            $patient = Patient::query()->create([
                'patient_number' => 'P-'.Str::upper(Str::random(18)),
                'full_name' => $data['full_name'],
                'birth_date' => $data['birth_date'],
                'sex' => ($data['sex'] ?? '') === '' ? null : $data['sex'],
                'phone' => $phone,
                'phone_hash' => $phoneHash,
                'nik' => $storeNik ? $nik : null,
                'nik_hash' => $storeNik ? $this->hasher->nikHash($nik) : null,
                'consent_at' => now('Asia/Jakarta'),
                'verified_at' => null,
            ]);
            $this->auditLogger->record('patient.created', null, $patient, [
                'full_name', 'birth_date', 'sex', 'phone', ...($storeNik && $nik !== null ? ['nik'] : []),
            ]);

            $visit = Visit::query()->create([
                'patient_id' => $patient->getKey(),
                'poli_id' => $poli->getKey(),
                'doctor_id' => null,
                'visit_date' => $today,
                'source' => VisitSource::Online,
                'created_by' => null,
                'active_key' => Visit::activeKeyFor((int) $patient->getKey(), (int) $poli->getKey(), $today),
            ]);
            $this->auditLogger->record('visit.created', null, $visit, ['poli_id', 'visit_date', 'source']);

            return ($this->issueTicket)($visit, null);
        }, attempts: 3);
    }

    private function enforceRateLimits(string $ipAddress, string $phoneHash): void
    {
        $key = (string) config('app.key');
        $ipKey = 'online-ip:'.hash_hmac('sha256', $ipAddress, $key);
        $phoneKey = 'online-phone:'.hash_hmac('sha256', $phoneHash, $key);

        if (RateLimiter::tooManyAttempts($ipKey, 5) || RateLimiter::tooManyAttempts($phoneKey, 3)) {
            throw ValidationException::withMessages(['registration' => 'Pendaftaran belum dapat diproses saat ini. Silakan coba kembali nanti.']);
        }

        RateLimiter::hit($ipKey, 3600);
        RateLimiter::hit($phoneKey, 86400);
    }

    private function enforceCutoff(): void
    {
        $cutoff = Setting::query()->where('key', 'online_registration_cutoff')->where('is_active', true)->value('value');
        $now = now('Asia/Jakarta');

        if (! is_string($cutoff) || preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $cutoff) !== 1 || $now->format('H:i') >= $cutoff) {
            throw ValidationException::withMessages(['registration' => 'Pendaftaran hari ini belum tersedia. Silakan hubungi klinik.']);
        }
    }
}

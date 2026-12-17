<?php

declare(strict_types=1);

namespace App\Actions\Benchmark;

use App\Enums\TicketStatus;
use App\Models\Counter;
use App\Models\Patient;
use App\Models\Poli;
use App\Models\Visit;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

class GenerateSyntheticBenchmarkData
{
    /**
     * @return array{patients_added:int,patients_total:int,tickets_added:int,tickets_total:int,days:int}
     */
    public function generate(int $patientCount, int $ticketsPerDay, int $days): array
    {
        if (! in_array(config('app.env'), ['local', 'testing'], true)) {
            throw new RuntimeException('Data benchmark hanya dapat dibuat pada lingkungan local atau testing.');
        }

        if ($patientCount < 1 || $patientCount > 50_000) {
            throw new InvalidArgumentException('Jumlah pasien harus antara 1 dan 50000.');
        }

        if ($ticketsPerDay < 1 || $ticketsPerDay > 5_000 || $ticketsPerDay > $patientCount) {
            throw new InvalidArgumentException('Jumlah tiket harian harus antara 1 dan 5000 serta tidak melebihi jumlah pasien.');
        }

        if ($days < 1 || $days > 92) {
            throw new InvalidArgumentException('Jumlah hari harus antara 1 dan 92.');
        }

        $poli = Poli::query()->where('code', 'UMUM')->where('is_active', true)->first();
        $counter = $poli === null ? null : Counter::query()
            ->where('is_active', true)
            ->where(fn ($query) => $query->where('poli_id', $poli->getKey())->orWhereNull('poli_id'))
            ->orderBy('id')
            ->first();

        if ($poli === null || $counter === null) {
            throw new RuntimeException('Siapkan master data contoh Poli UMUM dan satu loket aktif sebelum membuat data benchmark.');
        }

        $patientNumbers = [];
        $patientRows = [];
        $now = now('Asia/Jakarta');
        for ($number = 1; $number <= $patientCount; $number++) {
            $patientNumber = 'P-BENCH'.str_pad((string) $number, 13, '0', STR_PAD_LEFT);
            $patientNumbers[] = $patientNumber;
            $birthDate = CarbonImmutable::parse('1980-01-01', 'Asia/Jakarta')->addDays($number % 10_000)->toDateString();
            $patientRows[] = [
                'patient_number' => $patientNumber,
                'full_name' => sprintf('Pasien Tolok Ukur %05d', $number),
                'birth_date' => $birthDate,
                'sex' => null,
                'phone' => null,
                'phone_hash' => null,
                'nik' => null,
                'nik_hash' => null,
                'consent_at' => null,
                'verified_at' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        $patientsAdded = 0;
        foreach (array_chunk($patientRows, 500) as $chunk) {
            $patientsAdded += DB::table('patients')->insertOrIgnore($chunk);
        }

        $patients = [];
        foreach (array_chunk($patientNumbers, 1000) as $chunk) {
            $patients += Patient::query()
                ->whereIn('patient_number', $chunk)
                ->orderBy('patient_number')
                ->pluck('id', 'patient_number')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all();
        }

        if (count($patients) !== $patientCount) {
            throw new RuntimeException('Jumlah data pasien benchmark yang tersedia tidak sesuai.');
        }

        $patientIds = array_values($patients);
        $from = CarbonImmutable::now('Asia/Jakarta')->startOfDay()->subDays($days - 1);
        $ticketsAdded = 0;

        for ($dayIndex = 0; $dayIndex < $days; $dayIndex++) {
            $queueDay = $from->addDays($dayIndex);
            $queueDate = $queueDay->toDateString();
            $isToday = $queueDate === now('Asia/Jakarta')->toDateString();
            $dayPatientIds = array_slice($patientIds, 0, $ticketsPerDay);
            $existingVisits = DB::table('visits')
                ->where('poli_id', $poli->getKey())
                ->where('visit_date', $queueDate)
                ->whereIn('patient_id', $dayPatientIds)
                ->pluck('id', 'patient_id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all();
            $visitRows = [];

            foreach ($dayPatientIds as $sequence => $patientId) {
                if (isset($existingVisits[$patientId])) {
                    continue;
                }

                $status = $this->statusFor($sequence + 1, $isToday);
                $activeKey = $isToday && in_array($status, [TicketStatus::Waiting, TicketStatus::Called, TicketStatus::Serving], true)
                    ? Visit::activeKeyFor($patientId, (int) $poli->getKey(), $queueDate)
                    : null;

                $visitRows[] = [
                    'patient_id' => $patientId,
                    'poli_id' => $poli->getKey(),
                    'doctor_id' => null,
                    'visit_date' => $queueDate,
                    'source' => 'counter',
                    'created_by' => null,
                    'cancelled_at' => $status === TicketStatus::Cancelled ? $queueDay->setTime(8, 30)->toDateTimeString() : null,
                    'active_key' => $activeKey,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            foreach (array_chunk($visitRows, 500) as $chunk) {
                DB::table('visits')->insert($chunk);
            }

            $visits = DB::table('visits')
                ->where('poli_id', $poli->getKey())
                ->where('visit_date', $queueDate)
                ->whereIn('patient_id', $dayPatientIds)
                ->get(['id', 'patient_id'])
                ->keyBy('patient_id');
            $visitIds = $visits->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();
            $existingTickets = DB::table('queue_tickets')->whereIn('visit_id', $visitIds)->pluck('id', 'visit_id')->all();
            $nextNumber = (int) DB::table('queue_tickets')
                ->where('poli_id', $poli->getKey())
                ->where('queue_date', $queueDate)
                ->max('number');
            $counterLastNumber = (int) DB::table('queue_counters')
                ->where('poli_id', $poli->getKey())
                ->where('queue_date', $queueDate)
                ->value('last_number');
            $nextNumber = max($nextNumber, $counterLastNumber);
            $ticketRows = [];

            foreach ($dayPatientIds as $sequence => $patientId) {
                $visit = $visits->get($patientId);
                if ($visit === null || isset($existingTickets[$visit->id])) {
                    continue;
                }

                $sequenceNumber = $sequence + 1;
                $status = $this->statusFor($sequenceNumber, $isToday);
                $nextNumber++;
                $registeredAt = $queueDay->setTime(8, 0)->addMinutes($sequenceNumber % 480);
                $calledAt = in_array($status, [TicketStatus::Called, TicketStatus::Serving, TicketStatus::Done, TicketStatus::NoShow], true)
                    ? $registeredAt->addMinutes(10)
                    : null;
                $servedAt = in_array($status, [TicketStatus::Serving, TicketStatus::Done], true)
                    ? $calledAt->addMinutes(5)
                    : null;
                $finishedAt = $status === TicketStatus::Done ? $servedAt->addMinutes(20) : null;

                $ticketRows[] = [
                    'visit_id' => $visit->id,
                    'poli_id' => $poli->getKey(),
                    'queue_date' => $queueDate,
                    'number' => $nextNumber,
                    'code' => $poli->code.'-'.str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT),
                    'status' => $status->value,
                    'priority' => 0,
                    'public_token' => Str::random(40),
                    'call_count' => $calledAt === null ? 0 : 1,
                    'counter_id' => in_array($status, [TicketStatus::Called, TicketStatus::Serving], true) ? $counter->getKey() : null,
                    'registered_at' => $registeredAt->toDateTimeString(),
                    'called_at' => $calledAt?->toDateTimeString(),
                    'served_at' => $servedAt?->toDateTimeString(),
                    'finished_at' => $finishedAt?->toDateTimeString(),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            foreach (array_chunk($ticketRows, 500) as $chunk) {
                $ticketsAdded += DB::table('queue_tickets')->insertOrIgnore($chunk);
            }

            DB::table('queue_counters')->updateOrInsert(
                ['poli_id' => $poli->getKey(), 'queue_date' => $queueDate],
                [
                    'last_number' => max($nextNumber, $counterLastNumber),
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            );
        }

        $benchmarkTickets = DB::table('queue_tickets as qt')
            ->join('visits as v', 'v.id', '=', 'qt.visit_id')
            ->join('patients as p', 'p.id', '=', 'v.patient_id')
            ->where('p.patient_number', 'like', 'P-BENCH%')
            ->where('qt.poli_id', $poli->getKey())
            ->whereBetween('qt.queue_date', [$from->toDateString(), $from->addDays($days - 1)->toDateString()])
            ->count();

        return [
            'patients_added' => $patientsAdded,
            'patients_total' => count($patients),
            'tickets_added' => $ticketsAdded,
            'tickets_total' => (int) $benchmarkTickets,
            'days' => $days,
        ];
    }

    private function statusFor(int $sequence, bool $isToday): TicketStatus
    {
        if ($isToday && $sequence % 50 === 0) {
            return TicketStatus::Serving;
        }

        if ($isToday && $sequence % 50 === 49) {
            return TicketStatus::Called;
        }

        if ($isToday && $sequence % 50 === 48) {
            return TicketStatus::Waiting;
        }

        return match ($sequence % 10) {
            0 => TicketStatus::Cancelled,
            1, 2 => TicketStatus::NoShow,
            default => TicketStatus::Done,
        };
    }
}

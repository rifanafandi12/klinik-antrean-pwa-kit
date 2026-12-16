<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TicketNumberAllocator
{
    public function allocate(int $poliId, string $localQueueDate): int
    {
        $operation = fn (): int => $this->incrementCounter($poliId, $localQueueDate);

        if (DB::transactionLevel() > 0) {
            return $operation();
        }

        $this->prepareCounter($poliId, $localQueueDate);

        return DB::transaction($operation, attempts: 10);
    }

    public function prepareCounter(int $poliId, string $localQueueDate): void
    {
        if (DB::table('queue_counters')->where('poli_id', $poliId)->where('queue_date', $localQueueDate)->exists()) {
            return;
        }

        $timestamp = now();
        $insert = static fn (): int => DB::table('queue_counters')->insertOrIgnore([
            'poli_id' => $poliId,
            'queue_date' => $localQueueDate,
            'last_number' => 0,
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ]);

        if (DB::transactionLevel() > 0) {
            $insert();

            return;
        }

        DB::transaction($insert, attempts: 10);
    }

    private function incrementCounter(int $poliId, string $localQueueDate): int
    {
        if (! DB::table('queue_counters')->where('poli_id', $poliId)->where('queue_date', $localQueueDate)->exists()) {
            $this->prepareCounter($poliId, $localQueueDate);
        }

        $counter = DB::table('queue_counters')
            ->where('poli_id', $poliId)
            ->where('queue_date', $localQueueDate)
            ->lockForUpdate()
            ->first();

        if ($counter === null) {
            throw ValidationException::withMessages(['queue' => 'Nomor antrean belum dapat diterbitkan. Coba kembali.']);
        }

        $next = (int) $counter->last_number + 1;

        if ($next > 999_999_999) {
            throw ValidationException::withMessages(['queue' => 'Nomor antrean untuk tanggal ini sudah mencapai batas.']);
        }

        DB::table('queue_counters')
            ->where('poli_id', $poliId)
            ->where('queue_date', $localQueueDate)
            ->update(['last_number' => $next, 'updated_at' => now()]);

        return $next;
    }
}

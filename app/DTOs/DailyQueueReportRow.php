<?php

declare(strict_types=1);

namespace App\DTOs;

use stdClass;
use UnexpectedValueException;

final class DailyQueueReportRow
{
    public function __construct(
        public readonly string $date,
        public readonly int $poliId,
        public readonly string $poliName,
        public readonly int $visitCount,
        public readonly int $doneCount,
        public readonly int $noShowCount,
        public readonly int $cancelledCount,
        public readonly int $unfinishedCount,
        public readonly ?float $averageWaitSeconds,
    ) {}

    public static function fromDatabaseRow(stdClass $row): self
    {
        $values = (array) $row;
        $date = $values['queue_date'] ?? null;
        $poliId = $values['poli_id'] ?? null;
        $poliName = $values['poli_name'] ?? null;
        $visitCount = $values['visit_count'] ?? null;
        $doneCount = $values['done_count'] ?? null;
        $noShowCount = $values['no_show_count'] ?? null;
        $cancelledCount = $values['cancelled_count'] ?? null;
        $unfinishedCount = $values['unfinished_count'] ?? null;
        $averageWaitSeconds = $values['average_wait_seconds'] ?? null;

        if (! is_string($date) || ! is_numeric($poliId) || ! is_string($poliName)
            || ! is_numeric($visitCount) || ! is_numeric($doneCount) || ! is_numeric($noShowCount)
            || ! is_numeric($cancelledCount) || ! is_numeric($unfinishedCount)
            || ($averageWaitSeconds !== null && ! is_numeric($averageWaitSeconds))) {
            throw new UnexpectedValueException('Hasil agregasi laporan tidak sesuai format.');
        }

        return new self(
            substr($date, 0, 10),
            (int) $poliId,
            $poliName,
            (int) $visitCount,
            (int) $doneCount,
            (int) $noShowCount,
            (int) $cancelledCount,
            (int) $unfinishedCount,
            $averageWaitSeconds === null ? null : (float) $averageWaitSeconds,
        );
    }

    public function noShowRate(): ?float
    {
        $denominator = $this->doneCount + $this->noShowCount;

        return $denominator === 0 ? null : $this->noShowCount * 100 / $denominator;
    }

    public function isProvisional(): bool
    {
        return $this->date === now('Asia/Jakarta')->toDateString();
    }
}

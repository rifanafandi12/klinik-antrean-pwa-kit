<?php

declare(strict_types=1);

namespace App\DTOs;

final readonly class DashboardSummaryData
{
    /**
     * @param  list<array{name: string, waiting: int, called: int, serving: int}>  $queueByPoli
     * @param  list<array{date: string, label: string, count: int}>  $week
     * @param  list<array{action: string, createdAt: string}>  $recentActivity
     */
    public function __construct(
        public string $dateLabel,
        public int $visitCount,
        public int $waitingCount,
        public int $calledCount,
        public int $servingCount,
        public int $doneCount,
        public int $noShowCount,
        public int $cancelledCount,
        public int $unfinishedCount,
        public ?string $noShowRate,
        public ?float $averageWaitMinutes,
        public int $unverifiedOnlineCount,
        public array $queueByPoli,
        public array $week,
        public int $weekMax,
        public array $recentActivity,
        public ?string $clinicName,
    ) {}
}

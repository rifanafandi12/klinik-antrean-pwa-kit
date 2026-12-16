<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\TicketStatus;
use App\Exceptions\InvalidTicketTransitionException;
use App\Models\QueueTicket;

class TicketStateMachine
{
    /** @var array<string, list<TicketStatus>> */
    private const TRANSITIONS = [
        'waiting' => [TicketStatus::Called, TicketStatus::NoShow, TicketStatus::Cancelled],
        'called' => [TicketStatus::Waiting, TicketStatus::Serving, TicketStatus::NoShow, TicketStatus::Cancelled],
        'serving' => [TicketStatus::Done, TicketStatus::NoShow],
        'done' => [],
        'no_show' => [TicketStatus::Waiting],
        'cancelled' => [],
    ];

    public function transition(QueueTicket $ticket, TicketStatus $to): void
    {
        $from = $ticket->status;

        if (! in_array($to, self::TRANSITIONS[$from->value], true)) {
            throw new InvalidTicketTransitionException;
        }

        $ticket->setAttribute('status', $to);
    }

    /** @return array<string, list<TicketStatus>> */
    public static function transitions(): array
    {
        return self::TRANSITIONS;
    }
}

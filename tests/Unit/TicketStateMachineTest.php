<?php

declare(strict_types=1);

use App\Enums\TicketStatus;
use App\Exceptions\InvalidTicketTransitionException;
use App\Models\QueueTicket;
use App\Services\TicketStateMachine;

$transitionCases = [];
foreach (TicketStatus::cases() as $from) {
    foreach (TicketStatus::cases() as $to) {
        $transitionCases[] = [
            $from,
            $to,
            in_array($to, TicketStateMachine::transitions()[$from->value], true),
        ];
    }
}

it('[BR-03] accepts or rejects every ticket status pair using the transition table', function (
    TicketStatus $from,
    TicketStatus $to,
    bool $allowed,
): void {
    $ticket = new QueueTicket(['status' => $from]);

    if ($allowed) {
        app(TicketStateMachine::class)->transition($ticket, $to);
        expect($ticket->status)->toBe($to);

        return;
    }

    expect(fn () => app(TicketStateMachine::class)->transition($ticket, $to))
        ->toThrow(InvalidTicketTransitionException::class)
        ->and($ticket->status)->toBe($from);
})->with($transitionCases);

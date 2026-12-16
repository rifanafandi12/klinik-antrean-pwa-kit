<?php

declare(strict_types=1);

namespace App\Livewire\Queue;

use App\Actions\Queue\CallTicket;
use App\Actions\Queue\CancelTicket;
use App\Actions\Queue\FinishTicket;
use App\Actions\Queue\RecallTicket;
use App\Actions\Queue\RestoreNoShow;
use App\Actions\Queue\StartServing;
use App\Exceptions\InvalidTicketTransitionException;
use App\Models\Counter;
use App\Models\Poli;
use App\Models\QueueTicket;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class QueueBoard extends Component
{
    public int|string|null $poliId = null;

    public string $queueDate = '';

    public int|string|null $counterId = null;

    public function mount(): void
    {
        Gate::authorize('viewAny', QueueTicket::class);
        $this->queueDate = now('Asia/Jakarta')->toDateString();
        $this->poliId = Poli::query()->where('is_active', true)->orderBy('name')->value('id');
        $this->counterId = array_key_first($this->counters());
    }

    public function callTicket(int $ticketId, CallTicket $callTicket): void
    {
        $this->runAction(fn (User $actor) => $callTicket($this->ticket($ticketId), (int) $this->counterId, $actor));
    }

    public function recallTicket(int $ticketId, RecallTicket $recallTicket): void
    {
        $this->runAction(fn (User $actor) => $recallTicket($this->ticket($ticketId), $actor));
    }

    public function startServing(int $ticketId, StartServing $startServing): void
    {
        $this->runAction(fn (User $actor) => $startServing($this->ticket($ticketId), $actor));
    }

    public function finishTicket(int $ticketId, FinishTicket $finishTicket): void
    {
        $this->runAction(fn (User $actor) => $finishTicket($this->ticket($ticketId), $actor));
    }

    public function cancelTicket(int $ticketId, CancelTicket $cancelTicket): void
    {
        $this->runAction(fn (User $actor) => $cancelTicket($this->ticket($ticketId), $actor));
    }

    public function restoreTicket(int $ticketId, RestoreNoShow $restoreNoShow): void
    {
        $this->runAction(fn (User $actor) => $restoreNoShow($this->ticket($ticketId), $actor));
    }

    /** @return array<int, string> */
    public function polis(): array
    {
        return Poli::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all();
    }

    /** @return array<int, string> */
    public function counters(): array
    {
        return Counter::query()
            ->where('is_active', true)
            ->where(fn ($query) => $query->where('poli_id', (int) $this->poliId)->orWhereNull('poli_id'))
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    public function render(): mixed
    {
        Gate::authorize('viewAny', QueueTicket::class);

        $validPoli = is_numeric($this->poliId)
            && Poli::query()->whereKey((int) $this->poliId)->where('is_active', true)->exists();
        $hasQueueDateParts = preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $this->queueDate, $dateParts) === 1;
        $validQueueDate = $hasQueueDateParts
            && checkdate((int) $dateParts[2], (int) $dateParts[3], (int) $dateParts[1]);

        $tickets = collect();

        if ($validPoli && $validQueueDate) {
            $tickets = QueueTicket::query()
                ->select([
                    'id', 'poli_id', 'queue_date', 'number', 'code', 'status', 'call_count',
                    'counter_id', 'registered_at', 'called_at', 'served_at', 'finished_at',
                ])
                ->with(['poli:id,name,code', 'counter:id,name'])
                ->where('poli_id', (int) $this->poliId)
                ->whereDate('queue_date', $this->queueDate)
                ->orderBy('number')
                ->get();
        }

        return view('livewire.queue.queue-board', [
            'polis' => $this->polis(),
            'counters' => $this->counters(),
            'tickets' => $tickets,
        ])->layout('layouts.app');
    }

    private function ticket(int $ticketId): QueueTicket
    {
        return QueueTicket::query()->findOrFail($ticketId);
    }

    /** @param \Closure(User): mixed $action */
    private function runAction(\Closure $action): void
    {
        $actor = auth()->user();
        abort_unless($actor instanceof User, 403);

        try {
            $action($actor);
        } catch (InvalidTicketTransitionException $exception) {
            $this->addError('queue', $exception->getMessage());
        }
    }
}

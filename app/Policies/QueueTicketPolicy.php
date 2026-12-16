<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\QueueTicket;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

class QueueTicketPolicy
{
    public function viewAny(User $user): bool
    {
        return Gate::forUser($user)->allows('view-queue');
    }

    public function view(User $user, QueueTicket $ticket): bool
    {
        return $this->viewAny($user);
    }

    public function call(User $user, QueueTicket $ticket): bool
    {
        return Gate::forUser($user)->allows('call-queue');
    }

    public function recall(User $user, QueueTicket $ticket): bool
    {
        return $this->call($user, $ticket);
    }

    public function startServing(User $user, QueueTicket $ticket): bool
    {
        return $this->call($user, $ticket);
    }

    public function finish(User $user, QueueTicket $ticket): bool
    {
        return $this->call($user, $ticket);
    }

    public function cancel(User $user, QueueTicket $ticket): bool
    {
        return Gate::forUser($user)->allows('cancel-queue');
    }

    public function restore(User $user, QueueTicket $ticket): bool
    {
        return Gate::forUser($user)->allows('restore-no-show');
    }
}

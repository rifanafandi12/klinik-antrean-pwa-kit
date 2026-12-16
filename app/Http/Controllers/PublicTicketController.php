<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\TicketStatus;
use App\Models\QueueTicket;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

class PublicTicketController extends Controller
{
    public function show(Request $request, string $token): Response
    {
        $tokenKey = 'public-ticket:'.hash_hmac('sha256', $token, (string) config('app.key'));
        if (RateLimiter::tooManyAttempts($tokenKey, 10)) {
            return $this->unavailable();
        }
        RateLimiter::hit($tokenKey, 60);

        if (preg_match('/^[A-Za-z0-9]{40}$/', $token) !== 1) {
            return $this->unavailable();
        }

        $today = now('Asia/Jakarta')->toDateString();
        $ticket = QueueTicket::query()
            ->with(['poli:id,name', 'counter:id,name'])
            ->where('public_token', $token)
            ->whereDate('queue_date', $today)
            ->first();

        if ($ticket === null) {
            return $this->unavailable();
        }

        $ahead = QueueTicket::query()
            ->where('poli_id', $ticket->poli_id)
            ->whereDate('queue_date', $today)
            ->where('number', '<', $ticket->number)
            ->whereIn('status', ['waiting', 'called'])
            ->count();

        return response()->view('public.ticket', [
            'code' => $ticket->code,
            'poliName' => $ticket->poli->name,
            'status' => $ticket->status->label(),
            'ahead' => $ahead,
            'counterName' => in_array($ticket->status, [TicketStatus::Called, TicketStatus::Serving], true)
                ? $ticket->counter?->name
                : null,
        ])->header('Cache-Control', 'no-store, private')
            ->header('Referrer-Policy', 'no-referrer');
    }

    private function unavailable(): Response
    {
        return response()->view('public.unavailable', [], 404)
            ->header('Cache-Control', 'no-store, private')
            ->header('Referrer-Policy', 'no-referrer');
    }
}

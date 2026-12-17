<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\QueueTicket;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class PublicDisplayController extends Controller
{
    public function show(): Response
    {
        return response()->view('public.display')
            ->header('Cache-Control', 'no-store, private')
            ->header('Referrer-Policy', 'no-referrer');
    }

    public function data(): JsonResponse
    {
        $today = now('Asia/Jakarta')->toDateString();
        $tickets = QueueTicket::query()
            ->with(['poli:id,name', 'counter:id,name'])
            ->whereDate('queue_date', $today)
            ->whereIn('status', ['called', 'serving'])
            ->whereNotNull('counter_id')
            ->orderByDesc('called_at')
            ->limit(10)
            ->get()
            ->map(static fn (QueueTicket $ticket): array => [
                'code' => $ticket->code,
                'poli' => $ticket->poli->name,
                'counter' => $ticket->counter->name,
            ])
            ->values();

        return response()->json(['tickets' => $tickets])
            ->header('Cache-Control', 'no-store, private')
            ->header('Referrer-Policy', 'no-referrer');
    }
}

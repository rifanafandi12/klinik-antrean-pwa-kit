<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\QueueTicket;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PublicDisplayController extends Controller
{
    public function show(Request $request): Response
    {
        if (! $this->validKey($request)) {
            abort(response()->view('public.display-unavailable', [], 404));
        }

        return response()->view('public.display')
            ->header('Cache-Control', 'no-store, private')
            ->header('Referrer-Policy', 'no-referrer');
    }

    public function data(Request $request): JsonResponse
    {
        if (! $this->validKey($request)) {
            return response()->json(['message' => 'Tampilan tidak tersedia.'], 404)
                ->header('Cache-Control', 'no-store, private')
                ->header('Referrer-Policy', 'no-referrer');
        }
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

    private function validKey(Request $request): bool
    {
        $configured = Setting::query()->where('key', 'display_access_key')->where('is_active', true)->value('value');
        $provided = $request->query('key');

        return is_string($configured)
            && strlen($configured) >= 64
            && is_string($provided)
            && hash_equals($configured, $provided);
    }
}

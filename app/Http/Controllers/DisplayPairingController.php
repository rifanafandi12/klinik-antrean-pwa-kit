<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\DisplayPairing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class DisplayPairingController extends Controller
{
    public function __invoke(string $token): RedirectResponse
    {
        if (preg_match('/^[A-Za-z0-9]{64}$/', $token) !== 1) {
            abort(Response::HTTP_NOT_FOUND);
        }

        $cookieValue = Str::random(64);
        $paired = DB::transaction(function () use ($token, $cookieValue): bool {
            $pairing = DisplayPairing::query()
                ->where('pairing_token_hash', hash('sha256', $token))
                ->where('pairing_expires_at', '>', now())
                ->lockForUpdate()
                ->first();

            if ($pairing === null
                || $pairing->paired_at !== null
                || $pairing->revoked_at !== null) {
                return false;
            }

            $pairing->forceFill([
                'paired_at' => now(),
                'display_cookie_hash' => hash('sha256', $cookieValue),
                'display_expires_at' => now()->addMinutes(DisplayPairing::COOKIE_LIFETIME_MINUTES),
            ])->save();

            return true;
        });

        if (! $paired) {
            abort(Response::HTTP_NOT_FOUND);
        }

        return redirect()->route('public.display')
            ->withCookie(Cookie::make(
                DisplayPairing::COOKIE_NAME,
                $cookieValue,
                DisplayPairing::COOKIE_LIFETIME_MINUTES,
                '/display',
                null,
                (bool) config('session.secure') || config('app.env') === 'production',
                true,
                false,
                'lax',
            ))
            ->withHeaders([
                'Cache-Control' => 'no-store, private',
                'Referrer-Policy' => 'no-referrer',
            ]);
    }
}

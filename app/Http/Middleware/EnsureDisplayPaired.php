<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\DisplayPairing;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureDisplayPaired
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_if($request->query->has('key'), Response::HTTP_NOT_FOUND);

        $cookie = $request->cookie(DisplayPairing::COOKIE_NAME);

        abort_unless(is_string($cookie) && $cookie !== '' && DisplayPairing::query()
            ->where('display_cookie_hash', hash('sha256', $cookie))
            ->whereNotNull('paired_at')
            ->whereNull('revoked_at')
            ->where('display_expires_at', '>', now())
            ->exists(), Response::HTTP_NOT_FOUND);

        return $next($request);
    }
}

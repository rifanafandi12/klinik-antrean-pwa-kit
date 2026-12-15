<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\Role;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** TODO(Prompt 2): remove this local-only shortcut when full authentication is implemented. */
class AllowLocalMasterDataAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(app()->environment(['local', 'testing']), 404);

        if (app()->environment('local') && Auth::guest()) {
            $admin = User::query()
                ->where('role', Role::Admin->value)
                ->where('is_active', true)
                ->first();

            abort_unless($admin instanceof User, 403);
            Auth::login($admin);
        }

        return $next($request);
    }
}

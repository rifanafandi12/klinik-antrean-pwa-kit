<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LogoutUser
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function __invoke(Request $request): void
    {
        $user = Auth::user();
        if ($user instanceof User) {
            $this->auditLogger->record('auth.logout', $user, $user);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }
}

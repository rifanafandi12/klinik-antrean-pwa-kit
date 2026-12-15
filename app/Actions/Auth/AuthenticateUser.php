<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Enums\AuthenticationResult;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;

class AuthenticateUser
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function __invoke(string $email, string $password, Request $request): AuthenticationResult
    {
        $email = mb_strtolower(trim($email));
        $emailKey = $this->limiterKey('email', $email);
        $ipKey = $this->limiterKey('ip', (string) $request->ip());
        $keys = [$emailKey, $ipKey];

        foreach ($keys as $key) {
            if (RateLimiter::tooManyAttempts($key, 5)) {
                $this->auditLogger->record('auth.failed');

                return AuthenticationResult::Throttled;
            }
        }

        if (! Auth::attempt(['email' => $email, 'password' => $password, 'is_active' => true])) {
            foreach ($keys as $key) {
                RateLimiter::hit($key, 60);
            }

            $this->auditLogger->record('auth.failed');

            return AuthenticationResult::Failed;
        }

        RateLimiter::clear($emailKey);
        $request->session()->regenerate();
        $user = Auth::user();

        if ($user instanceof User) {
            DB::transaction(function () use ($user): void {
                $user->forceFill(['last_login_at' => now()])->save();
                $this->auditLogger->record('auth.login', $user, $user);
            });
        }

        return AuthenticationResult::Authenticated;
    }

    private function limiterKey(string $scope, string $value): string
    {
        return 'login:'.$scope.':'.hash_hmac('sha256', $value, (string) config('app.key'));
    }
}

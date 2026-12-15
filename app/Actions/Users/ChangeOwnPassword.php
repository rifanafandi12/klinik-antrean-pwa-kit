<?php

declare(strict_types=1);

namespace App\Actions\Users;

use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;

class ChangeOwnPassword
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function __invoke(User $user, string $password): void
    {
        DB::transaction(function () use ($user, $password): void {
            $user->password = $password;
            $user->save();

            $this->auditLogger->record('user.updated', $user, $user, ['password']);
        });
    }
}

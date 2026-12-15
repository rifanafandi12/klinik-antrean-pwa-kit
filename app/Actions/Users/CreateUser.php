<?php

declare(strict_types=1);

namespace App\Actions\Users;

use App\Enums\Role;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;

class CreateUser
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function __invoke(string $name, string $email, Role $role, string $password, ?User $actor): User
    {
        return DB::transaction(function () use ($name, $email, $role, $password, $actor): User {
            $user = User::query()->create([
                'name' => $name,
                'email' => $email,
                'role' => $role,
                'password' => $password,
                'is_active' => true,
            ]);

            $this->auditLogger->record('user.created', $actor, $user, ['name', 'email', 'role', 'is_active']);

            return $user;
        });
    }
}

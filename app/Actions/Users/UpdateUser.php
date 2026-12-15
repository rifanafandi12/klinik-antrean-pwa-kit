<?php

declare(strict_types=1);

namespace App\Actions\Users;

use App\Enums\Role;
use App\Exceptions\LastActiveAdminException;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;

class UpdateUser
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    /** @param array{name: string, email: string, role: Role|string, is_active: bool} $attributes */
    public function __invoke(User $target, User $actor, array $attributes): User
    {
        return DB::transaction(function () use ($target, $actor, $attributes): User {
            $user = User::query()->whereKey($target->getKey())->lockForUpdate()->firstOrFail();
            $wasActiveAdmin = $user->role === Role::Admin && $user->is_active;
            $nextRole = $attributes['role'] instanceof Role ? $attributes['role'] : Role::from($attributes['role']);
            $nextActive = $attributes['is_active'];

            if ($actor->is($user) && $wasActiveAdmin && ($nextRole !== Role::Admin || ! $nextActive)) {
                $activeAdminIds = User::query()
                    ->where('role', Role::Admin->value)
                    ->where('is_active', true)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->pluck('id')
                    ->all();

                if (count($activeAdminIds) <= 1) {
                    throw new LastActiveAdminException;
                }
            }

            $user->fill($attributes);
            $dirtyFields = array_keys($user->getDirty());
            if ($dirtyFields === []) {
                return $user;
            }

            $roleChanged = in_array('role', $dirtyFields, true);
            $deactivated = in_array('is_active', $dirtyFields, true) && ! $nextActive;
            $user->save();

            if ($roleChanged) {
                $this->auditLogger->record('user.role_changed', $actor, $user, ['role']);
            }
            if ($deactivated) {
                $this->auditLogger->record('user.deactivated', $actor, $user, ['is_active']);
            }

            $profileFields = array_values(array_diff($dirtyFields, ['role']));
            if ($deactivated) {
                $profileFields = array_values(array_diff($profileFields, ['is_active']));
            }
            if ($profileFields !== []) {
                $this->auditLogger->record('user.updated', $actor, $user, $profileFields);
            }

            return $user;
        });
    }
}

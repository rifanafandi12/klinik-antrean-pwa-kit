<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Patient;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

class PatientPolicy
{
    public function viewAny(User $user): bool
    {
        return Gate::forUser($user)->allows('manage-patients');
    }

    public function view(User $user, Patient $patient): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, Patient $patient): bool
    {
        return $this->viewAny($user);
    }

    public function delete(User $user, Patient $patient): bool
    {
        return Gate::forUser($user)->allows('delete-patients');
    }

    public function verify(User $user, Patient $patient): bool
    {
        return Gate::forUser($user)->allows('manage-patients');
    }

    public function merge(User $user, Patient $patient): bool
    {
        return Gate::forUser($user)->allows('manage-patients');
    }
}

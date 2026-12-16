<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Models\Visit;
use Illuminate\Support\Facades\Gate;

class VisitPolicy
{
    public function viewAny(User $user): bool
    {
        return Gate::forUser($user)->allows('register-visits');
    }

    public function view(User $user, Visit $visit): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return Gate::forUser($user)->allows('register-visits');
    }
}

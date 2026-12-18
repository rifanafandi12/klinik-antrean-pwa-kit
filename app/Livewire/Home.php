<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Models\User;
use App\Services\DashboardSummary;
use Livewire\Component;

class Home extends Component
{
    public function render(): mixed
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        return view('livewire.home', [
            'summary' => app(DashboardSummary::class)->for($user),
        ])->layout('layouts.app');
    }
}

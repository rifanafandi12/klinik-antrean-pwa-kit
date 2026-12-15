<?php

declare(strict_types=1);

namespace App\Livewire;

use Livewire\Component;

class Home extends Component
{
    public function render(): mixed
    {
        return view('livewire.home')->layout('layouts.app');
    }
}

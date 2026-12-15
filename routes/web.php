<?php

declare(strict_types=1);

use App\Http\Middleware\AllowLocalMasterDataAccess;
use App\Livewire\Admin\MasterData;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware(AllowLocalMasterDataAccess::class)
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::livewire('/{resource}', MasterData::class)
            ->whereIn('resource', ['poli', 'loket', 'dokter', 'jadwal-dokter', 'pengaturan'])
            ->name('master-data');
    });

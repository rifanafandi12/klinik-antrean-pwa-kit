<?php

declare(strict_types=1);

use App\Http\Controllers\AuthenticatedSessionController;
use App\Livewire\Account\ChangePassword;
use App\Livewire\Admin\AuditLogIndex;
use App\Livewire\Admin\MasterData;
use App\Livewire\Admin\Users;
use App\Livewire\Auth\Login;
use App\Livewire\Home;
use Illuminate\Support\Facades\Route;

Route::livewire('/', Home::class)->middleware('active')->name('home');

Route::middleware('guest')->group(function (): void {
    Route::livewire('/login', Login::class)->name('login');
});

Route::middleware(['auth', 'active'])->group(function (): void {
    Route::post('/logout', AuthenticatedSessionController::class)->name('logout');
    Route::livewire('/akun/kata-sandi', ChangePassword::class)->name('account.password');

    Route::prefix('admin')->name('admin.')->group(function (): void {
        Route::livewire('/{resource}', MasterData::class)
            ->whereIn('resource', ['poli', 'loket', 'dokter', 'jadwal-dokter', 'pengaturan'])
            ->name('master-data');
        Route::livewire('/pengguna', Users::class)->name('users');
        Route::livewire('/audit', AuditLogIndex::class)->name('audit');
    });
});

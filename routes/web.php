<?php

declare(strict_types=1);

use App\Http\Controllers\AuthenticatedSessionController;
use App\Http\Controllers\DisplayPairingController;
use App\Http\Controllers\PublicDisplayController;
use App\Http\Controllers\PublicTicketController;
use App\Http\Controllers\ReportCsvController;
use App\Livewire\Account\ChangePassword;
use App\Livewire\Admin\AuditLogIndex;
use App\Livewire\Admin\MasterData;
use App\Livewire\Admin\Users;
use App\Livewire\Auth\Login;
use App\Livewire\Home;
use App\Livewire\Patients\PatientDetail;
use App\Livewire\Patients\PatientEditPage;
use App\Livewire\Patients\PatientFormPage;
use App\Livewire\Patients\PatientSearch;
use App\Livewire\PublicRegistration;
use App\Livewire\Queue\QueueBoard;
use App\Livewire\Reports\DailyReports;
use App\Livewire\Visits\RegisterVisitPage;
use App\Models\Setting;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (Auth::check()) {
        return redirect()->route('home');
    }

    $clinicName = Setting::query()->where('key', 'clinic_name')->where('is_active', true)->value('value');

    return response()->view('public.home', [
        'clinicName' => is_string($clinicName) && trim($clinicName) !== '' ? trim($clinicName) : null,
    ]);
})->name('public.home');
Route::livewire('/dashboard', Home::class)->middleware(['auth', 'active'])->name('home');
Route::livewire('/daftar', PublicRegistration::class)->name('public.registration');
Route::get('/display/pair/{token}', DisplayPairingController::class)
    ->where('token', '[A-Za-z0-9]{64}')
    ->middleware('throttle:10,1')
    ->name('public.display.pair');
Route::get('/display/data', [PublicDisplayController::class, 'data'])->middleware('display.paired')->name('public.display.data');
Route::get('/display', [PublicDisplayController::class, 'show'])->middleware('display.paired')->name('public.display');
Route::get('/tiket/{token}', [PublicTicketController::class, 'show'])->middleware('throttle:60,1')->name('public.ticket');

Route::middleware('guest')->group(function (): void {
    Route::livewire('/login', Login::class)->name('login');
});

Route::middleware(['auth', 'active'])->group(function (): void {
    Route::post('/logout', AuthenticatedSessionController::class)->name('logout');
    Route::livewire('/akun/kata-sandi', ChangePassword::class)->name('account.password');
    Route::livewire('/pasien', PatientSearch::class)->name('patients.index');
    Route::livewire('/pasien/baru', PatientFormPage::class)->name('patients.create');
    Route::livewire('/pasien/{patientId}/ubah', PatientEditPage::class)->whereNumber('patientId')->name('patients.edit');
    Route::livewire('/pasien/{patientId}', PatientDetail::class)->whereNumber('patientId')->name('patients.show');
    Route::livewire('/kunjungan/baru', RegisterVisitPage::class)->name('visits.create');
    Route::livewire('/antrean', QueueBoard::class)->name('queue.index');
    Route::livewire('/laporan', DailyReports::class)->name('reports.index');
    Route::get('/laporan/ekspor', ReportCsvController::class)->name('reports.export');

    Route::prefix('admin')->name('admin.')->group(function (): void {
        Route::livewire('/{resource}', MasterData::class)
            ->whereIn('resource', ['poli', 'loket', 'dokter', 'jadwal-dokter', 'pengaturan'])
            ->name('master-data');
        Route::livewire('/pengguna', Users::class)->name('users');
        Route::livewire('/audit', AuditLogIndex::class)->name('audit');
    });
});

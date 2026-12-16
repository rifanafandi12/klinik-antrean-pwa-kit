<?php

declare(strict_types=1);

namespace App\Providers;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Counter;
use App\Models\Doctor;
use App\Models\DoctorSchedule;
use App\Models\Patient;
use App\Models\Poli;
use App\Models\QueueTicket;
use App\Models\Setting;
use App\Models\User;
use App\Models\Visit;
use App\Policies\AuditLogPolicy;
use App\Policies\MasterDataPolicy;
use App\Policies\PatientPolicy;
use App\Policies\QueueTicketPolicy;
use App\Policies\UserPolicy;
use App\Policies\VisitPolicy;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();

        foreach ([Poli::class, Counter::class, Doctor::class, DoctorSchedule::class, Setting::class] as $model) {
            Gate::policy($model, MasterDataPolicy::class);
        }
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(AuditLog::class, AuditLogPolicy::class);
        Gate::policy(Patient::class, PatientPolicy::class);
        Gate::policy(Visit::class, VisitPolicy::class);
        Gate::policy(QueueTicket::class, QueueTicketPolicy::class);

        $roles = [
            'manage-master-data' => [Role::Admin],
            'manage-users' => [Role::Admin],
            'review-audit-logs' => [Role::Admin],
            'manage-patients' => [Role::Admin, Role::Registrar],
            'register-visits' => [Role::Admin, Role::Registrar],
            'delete-patients' => [Role::Admin],
            'view-queue' => [Role::Admin, Role::Registrar, Role::Nurse],
            'call-queue' => [Role::Admin, Role::Nurse],
            'cancel-queue' => [Role::Admin, Role::Registrar],
            'restore-no-show' => [Role::Admin, Role::Registrar],
            'view-reports' => [Role::Admin, Role::Manager],
        ];

        foreach ($roles as $ability => $allowedRoles) {
            Gate::define($ability, static fn (User $user): bool => $user->is_active
                && in_array($user->role, $allowedRoles, true));
        }

        Gate::define('change-own-password', static fn (User $user, User $target): bool => $user->is_active
            && $user->is($target));
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): Password => Password::min(12));
    }
}

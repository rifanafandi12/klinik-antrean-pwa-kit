<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

class AuditLogIndex extends Component
{
    use WithPagination;

    public string $userId = '';

    public string $actionFilter = '';

    public string $dateFrom = '';

    public string $dateTo = '';

    /** @var list<string> */
    private const ACTIONS = [
        'auth.login', 'auth.logout', 'auth.failed', 'user.created', 'user.updated',
        'user.role_changed', 'user.deactivated', 'settings.changed',
    ];

    public function mount(): void
    {
        Gate::authorize('viewAny', AuditLog::class);
    }

    public function applyFilters(): void
    {
        $this->validate([
            'userId' => ['nullable', 'integer', 'exists:users,id'],
            'actionFilter' => ['nullable', Rule::in(self::ACTIONS)],
            'dateFrom' => ['nullable', 'date_format:Y-m-d'],
            'dateTo' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:dateFrom'],
        ], [
            'userId.exists' => 'Pengguna yang dipilih tidak tersedia.',
            'actionFilter.in' => 'Jenis aktivitas tidak valid.',
            'dateFrom.date_format' => 'Tanggal awal tidak valid.',
            'dateTo.date_format' => 'Tanggal akhir tidak valid.',
            'dateTo.after_or_equal' => 'Tanggal akhir harus sama atau setelah tanggal awal.',
        ]);
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset(['userId', 'actionFilter', 'dateFrom', 'dateTo']);
        $this->resetValidation();
        $this->resetPage();
    }

    /** @return array<string, string> */
    public function actions(): array
    {
        return [
            'auth.login' => 'Masuk',
            'auth.logout' => 'Keluar',
            'auth.failed' => 'Percobaan masuk gagal',
            'user.created' => 'Pengguna dibuat',
            'user.updated' => 'Pengguna diperbarui',
            'user.role_changed' => 'Peran pengguna diubah',
            'user.deactivated' => 'Akun pengguna dinonaktifkan',
            'settings.changed' => 'Pengaturan diubah',
        ];
    }

    public function actionLabel(string $action): string
    {
        return $this->actions()[$action] ?? 'Aktivitas lain';
    }

    /** @return LengthAwarePaginator<int, AuditLog> */
    private function records(): LengthAwarePaginator
    {
        $query = AuditLog::query()->with('user')->orderByDesc('id');

        if ($this->userId !== '' && ctype_digit($this->userId)) {
            $query->where('user_id', (int) $this->userId);
        }
        if (in_array($this->actionFilter, self::ACTIONS, true)) {
            $query->where('action', $this->actionFilter);
        }
        if ($this->dateFrom !== '') {
            $query->whereDate('created_at', '>=', $this->dateFrom);
        }
        if ($this->dateTo !== '') {
            $query->whereDate('created_at', '<=', $this->dateTo);
        }

        return $query->paginate(20);
    }

    /** @return Builder<User> */
    private function users(): Builder
    {
        return User::query()->orderBy('name');
    }

    public function render(): mixed
    {
        Gate::authorize('viewAny', AuditLog::class);

        return view('livewire.admin.audit-log-index', [
            'records' => $this->records(),
            'users' => $this->users()->get(['id', 'name']),
        ])->layout('layouts.app');
    }
}

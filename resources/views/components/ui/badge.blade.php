@props(['status', 'label' => null])

@php
    $states = [
        'waiting' => ['Menunggu', 'clock', 'status-waiting'],
        'called' => ['Dipanggil', 'activity', 'status-called'],
        'serving' => ['Dilayani', 'check-circle', 'status-serving'],
        'done' => ['Selesai', 'check', 'status-done'],
        'no_show' => ['Tidak hadir', 'alert', 'status-no-show'],
        'cancelled' => ['Dibatalkan', 'close', 'status-cancelled'],
        'active' => ['Aktif', 'check-circle', 'status-serving'],
        'inactive' => ['Nonaktif', 'close', 'status-cancelled'],
    ];
    [$statusLabel, $statusIcon, $statusClass] = $states[$status] ?? [$label ?? $status, 'alert', 'status-done'];
@endphp

<span {{ $attributes->class(['inline-flex min-h-7 items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold', $statusClass]) }}>
    <x-icon :name="$statusIcon" class="size-3.5" />
    <span>{{ $label ?? $statusLabel }}</span>
</span>

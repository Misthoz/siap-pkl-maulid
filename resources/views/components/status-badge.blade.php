@props(['type' => 'status', 'value' => ''])

@php
    $resolved = match ($type) {
        'pengajuan' => match ($value) {
            'diterima' => ['label' => 'Diterima', 'variant' => 'success'],
            'ditolak' => ['label' => 'Ditolak', 'variant' => 'error'],
            'perlu_revisi' => ['label' => 'Perlu Revisi', 'variant' => 'error'],
            'dibatalkan' => ['label' => 'Dibatalkan', 'variant' => 'neutral'],
            default => ['label' => 'Menunggu Verifikasi', 'variant' => 'warning'],
        },
        'berkas' => match ($value) {
            'valid' => ['label' => 'Valid', 'variant' => 'success'],
            'perlu_revisi' => ['label' => 'Perlu Revisi', 'variant' => 'error'],
            default => ['label' => 'Menunggu Pemeriksaan', 'variant' => 'warning'],
        },
        'role' => match ($value) {
            'super_admin' => ['label' => 'Super Admin', 'variant' => 'info'],
            'admin_instansi' => ['label' => 'Admin Instansi', 'variant' => 'info'],
            default => ['label' => 'Peserta PKL', 'variant' => 'neutral'],
        },
        'active' => $value
            ? ['label' => 'Aktif', 'variant' => 'success']
            : ['label' => 'Nonaktif', 'variant' => 'neutral'],
        default => ['label' => (string) $value, 'variant' => 'neutral'],
    };
@endphp

<x-badge :variant="$resolved['variant']" :label="$resolved['label']" {{ $attributes }} />

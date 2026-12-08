@extends('layouts.admin')

@section('title', 'Dashboard Aktivitas')
@section('page-title', 'Dashboard aktivitas')
@section('page-subtitle', 'Pantau aktivitas terbaru peserta PKL, Admin Instansi, dan Super Admin.')

@section('page-actions')
    <x-button variant="tertiary" :href="route('superadmin.audit-log.index')">
        Buka audit log lengkap
    </x-button>
@endsection

@section('content')
<div class="space-y-6">
    <div class="grid gap-px rounded-none border border-hairline bg-hairline sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-none bg-canvas p-5">
            <p class="type-body-sm font-semibold text-ink-muted">Aktivitas hari ini</p>
            <p class="mt-2 type-headline text-ink tabular-nums">{{ $summary['hari_ini'] }}</p>
        </div>
        <div class="rounded-none bg-canvas p-5">
            <p class="type-body-sm font-semibold text-ink-muted">Aktivitas peserta</p>
            <p class="mt-2 type-headline text-ink tabular-nums">{{ $summary['aktivitas_peserta'] }}</p>
        </div>
        <div class="rounded-none bg-canvas p-5">
            <p class="type-body-sm font-semibold text-ink-muted">Aktivitas Admin Instansi</p>
            <p class="mt-2 type-headline text-ink tabular-nums">{{ $summary['aktivitas_admin_instansi'] }}</p>
        </div>
        <div class="rounded-none bg-canvas p-5">
            <p class="type-body-sm font-semibold text-ink-muted">Aktivitas Super Admin</p>
            <p class="mt-2 type-headline text-ink tabular-nums">{{ $summary['aktivitas_super_admin'] }}</p>
        </div>
    </div>

    {{-- Tab Filter Peran --}}
    <div class="flex flex-wrap border-b border-hairline bg-canvas" role="navigation" aria-label="Saring aktivitas berdasarkan peran">
        <a href="{{ route('superadmin.aktivitas.index') }}" class="flex min-h-12 items-center px-5 type-body-sm transition rounded-none border-b-2 {{ $role === '' ? 'border-primary font-semibold text-ink' : 'border-transparent text-ink-muted hover:bg-surface-1 hover:text-ink' }}">
            Semua peran
        </a>
        <a href="{{ route('superadmin.aktivitas.index', ['role' => 'peserta']) }}" class="flex min-h-12 items-center px-5 type-body-sm transition rounded-none border-b-2 {{ $role === 'peserta' ? 'border-primary font-semibold text-ink' : 'border-transparent text-ink-muted hover:bg-surface-1 hover:text-ink' }}">
            Peserta PKL
        </a>
        <a href="{{ route('superadmin.aktivitas.index', ['role' => 'admin_instansi']) }}" class="flex min-h-12 items-center px-5 type-body-sm transition rounded-none border-b-2 {{ $role === 'admin_instansi' ? 'border-primary font-semibold text-ink' : 'border-transparent text-ink-muted hover:bg-surface-1 hover:text-ink' }}">
            Admin Instansi
        </a>
        <a href="{{ route('superadmin.aktivitas.index', ['role' => 'super_admin']) }}" class="flex min-h-12 items-center px-5 type-body-sm transition rounded-none border-b-2 {{ $role === 'super_admin' ? 'border-primary font-semibold text-ink' : 'border-transparent text-ink-muted hover:bg-surface-1 hover:text-ink' }}">
            Super Admin
        </a>
    </div>

    <x-table caption="Daftar aktivitas terbaru peserta PKL, Admin Instansi, dan Super Admin" caption-id="aktivitas-table-caption">
        <x-slot:head>
            <tr>
                <th>Waktu</th>
                <th>Pengguna dan peran</th>
                <th>Aksi</th>
                <th>Deskripsi aktivitas</th>
                <th>Alamat IP</th>
            </tr>
        </x-slot:head>

        @forelse ($activities as $activity)
            <tr>
                <th scope="row" class="type-body-sm font-normal text-ink whitespace-nowrap tabular-nums">
                    {{ $activity->created_at?->locale('id')->translatedFormat('d F Y') }}, {{ $activity->created_at?->format('H.i') }} WITA
                </th>
                <td>
                    <div class="font-semibold text-ink">{{ $activity->actor_name }}</div>
                    <div class="mt-1"><x-status-badge type="role" :value="$activity->actor_role" /></div>
                </td>
                <td>
                    <span class="inline-block rounded-none border border-hairline bg-surface-1 px-2 py-0.5 type-body-sm text-ink tabular-nums">{{ $activity->action }}</span>
                </td>
                <td class="type-body-sm text-ink">
                    {{ $activity->description }}
                </td>
                <td class="type-body-sm text-ink-muted tabular-nums whitespace-nowrap">
                    {{ $activity->ip_address ?: '-' }}
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="5" class="py-8 text-center type-body-sm text-ink-muted">
                    Belum ada aktivitas yang terekam untuk kategori peran ini.
                </td>
            </tr>
        @endforelse
    </x-table>

    <div>
        {{ $activities->links() }}
    </div>
</div>
@endsection

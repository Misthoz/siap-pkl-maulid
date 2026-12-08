@extends('layouts.admin')

@section('title', 'Audit Log Sistem')
@section('page-title', 'Audit log')
@section('page-subtitle', 'Rekaman kronologis aktivitas pengguna (peserta), Admin Instansi, dan Super Admin.')

@section('content')
<div class="space-y-6">
    <search>
        <form action="{{ route('superadmin.audit-log.index') }}" method="GET" class="rounded-none border border-hairline bg-canvas p-5">
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
                <div>
                    <label for="q" class="block type-body-emphasis text-ink">Kata kunci</label>
                    <input id="q" name="q" type="search" value="{{ $search }}" placeholder="Nama aktor atau deskripsi" autocorrect="off" autocapitalize="none" spellcheck="false" class="field-input mt-1.5">
                </div>
                <div>
                    <label for="actor_role" class="block type-body-emphasis text-ink">Peran aktor</label>
                    <select id="actor_role" name="actor_role" class="field-input mt-1.5">
                        <option value="">Semua peran</option>
                        <option value="peserta" @selected($actorRole === 'peserta')>Peserta PKL</option>
                        <option value="admin_instansi" @selected($actorRole === 'admin_instansi')>Admin Instansi</option>
                        <option value="super_admin" @selected($actorRole === 'super_admin')>Super Admin</option>
                    </select>
                </div>
                <div>
                    <label for="action" class="block type-body-emphasis text-ink">Jenis aksi</label>
                    <select id="action" name="action" class="field-input mt-1.5">
                        <option value="">Semua aksi</option>
                        @foreach ($availableActions as $act)
                            <option value="{{ $act }}" @selected($action === $act)>{{ $act }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="tanggal_dari" class="block type-body-emphasis text-ink">Dari tanggal</label>
                    <input id="tanggal_dari" name="tanggal_dari" type="date" value="{{ $tanggalDari }}" class="field-input mt-1.5">
                </div>
                <div>
                    <label for="tanggal_sampai" class="block type-body-emphasis text-ink">Sampai tanggal</label>
                    <input id="tanggal_sampai" name="tanggal_sampai" type="date" value="{{ $tanggalSampai }}" class="field-input mt-1.5">
                </div>
            </div>
            <div class="mt-4 flex flex-wrap justify-end gap-2">
                <x-button variant="tertiary" size="sm" :href="route('superadmin.audit-log.index')">Atur ulang</x-button>
                <x-button type="submit" variant="primary" size="sm">Terapkan</x-button>
            </div>
        </form>
    </search>

    <x-table :caption="'Log aktivitas pengguna dan admin ('.$logs->total().' entri)'" caption-id="audit-caption">
        <x-slot:head>
            <tr>
                <th>Waktu</th>
                <th>Aktor dan peran</th>
                <th>Aksi</th>
                <th>Deskripsi aktivitas</th>
                <th>Alamat IP</th>
            </tr>
        </x-slot:head>

        @forelse ($logs as $log)
            <tr>
                <th scope="row" class="type-body-sm font-normal text-ink whitespace-nowrap tabular-nums">
                    {{ $log->created_at?->locale('id')->translatedFormat('d F Y') }}, {{ $log->created_at?->format('H.i') }} WITA
                </th>
                <td>
                    <div class="font-semibold text-ink">{{ $log->actor_name }}</div>
                    <div class="mt-1"><x-status-badge type="role" :value="$log->actor_role" /></div>
                </td>
                <td>
                    <span class="inline-block rounded-none border border-hairline bg-surface-1 px-2 py-0.5 type-body-sm text-ink tabular-nums">{{ $log->action }}</span>
                </td>
                <td class="type-body-sm text-ink">
                    {{ $log->description }}
                </td>
                <td class="type-body-sm text-ink-muted tabular-nums whitespace-nowrap">
                    {{ $log->ip_address ?: '-' }}
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="5" class="py-8 text-center type-body-sm text-ink-muted">
                    Belum ada log aktivitas yang sesuai dengan saringan. Atur ulang saringan untuk melihat seluruh catatan.
                </td>
            </tr>
        @endforelse
    </x-table>

    <div>
        {{ $logs->links() }}
    </div>
</div>
@endsection

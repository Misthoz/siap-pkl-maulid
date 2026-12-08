@extends('layouts.admin')

@section('title', 'Kelola Akun Admin')
@section('page-title', 'Kelola akun admin')
@section('page-subtitle', 'Buat dan kelola akun internal Admin Instansi dan Super Admin dengan username serta password terenkripsi.')

@section('page-actions')
    <x-button variant="tertiary" :href="route('superadmin.akun.riwayat')">
        Riwayat akun admin
    </x-button>
    <x-button variant="primary" :href="route('superadmin.akun.create')">
        Buat akun admin
    </x-button>
@endsection

@section('content')
<div class="space-y-6">
    <search>
        <form action="{{ route('superadmin.akun.index') }}" method="GET" class="flex flex-wrap items-end gap-4 rounded-none border border-hairline bg-canvas p-5">
            <div class="w-full sm:w-64">
                <label for="q" class="block type-body-emphasis text-ink">Cari nama atau username</label>
                <input id="q" name="q" type="search" value="{{ $search }}" placeholder="Ketik nama atau username" autocorrect="off" autocapitalize="none" spellcheck="false" class="field-input mt-1.5">
            </div>
            <div class="w-full sm:w-48">
                <label for="role" class="block type-body-emphasis text-ink">Peran</label>
                <select id="role" name="role" class="field-input mt-1.5">
                    <option value="">Semua peran</option>
                    <option value="admin_instansi" @selected($roleFilter === 'admin_instansi')>Admin Instansi</option>
                    <option value="super_admin" @selected($roleFilter === 'super_admin')>Super Admin</option>
                </select>
            </div>
            <x-button type="submit" variant="secondary" size="sm">
                Cari akun
            </x-button>
        </form>
    </search>

    <x-table caption="Daftar akun internal Admin Instansi dan Super Admin" caption-id="akun-caption">
        <x-slot:head>
            <tr>
                <th>Nama lengkap</th>
                <th>Username</th>
                <th>Peran</th>
                <th>Status</th>
                <th>Dibuat oleh</th>
                <th class="action-col">Aksi</th>
            </tr>
        </x-slot:head>

        @forelse ($admins as $admin)
            <tr>
                <th scope="row" class="font-semibold text-ink">
                    {{ $admin->name }}
                    @if ($admin->email)
                        <div class="type-body-sm font-normal text-ink-muted">{{ $admin->email }}</div>
                    @endif
                </th>
                <td class="text-ink">{{ $admin->username }}</td>
                <td><x-status-badge type="role" :value="$admin->role" /></td>
                <td><x-status-badge type="active" :value="$admin->is_active" /></td>
                <td class="type-body-sm text-ink-muted">{{ $admin->creator?->name ?? 'Sistem seeder' }}</td>
                <td class="action-col">
                    <x-button variant="tertiary" size="sm" :href="route('superadmin.akun.edit', $admin)">
                        Ubah data
                    </x-button>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="6" class="py-8 text-center type-body-sm text-ink-muted">
                    Belum ada akun admin yang sesuai pencarian. Tambahkan akun baru atau ubah kata kunci pencarian.
                </td>
            </tr>
        @endforelse
    </x-table>

    <div>
        {{ $admins->links() }}
    </div>
</div>
@endsection

@extends('layouts.admin')

@section('title', 'Pengaturan Hak Akses')
@section('page-title', 'Hak akses akun admin')
@section('page-subtitle', 'Ubah peran antara Admin Instansi dan Super Admin serta status aktif akun internal Disperkim.')

@section('content')
<div class="space-y-6">
    <x-table caption="Daftar hak akses akun internal" caption-id="hak-akses-caption">
        <x-slot:head>
            <tr>
                <th>Nama dan username</th>
                <th>Peran saat ini</th>
                <th>Status</th>
                <th class="action-col">Ubah peran dan status</th>
            </tr>
        </x-slot:head>

        @foreach ($admins as $admin)
            <tr>
                <th scope="row">
                    <div class="font-semibold text-ink">{{ $admin->name }}</div>
                    <div class="type-body-sm font-normal text-ink-muted">{{ '@'.$admin->username }}</div>
                </th>
                <td>
                    <x-status-badge type="role" :value="$admin->role" />
                </td>
                <td>
                    <x-status-badge type="active" :value="$admin->is_active" />
                </td>
                <td class="action-col">
                    <form
                        action="{{ route('superadmin.hak-akses.update', $admin) }}"
                        method="POST"
                        data-confirm-title="Konfirmasi perubahan hak akses"
                        data-confirm-message="Ubah peran dan status akun {{ $admin->username }}?"
                        data-confirm-action="Simpan hak akses"
                        class="inline-flex flex-wrap items-center justify-end gap-3"
                    >
                        @csrf
                        @method('PATCH')
                        <label for="role_{{ $admin->id }}" class="visually-hidden">Peran {{ $admin->username }}</label>
                        <select id="role_{{ $admin->id }}" name="role" class="field-input w-44">
                            <option value="admin_instansi" @selected($admin->role === 'admin_instansi')>Admin Instansi</option>
                            <option value="super_admin" @selected($admin->role === 'super_admin')>Super Admin</option>
                        </select>

                        <label class="inline-flex items-center gap-2 type-body-sm font-semibold text-ink cursor-pointer">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" name="is_active" value="1" @checked($admin->is_active) class="field-check">
                            <span>Aktif</span>
                        </label>

                        <x-button type="submit" variant="secondary" size="sm">
                            Simpan hak akses
                        </x-button>
                    </form>
                </td>
            </tr>
        @endforeach
    </x-table>
</div>
@endsection

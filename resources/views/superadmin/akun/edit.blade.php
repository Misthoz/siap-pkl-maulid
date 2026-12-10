@extends('layouts.admin')

@section('title', 'Edit Akun '.$user->username)

@section('breadcrumb')
    <a href="{{ route('superadmin.akun.index') }}" class="text-primary hover:underline">Kelola akun admin</a>
    <span aria-hidden="true">/</span>
    <span>{{ $user->username }}</span>
@endsection

@section('page-title', 'Edit akun admin')
@section('page-subtitle', 'Perbarui profil, peran, status aktif, atau atur ulang password untuk akun '.$user->username.'.')

@section('content')
@php
    $isSelf = $user->id === auth()->id();
@endphp
<div class="max-w-[640px]">
    <form action="{{ route('superadmin.akun.update', $user) }}" method="POST" class="space-y-6">
        @csrf
        @method('PUT')

        <x-input
            id="name"
            name="name"
            label="Nama lengkap petugas"
            :value="$user->name"
            error="Masukkan nama lengkap petugas."
            required
        />

        <x-input
            id="username"
            name="username"
            label="Username masuk"
            :value="$user->username"
            error="Username minimal 4 karakter dan belum dipakai akun lain."
            required
            minlength="4"
            autocorrect="off"
            autocapitalize="none"
            spellcheck="false"
        />

        <x-input
            id="email"
            name="email"
            type="email"
            label="Email (opsional)"
            :value="$user->email"
            error="Masukkan format email yang valid."
        />

        <div>
            <span class="block type-body-emphasis text-ink">
                Peran akun <span class="font-normal text-ink-muted">(wajib)</span>
            </span>
            <div class="mt-2.5 flex flex-wrap gap-6">
                <label class="inline-flex items-center gap-3 type-body text-ink cursor-pointer">
                    <input type="radio" name="role" value="admin_instansi" @checked(old('role', $user->role) === 'admin_instansi') required class="field-check">
                    <span>Admin Instansi</span>
                </label>
                <label class="inline-flex items-center gap-3 type-body text-ink cursor-pointer">
                    <input type="radio" name="role" value="super_admin" @checked(old('role', $user->role) === 'super_admin') required class="field-check">
                    <span>Super Admin</span>
                </label>
            </div>
        </div>

        @if ($isSelf)
            <div class="rounded-none border border-hairline bg-surface-1 p-4 space-y-3">
                <div class="space-y-1">
                    <p class="type-body-emphasis text-ink">Password akun Anda</p>
                    <p class="type-body-sm text-ink-muted">
                        Demi keamanan, perubahan password akun yang sedang Anda gunakan wajib memverifikasi password saat ini di halaman khusus.
                    </p>
                </div>
                <div>
                    <x-button variant="secondary" size="sm" :href="route('admin.password.edit')">
                        Ubah password saya
                    </x-button>
                </div>
            </div>
        @else
            <div>
                <div class="flex items-center justify-between gap-2">
                    <label for="password" class="block type-body-emphasis text-ink">
                        Password baru <span class="font-normal text-ink-muted">(opsional)</span>
                    </label>
                    <button type="button" data-toggle-password="password" aria-pressed="false" aria-label="Tampilkan password baru" class="type-body-sm font-semibold text-primary hover:underline cursor-pointer">
                        <span data-toggle-label>Lihat</span>
                    </button>
                </div>
                <span class="mt-1 block type-body-sm text-ink-muted">Kosongkan jika Anda tidak ingin mengubah password.</span>
                <input id="password" name="password" type="password" minlength="8" autocomplete="new-password" class="field-input mt-1.5">
            </div>

            <div>
                <label for="password_confirmation" class="block type-body-emphasis text-ink">
                    Konfirmasi password baru <span class="font-normal text-ink-muted">(opsional)</span>
                </label>
                <span class="mt-1 block type-body-sm text-ink-muted">Isi hanya jika Anda mengubah password.</span>
                <input id="password_confirmation" name="password_confirmation" type="password" minlength="8" autocomplete="new-password" class="field-input mt-1.5">
            </div>
        @endif

        <div class="flex items-center gap-3">
            <input id="is_active" name="is_active" type="checkbox" value="1" @checked(old('is_active', $user->is_active)) class="field-check">
            <label for="is_active" class="type-body text-ink cursor-pointer">Akun aktif</label>
        </div>

        <div class="flex flex-wrap justify-end gap-3 border-t border-hairline pt-6">
            <x-button variant="tertiary" :href="route('superadmin.akun.index')">
                Batal
            </x-button>
            <x-button type="submit" variant="primary">
                Simpan perubahan
            </x-button>
        </div>
    </form>
</div>
@endsection

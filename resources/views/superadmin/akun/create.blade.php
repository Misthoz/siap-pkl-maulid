@extends('layouts.admin')

@section('title', 'Buat Akun Admin')

@section('breadcrumb')
    <a href="{{ route('superadmin.akun.index') }}" class="text-primary hover:underline">Kelola akun admin</a>
    <span aria-hidden="true">/</span>
    <span>Buat akun admin</span>
@endsection

@section('page-title', 'Buat akun admin internal')
@section('page-subtitle', 'Buat akun baru untuk Admin Instansi atau Super Admin dengan password terenkripsi.')

@section('content')
<div class="max-w-[640px]">
    <form action="{{ route('superadmin.akun.store') }}" method="POST" class="space-y-6">
        @csrf

        <x-input
            id="name"
            name="name"
            label="Nama lengkap petugas"
            error="Masukkan nama lengkap petugas."
            required
            autocomplete="name"
        />

        <x-input
            id="username"
            name="username"
            label="Username masuk"
            hint="Minimal 4 karakter berupa huruf, angka, tanda hubung (-), atau garis bawah (_)."
            error="Username minimal 4 karakter dan belum terdaftar."
            required
            minlength="4"
            autocomplete="off"
            autocorrect="off"
            autocapitalize="none"
            spellcheck="false"
        />

        <x-input
            id="email"
            name="email"
            type="email"
            label="Email (opsional)"
            hint="Tidak digunakan untuk masuk melalui Google."
            error="Masukkan format email yang valid."
            autocomplete="email"
        />

        <div>
            <span class="block type-body-emphasis text-ink">
                Peran akun (hak akses) <span class="font-normal text-ink-muted">(wajib)</span>
            </span>
            <div class="mt-2.5 space-y-2.5">
                <label class="flex items-start gap-3 rounded-none border border-hairline bg-surface-1 p-4 cursor-pointer has-[:checked]:border-primary has-[:checked]:bg-primary-tint">
                    <input type="radio" name="role" value="admin_instansi" @checked(old('role', 'admin_instansi') === 'admin_instansi') required class="field-check mt-0.5">
                    <span>
                        <span class="block type-body font-semibold text-ink">Admin Instansi</span>
                        <span class="block type-body-sm text-ink-muted">Verifikasi berkas, penerimaan, pemindahan bidang, dan pengaturan kuota.</span>
                    </span>
                </label>
                <label class="flex items-start gap-3 rounded-none border border-hairline bg-surface-1 p-4 cursor-pointer has-[:checked]:border-primary has-[:checked]:bg-primary-tint">
                    <input type="radio" name="role" value="super_admin" @checked(old('role') === 'super_admin') required class="field-check mt-0.5">
                    <span>
                        <span class="block type-body font-semibold text-ink">Super Admin</span>
                        <span class="block type-body-sm text-ink-muted">Seluruh fitur Admin Instansi serta pengelolaan bidang, akun, audit, dan laporan.</span>
                    </span>
                </label>
            </div>
        </div>

        <div>
            <div class="flex items-center justify-between gap-2">
                <label for="password" class="block type-body-emphasis text-ink">
                    Password <span class="font-normal text-ink-muted">(wajib)</span>
                </label>
                <button type="button" data-toggle-password="password" aria-pressed="false" aria-label="Tampilkan password" class="type-body-sm font-semibold text-primary hover:underline cursor-pointer">
                    <span data-toggle-label>Lihat</span>
                </button>
            </div>
            <span class="mt-1 block type-body-sm text-ink-muted">Minimal 8 karakter.</span>
            <input id="password" name="password" type="password" required minlength="8" autocomplete="new-password" data-error="akun-pass-error" class="field-input mt-1.5">
            <div id="akun-pass-error" class="field-error-msg">
                <svg aria-hidden="true" class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                </svg>
                <span>Password minimal 8 karakter.</span>
            </div>
        </div>

        <div>
            <div class="flex items-center justify-between gap-2">
                <label for="password_confirmation" class="block type-body-emphasis text-ink">
                    Konfirmasi password <span class="font-normal text-ink-muted">(wajib)</span>
                </label>
                <button type="button" data-toggle-password="password_confirmation" aria-pressed="false" aria-label="Tampilkan konfirmasi password" class="type-body-sm font-semibold text-primary hover:underline cursor-pointer">
                    <span data-toggle-label>Lihat</span>
                </button>
            </div>
            <span class="mt-1 block type-body-sm text-ink-muted">Ulangi password yang sama persis.</span>
            <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8" autocomplete="new-password" data-error="akun-pass-confirm-error" class="field-input mt-1.5">
            <div id="akun-pass-confirm-error" class="field-error-msg">
                <svg aria-hidden="true" class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                </svg>
                <span>Konfirmasi password harus diisi minimal 8 karakter.</span>
            </div>
        </div>

        <div class="flex items-center gap-3">
            <input id="is_active" name="is_active" type="checkbox" value="1" @checked(old('is_active', true)) class="field-check">
            <label for="is_active" class="type-body text-ink cursor-pointer">Aktifkan akun segera setelah dibuat</label>
        </div>

        <div class="flex flex-wrap justify-end gap-3 border-t border-hairline pt-6">
            <x-button variant="tertiary" :href="route('superadmin.akun.index')">
                Batal
            </x-button>
            <x-button type="submit" variant="primary">
                Buat akun admin
            </x-button>
        </div>
    </form>
</div>
@endsection

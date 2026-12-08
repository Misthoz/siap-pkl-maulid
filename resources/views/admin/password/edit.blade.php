@extends('layouts.admin')

@section('title', 'Ubah Password Akun')
@section('page-title', 'Ubah password akun')
@section('page-subtitle', 'Perbarui password akun internal Anda secara berkala. Perubahan password akan mengakhiri sesi di perangkat lain.')

@section('content')
<div class="max-w-[640px]">
    <form action="{{ route('admin.password.update') }}" method="POST" class="space-y-6">
        @csrf
        @method('PUT')

        <div>
            <div class="flex items-center justify-between gap-2">
                <label for="current_password" class="block type-body-emphasis text-ink">
                    Password saat ini <span class="font-normal text-ink-muted">(wajib)</span>
                </label>
                <button type="button" data-toggle-password="current_password" aria-pressed="false" aria-label="Tampilkan password saat ini" class="type-body-sm font-semibold text-primary hover:underline cursor-pointer">
                    <span data-toggle-label>Lihat</span>
                </button>
            </div>
            <input
                id="current_password"
                name="current_password"
                type="password"
                required
                autocomplete="current-password"
                data-error="current-password-error"
                class="field-input mt-1.5"
                @if ($errors->has('current_password')) aria-invalid="true" @endif
            >
            <div id="current-password-error" class="field-error-msg">
                <svg aria-hidden="true" class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                </svg>
                <span>{{ $errors->first('current_password') ?: 'Masukkan password Anda saat ini.' }}</span>
            </div>
        </div>

        <div>
            <div class="flex items-center justify-between gap-2">
                <label for="password" class="block type-body-emphasis text-ink">
                    Password baru <span class="font-normal text-ink-muted">(wajib)</span>
                </label>
                <button type="button" data-toggle-password="password" aria-pressed="false" aria-label="Tampilkan password baru" class="type-body-sm font-semibold text-primary hover:underline cursor-pointer">
                    <span data-toggle-label>Lihat</span>
                </button>
            </div>
            <span id="new-password-hint" class="mt-1 block type-body-sm text-ink-muted">
                Minimal 8 karakter dengan kombinasi huruf besar, huruf kecil, dan angka.
            </span>
            <input
                id="password"
                name="password"
                type="password"
                required
                minlength="8"
                autocomplete="new-password"
                aria-describedby="new-password-hint"
                data-error="new-password-error"
                class="field-input mt-1.5"
                @if ($errors->has('password')) aria-invalid="true" @endif
            >
            <div id="new-password-error" class="field-error-msg">
                <svg aria-hidden="true" class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                </svg>
                <span>{{ $errors->first('password') ?: 'Password baru minimal 8 karakter dan memenuhi kombinasi.' }}</span>
            </div>
        </div>

        <div>
            <div class="flex items-center justify-between gap-2">
                <label for="password_confirmation" class="block type-body-emphasis text-ink">
                    Konfirmasi password baru <span class="font-normal text-ink-muted">(wajib)</span>
                </label>
                <button type="button" data-toggle-password="password_confirmation" aria-pressed="false" aria-label="Tampilkan konfirmasi password baru" class="type-body-sm font-semibold text-primary hover:underline cursor-pointer">
                    <span data-toggle-label>Lihat</span>
                </button>
            </div>
            <input
                id="password_confirmation"
                name="password_confirmation"
                type="password"
                required
                minlength="8"
                autocomplete="new-password"
                data-error="confirm-password-error"
                class="field-input mt-1.5"
            >
            <div id="confirm-password-error" class="field-error-msg">
                <svg aria-hidden="true" class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                </svg>
                <span>Ulangi password baru yang sama persis.</span>
            </div>
        </div>

        <div class="flex flex-wrap justify-end gap-3 border-t border-hairline pt-6">
            <x-button variant="tertiary" :href="route('admin.dashboard')">
                Batal
            </x-button>
            <x-button type="submit" variant="primary">
                Simpan password baru
            </x-button>
        </div>
    </form>
</div>
@endsection

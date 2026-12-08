@extends('layouts.app')

@section('title', 'Masuk Internal Admin')

@section('content')
<div class="mx-auto max-w-[440px] py-8">
    <div class="rounded-none border border-hairline bg-canvas p-6 sm:p-8 space-y-6">
        <div class="space-y-2">
            <p class="type-body-sm text-ink-muted">Masuk internal petugas</p>
            <h1 class="type-display-md text-ink">
                Portal Admin Instansi dan Super Admin
            </h1>
            <p class="type-body text-ink-muted">
                Khusus Admin Instansi dan Super Admin. Masuk menggunakan username dan password akun internal yang terdaftar.
            </p>
        </div>

        @auth
            @if (auth()->user()->isPeserta())
                <x-alert type="warning" title="Anda sedang aktif sebagai Peserta PKL">
                    Anda sedang masuk sebagai <strong>{{ auth()->user()->name }}</strong>. Jika Anda masuk melalui formulir ini, sesi Anda akan beralih ke akun admin.
                </x-alert>
            @endif
        @endauth

        <form action="{{ route('admin.login.store') }}" method="POST" class="space-y-6" aria-labelledby="admin-login-heading">
            @csrf
            <h2 id="admin-login-heading" class="visually-hidden">Formulir Masuk Internal Admin</h2>

            <x-input
                id="username"
                name="username"
                label="Username Internal"
                hint="Masukkan username internal tanpa spasi, bukan alamat email Google."
                error="Masukkan username internal Anda."
                required
                autocomplete="username"
                autocorrect="off"
                autocapitalize="none"
                spellcheck="false"
                enterkeyhint="next"
            />

            <div>
                <div class="flex items-center justify-between gap-2">
                    <label for="password" class="block type-body-emphasis text-ink">
                        Password <span class="font-normal text-ink-muted">(wajib)</span>
                    </label>
                    <button
                        type="button"
                        data-toggle-password="password"
                        aria-pressed="false"
                        aria-label="Tampilkan password"
                        class="-mr-2 inline-flex min-h-11 items-center justify-center px-2 type-body-sm font-semibold text-primary hover:underline cursor-pointer"
                    >
                        <span data-toggle-label>Lihat</span>
                    </button>
                </div>
                <input
                    id="password"
                    name="password"
                    type="password"
                    required
                    autocomplete="current-password"
                    enterkeyhint="done"
                    data-error="password-error"
                    class="field-input mt-1.5"
                >
                <div id="password-error" class="field-error-msg">
                    <svg aria-hidden="true" class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                    </svg>
                    <span>Masukkan password akun internal Anda.</span>
                </div>
            </div>

            <x-button type="submit" variant="primary" class="w-full justify-center">
                Masuk
            </x-button>
        </form>
    </div>
</div>
@endsection

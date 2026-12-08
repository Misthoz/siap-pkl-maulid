@extends('layouts.app')

@section('title', 'Masuk Peserta PKL')

@section('content')
<div class="mx-auto max-w-[440px] py-8">
    <div class="rounded-none border border-hairline bg-canvas p-6 sm:p-8 space-y-6">
        <div class="space-y-2">
            <p class="type-body-sm text-ink-muted">Portal peserta PKL</p>
            <h1 class="type-display-md text-ink">
                Masuk untuk mendaftar PKL
            </h1>
            <p class="type-body text-ink-muted">
                Masuk dengan akun Google aktif untuk mengajukan pendaftaran PKL atau memantau status pengajuan Anda.
            </p>
        </div>

        @auth
            @if (auth()->user()->isAdmin())
                <x-alert type="warning" title="Anda masuk sebagai petugas instansi">
                    Saat ini Anda aktif sebagai <strong>{{ auth()->user()->roleLabel() }}</strong>. Masuk menggunakan Google hanya diperuntukkan bagi akun Peserta PKL.
                    <div class="mt-2">
                        <a href="{{ route('admin.dashboard') }}" class="font-semibold underline">Kembali ke dashboard admin</a>
                    </div>
                </x-alert>
            @endif
        @endauth

        @if (!$googleConfigured)
            <x-alert type="warning" title="Konfigurasi Google OAuth belum diisi">
                Variabel <code>GOOGLE_CLIENT_ID</code> dan <code>GOOGLE_CLIENT_SECRET</code> pada berkas <code>.env</code> belum terisi. Lengkapi kredensial Google OAuth agar pengalihan ke akun Google aktif.
            </x-alert>
        @endif

        <div class="space-y-4">
            <a
                href="{{ route('auth.google.redirect') }}"
                class="btn btn-primary w-full justify-center rounded-none"
            >
                <svg aria-hidden="true" class="h-5 w-5 shrink-0" viewBox="0 0 24 24">
                    <path fill="currentColor" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17Z"/>
                    <path fill="currentColor" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.05c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.11-6.72-4.96H1.29v3.14C3.26 21.3 7.31 24 12 24Z"/>
                    <path fill="currentColor" d="M5.28 14.24c-.24-.72-.38-1.49-.38-2.24s.14-1.52.38-2.24V6.62H1.29C.47 8.24 0 10.06 0 12s.47 3.76 1.29 5.38l3.99-3.14Z"/>
                    <path fill="currentColor" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.31 0 3.26 2.7 1.29 6.62l3.99 3.14c.95-2.85 3.6-4.96 6.72-4.96Z"/>
                </svg>
                <span>Masuk dengan Google</span>
            </a>

            <div class="rounded-none border-l-[3px] border-primary bg-info-surface p-4 type-body-sm text-ink-muted">
                <p class="type-body-emphasis text-ink">Ketentuan peserta</p>
                <p class="mt-1">
                    Gunakan akun Google pribadi atau institusi yang aktif agar petugas dapat menghubungi Anda terkait perkembangan pengajuan.
                </p>
            </div>
        </div>
    </div>
</div>
@endsection

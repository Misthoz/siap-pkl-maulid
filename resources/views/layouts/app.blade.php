<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'SIAP PKL') — Disperkim Kota Samarinda</title>

    @fonts
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body class="min-h-screen flex flex-col bg-canvas text-ink">
    <a href="#main-content" class="visually-hidden focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:bg-primary focus:px-4 focus:py-2 focus:type-body-sm focus:font-semibold focus:text-canvas">
        Lewati ke konten utama
    </a>

    <header class="site-header sticky top-0 z-30 border-b border-hairline bg-canvas no-print">
        <div class="header-inner mx-auto flex h-16 max-w-[1200px] items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5 text-ink no-underline">
                <svg aria-hidden="true" class="h-6 w-6 shrink-0 text-primary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21" />
                </svg>
                <span class="font-heading text-lg font-bold tracking-[-0.01em] text-ink">SIAP PKL</span>
                <span class="hidden sm:inline border-l border-hairline pl-2.5 type-body-sm text-ink-muted">Disperkim Kota Samarinda</span>
            </a>

            <nav class="site-nav" aria-label="Navigasi Utama">
                <button
                    class="menu-button inline-flex h-16 items-center gap-2 border-l border-hairline px-4 type-body-sm font-semibold text-ink hover:bg-surface-1 cursor-pointer rounded-none"
                    type="button"
                    popovertarget="site-menu"
                    popovertargetaction="toggle"
                    aria-controls="site-menu"
                >
                    <svg aria-hidden="true" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                    </svg>
                    <span>Menu</span>
                </button>

                <ul id="site-menu" class="site-menu" popover="auto">
                    <li>
                        <a
                            href="{{ route('home') }}"
                            @if (request()->routeIs('home')) aria-current="page" @endif
                            class="flex min-h-11 items-center border-b-2 px-3 type-body-sm transition rounded-none {{ request()->routeIs('home') ? 'border-primary font-semibold text-primary bg-primary-tint [.is-wide_&]:bg-transparent' : 'border-transparent text-ink-muted hover:bg-surface-1 hover:text-ink' }}"
                        >
                            Beranda
                        </a>
                    </li>

                    @auth
                        @if (auth()->user()->isPeserta())
                            <li>
                                <a
                                    href="{{ route('peserta.bidang.index') }}"
                                    @if (request()->routeIs('peserta.bidang.*')) aria-current="page" @endif
                                    class="flex min-h-11 items-center border-b-2 px-3 type-body-sm transition rounded-none {{ request()->routeIs('peserta.bidang.*') ? 'border-primary font-semibold text-primary bg-primary-tint [.is-wide_&]:bg-transparent' : 'border-transparent text-ink-muted hover:bg-surface-1 hover:text-ink' }}"
                                >
                                    Bidang PKL
                                </a>
                            </li>
                            <li>
                                <a
                                    href="{{ route('peserta.pengajuan.create') }}"
                                    @if (request()->routeIs('peserta.pengajuan.*')) aria-current="page" @endif
                                    class="flex min-h-11 items-center border-b-2 px-3 type-body-sm transition rounded-none {{ request()->routeIs('peserta.pengajuan.*') ? 'border-primary font-semibold text-primary bg-primary-tint [.is-wide_&]:bg-transparent' : 'border-transparent text-ink-muted hover:bg-surface-1 hover:text-ink' }}"
                                >
                                    Daftar PKL
                                </a>
                            </li>
                            <li>
                                <a
                                    href="{{ route('peserta.riwayat.index') }}"
                                    @if (request()->routeIs('peserta.riwayat.*')) aria-current="page" @endif
                                    class="flex min-h-11 items-center border-b-2 px-3 type-body-sm transition rounded-none {{ request()->routeIs('peserta.riwayat.*') ? 'border-primary font-semibold text-primary bg-primary-tint [.is-wide_&]:bg-transparent' : 'border-transparent text-ink-muted hover:bg-surface-1 hover:text-ink' }}"
                                >
                                    Riwayat pengajuan
                                </a>
                            </li>
                        @elseif (auth()->user()->isAdmin())
                            <li>
                                <a
                                    href="{{ route('admin.dashboard') }}"
                                    class="btn btn-tertiary btn-sm rounded-none"
                                >
                                    Panel administrasi
                                </a>
                            </li>
                        @endif

                        <li class="border-t border-hairline pt-2 mt-1 [.is-wide_&]:border-t-0 [.is-wide_&]:border-l [.is-wide_&]:pt-0 [.is-wide_&]:mt-0 [.is-wide_&]:pl-3 [.is-wide_&]:ml-1 flex items-center justify-between gap-3">
                            <span class="type-body-sm text-ink-muted truncate max-w-[10rem]" title="{{ auth()->user()->name }}">
                                {{ auth()->user()->name }}
                            </span>
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button
                                    type="submit"
                                    class="btn btn-ghost btn-sm text-ink hover:text-primary rounded-none"
                                >
                                    Keluar
                                </button>
                            </form>
                        </li>
                    @else
                        <li>
                            <a
                                href="{{ route('admin.login') }}"
                                @if (request()->routeIs('admin.login')) aria-current="page" @endif
                                class="flex min-h-11 items-center border-b-2 px-3 type-body-sm transition rounded-none {{ request()->routeIs('admin.login') ? 'border-primary font-semibold text-primary bg-primary-tint [.is-wide_&]:bg-transparent' : 'border-transparent text-ink-muted hover:bg-surface-1 hover:text-ink' }}"
                            >
                                Masuk admin
                            </a>
                        </li>
                        <li>
                            <a
                                href="{{ route('login') }}"
                                @if (request()->routeIs('login')) aria-current="page" @endif
                                class="flex min-h-11 items-center border-b-2 px-3 type-body-sm transition rounded-none {{ request()->routeIs('login') ? 'border-primary font-semibold text-primary bg-primary-tint [.is-wide_&]:bg-transparent' : 'border-transparent font-semibold text-ink hover:bg-surface-1' }}"
                            >
                                Masuk peserta
                            </a>
                        </li>
                    @endauth
                </ul>
            </nav>
        </div>
    </header>

    <main id="main-content" class="flex-1 bg-canvas">
        <div class="mx-auto max-w-[1200px] px-4 py-8 sm:px-6 lg:px-8">
            <x-flash-alerts />
            @yield('content')
        </div>
    </main>

    <footer class="surface-navy bg-inverse-canvas text-inverse-ink-muted px-4 py-16 sm:px-8 no-print">
        <div class="mx-auto grid max-w-[1200px] gap-10 md:grid-cols-3">
            <div class="space-y-2">
                <p class="type-subhead text-inverse-ink">SIAP PKL</p>
                <p class="type-body-sm text-inverse-ink-muted">
                    Dinas Perumahan dan Kawasan Permukiman Kota Samarinda
                </p>
                <p class="type-body-sm text-inverse-ink-muted">
                    Sistem Informasi Administrasi dan Pendaftaran Praktik Kerja Lapangan untuk siswa SMK dan mahasiswa.
                </p>
            </div>

            <div class="space-y-3">
                <p class="type-body-emphasis text-inverse-ink">Navigasi</p>
                <ul class="space-y-2 type-body-sm">
                    <li><a href="{{ route('home') }}" class="text-inverse-ink-muted hover:text-inverse-ink hover:underline transition">Beranda</a></li>
                    <li><a href="{{ route('login') }}" class="text-inverse-ink-muted hover:text-inverse-ink hover:underline transition">Portal peserta PKL</a></li>
                    <li><a href="{{ route('admin.login') }}" class="text-inverse-ink-muted hover:text-inverse-ink hover:underline transition">Portal petugas instansi</a></li>
                </ul>
            </div>

            <div class="space-y-2">
                <p class="type-body-emphasis text-inverse-ink">Ketentuan layanan</p>
                <p class="type-body-sm text-inverse-ink-muted">
                    Peserta masuk menggunakan akun Google aktif. Petugas instansi menggunakan akun internal yang terdaftar.
                </p>
            </div>
        </div>
    </footer>

    <x-confirm-dialog />
</body>
</html>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Panel Administrasi') — SIAP PKL Disperkim Samarinda</title>

    @fonts
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body class="min-h-screen bg-canvas text-ink">
    @php
        $user = auth()->user();
        $isSuper = $user?->isSuperAdmin() ?? false;

        $menuGroups = [
            [
                'heading' => 'Administrasi instansi',
                'items' => [
                    [
                        'label' => 'Dashboard admin',
                        'href' => route('admin.dashboard'),
                        'active' => request()->routeIs('admin.dashboard'),
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z" />',
                    ],
                    [
                        'label' => 'Daftar pengajuan',
                        'href' => route('admin.pengajuan.index'),
                        'active' => request()->routeIs('admin.pengajuan.*'),
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />',
                    ],
                    [
                        'label' => 'Kuota bidang',
                        'href' => route('admin.kuota.index'),
                        'active' => request()->routeIs('admin.kuota.*'),
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6a7.5 7.5 0 1 0 7.5 7.5h-7.5V6Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 10.5H21A7.5 7.5 0 0 0 13.5 3v7.5Z" />',
                    ],
                ],
            ],
        ];

        if ($isSuper) {
            $menuGroups[] = [
                'heading' => 'Kontrol super admin',
                'items' => [
                    [
                        'label' => 'Dashboard aktivitas',
                        'href' => route('superadmin.aktivitas.index'),
                        'active' => request()->routeIs('superadmin.aktivitas.*'),
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z" />',
                    ],
                    [
                        'label' => 'Kelola bidang',
                        'href' => route('superadmin.bidang.index'),
                        'active' => request()->routeIs('superadmin.bidang.*'),
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M2.25 21h19.5m-18-18v18m10.5-18v18m6-13.5V21M6.75 6.75h.75m-.75 3h.75m-.75 3h.75m3-6h.75m-.75 3h.75m-.75 3h.75M6.75 21v-3.375c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21" />',
                    ],
                    [
                        'label' => 'Kelola akun admin',
                        'href' => route('superadmin.akun.index'),
                        'active' => request()->routeIs('superadmin.akun.index', 'superadmin.akun.create', 'superadmin.akun.edit'),
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />',
                    ],
                    [
                        'label' => 'Riwayat akun admin',
                        'href' => route('superadmin.akun.riwayat'),
                        'active' => request()->routeIs('superadmin.akun.riwayat'),
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />',
                    ],
                    [
                        'label' => 'Audit log',
                        'href' => route('superadmin.audit-log.index'),
                        'active' => request()->routeIs('superadmin.audit-log.*'),
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M8.25 6.75h12M8.25 12h12m-12 5.25h12M3.75 6.75h.007v.008H3.75V6.75Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0ZM3.75 12h.007v.008H3.75V12Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm-.375 5.25h.007v.008H3.75v-.008Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z" />',
                    ],
                    [
                        'label' => 'Hak akses peran',
                        'href' => route('superadmin.hak-akses.index'),
                        'active' => request()->routeIs('superadmin.hak-akses.*'),
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z" />',
                    ],
                    [
                        'label' => 'Laporan PKL',
                        'href' => route('superadmin.laporan.index'),
                        'active' => request()->routeIs('superadmin.laporan.*'),
                        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />',
                    ],
                ],
            ];
        }
    @endphp

    <a href="#admin-main-content" class="visually-hidden focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:bg-primary focus:px-4 focus:py-2 focus:type-body-sm focus:font-semibold focus:text-canvas">
        Lewati ke konten utama
    </a>

    <div class="min-[1056px]:grid min-[1056px]:grid-cols-[256px_1fr] min-h-screen">
        {{-- Sidebar Kiri Navy (#08254F, lebar 256px) --}}
        <aside class="surface-navy hidden min-[1056px]:sticky min-[1056px]:top-0 min-[1056px]:flex min-[1056px]:h-screen min-[1056px]:flex-col justify-between overflow-y-auto bg-inverse-canvas text-inverse-ink no-print">
            <div>
                <div class="flex h-16 items-center border-b border-inverse-surface-1 px-4">
                    <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5 min-w-0">
                        <svg aria-hidden="true" class="h-6 w-6 shrink-0 text-navy-link" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21" />
                        </svg>
                        <div class="min-w-0">
                            <span class="block font-heading text-lg font-bold tracking-[-0.01em] text-inverse-ink truncate">SIAP PKL</span>
                            <span class="block type-body-sm text-inverse-ink-muted truncate">Disperkim Samarinda</span>
                        </div>
                    </a>
                </div>

                <nav id="admin-sidebar-nav" aria-label="Navigasi Panel Admin" class="py-5 space-y-6">
                    @foreach ($menuGroups as $groupIndex => $group)
                        <div @class(['border-t border-inverse-surface-1 pt-5' => $groupIndex > 0])>
                            <p class="px-4 py-1.5 type-body-sm font-semibold text-inverse-ink-muted">
                                {{ $group['heading'] }}
                            </p>
                            <ul class="mt-1 space-y-0.5">
                                @foreach ($group['items'] as $item)
                                    <li>
                                        <a
                                            href="{{ $item['href'] }}"
                                            @if ($item['active']) aria-current="page" @endif
                                            class="flex min-h-11 items-center gap-3 border-l-[3px] px-4 py-2.5 type-body-sm transition rounded-none {{ $item['active'] ? 'border-navy-accent bg-inverse-surface-1 font-semibold text-inverse-ink' : 'border-transparent text-inverse-ink-muted hover:bg-inverse-surface-1 hover:text-inverse-ink' }}"
                                        >
                                            <svg aria-hidden="true" class="h-5 w-5 shrink-0 {{ $item['active'] ? 'text-navy-accent' : '' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                                {!! $item['icon'] !!}
                                            </svg>
                                            <span>{{ $item['label'] }}</span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach
                </nav>
            </div>

            <div class="border-t border-inverse-surface-1 bg-inverse-surface-1 p-4 space-y-1.5">
                <p class="type-body-emphasis text-inverse-ink truncate">{{ $user?->name }}</p>
                <p class="type-body-sm text-inverse-ink-muted">{{ $user?->roleLabel() }} ({{ '@'.$user?->username }})</p>
                <a href="{{ route('admin.password.edit') }}" class="inline-block type-body-sm font-semibold text-navy-link hover:underline">
                    Ubah password
                </a>
            </div>
        </aside>

        {{-- Mobile Drawer (< 1056px) --}}
        <div id="admin-mobile-drawer" popover="auto" class="surface-navy min-[1056px]:hidden fixed inset-y-0 left-0 m-0 h-dvh w-64 max-w-[85dvw] border-r border-inverse-surface-1 bg-inverse-canvas p-0 text-inverse-ink overflow-y-auto rounded-none no-print">
            <div class="flex h-16 items-center justify-between border-b border-inverse-surface-1 px-4">
                <span class="type-body-emphasis text-inverse-ink">Navigasi panel</span>
                <button type="button" popovertarget="admin-mobile-drawer" popovertargetaction="hide" aria-label="Tutup menu" class="-mr-2 inline-flex h-11 w-11 items-center justify-center rounded-none text-inverse-ink-muted hover:bg-inverse-surface-1 hover:text-inverse-ink cursor-pointer">
                    <svg aria-hidden="true" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="py-4 space-y-5">
                <div class="px-4 pb-3 border-b border-inverse-surface-1 space-y-1.5">
                    <p class="type-body-emphasis text-inverse-ink">{{ $user?->name }}</p>
                    <div><x-status-badge type="role" :value="$user?->role" /></div>
                    <a href="{{ route('admin.password.edit') }}" class="inline-block type-body-sm font-semibold text-navy-link hover:underline">
                        Ubah password
                    </a>
                </div>

                @foreach ($menuGroups as $groupIndex => $group)
                    <div @class(['border-t border-inverse-surface-1 pt-4' => $groupIndex > 0])>
                        <p class="px-4 py-1 type-body-sm font-semibold text-inverse-ink-muted">{{ $group['heading'] }}</p>
                        <ul class="mt-1 space-y-0.5">
                            @foreach ($group['items'] as $item)
                                <li>
                                    <a
                                        href="{{ $item['href'] }}"
                                        @if ($item['active']) aria-current="page" @endif
                                        class="flex min-h-11 items-center gap-3 border-l-[3px] px-4 py-2.5 type-body-sm transition rounded-none {{ $item['active'] ? 'border-navy-accent bg-inverse-surface-1 font-semibold text-inverse-ink' : 'border-transparent text-inverse-ink-muted hover:bg-inverse-surface-1 hover:text-inverse-ink' }}"
                                    >
                                        <svg aria-hidden="true" class="h-5 w-5 shrink-0 {{ $item['active'] ? 'text-navy-accent' : '' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                            {!! $item['icon'] !!}
                                        </svg>
                                        <span>{{ $item['label'] }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Kolom Kanan: Header Atas Putih (64px) + Konten Utama --}}
        <div class="flex min-w-0 flex-col bg-canvas">
            <header class="sticky top-0 z-30 flex h-16 items-center justify-between gap-4 border-b border-hairline bg-canvas px-4 sm:px-6 lg:px-10 no-print">
                <div class="flex items-center gap-3 min-w-0">
                    <button
                        type="button"
                        popovertarget="admin-mobile-drawer"
                        popovertargetaction="toggle"
                        aria-controls="admin-mobile-drawer"
                        aria-label="Buka menu navigasi"
                        class="min-[1056px]:hidden inline-flex h-16 -ml-4 items-center gap-2 border-r border-hairline px-4 type-body-sm font-semibold text-ink hover:bg-surface-1 cursor-pointer rounded-none"
                    >
                        <svg aria-hidden="true" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                        </svg>
                        <span>Menu</span>
                    </button>

                    <a href="{{ route('admin.dashboard') }}" class="min-[1056px]:hidden flex items-center gap-2 truncate">
                        <svg aria-hidden="true" class="h-5 w-5 shrink-0 text-primary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21" />
                        </svg>
                        <span class="font-heading text-base font-bold text-ink">SIAP PKL</span>
                    </a>

                    <p class="hidden min-[1056px]:block type-body-emphasis text-ink truncate">
                        @yield('title', 'Panel administrasi')
                    </p>
                </div>

                <div class="flex items-center gap-3 shrink-0">
                    <div class="hidden md:flex items-center gap-2">
                        <span class="type-body-sm font-semibold text-ink">{{ $user?->name }}</span>
                        <x-status-badge type="role" :value="$user?->role" />
                    </div>

                    <a href="{{ route('home') }}" class="btn btn-ghost btn-sm text-ink-muted hover:text-ink rounded-none">
                        Beranda
                    </a>

                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-ghost btn-sm text-ink hover:text-primary rounded-none">
                            Keluar
                        </button>
                    </form>
                </div>
            </header>

            <main id="admin-main-content" class="flex-1 min-w-0 bg-canvas px-4 py-6 sm:px-6 lg:px-10 print-container">
                @hasSection('breadcrumb')
                    <div class="mb-2 type-caption text-ink-muted no-print">
                        @yield('breadcrumb')
                    </div>
                @endif

                <div class="mb-6 flex flex-wrap items-center justify-between gap-4 border-b border-hairline pb-5 no-print">
                    <div class="min-w-0">
                        <h1 class="type-headline text-ink">@yield('page-title', 'Panel Administrasi')</h1>
                        @hasSection('page-subtitle')
                            <p class="mt-1 type-body-sm text-ink-muted">@yield('page-subtitle')</p>
                        @endif
                    </div>
                    @hasSection('page-actions')
                        <div class="flex flex-wrap items-center gap-2">
                            @yield('page-actions')
                        </div>
                    @endif
                </div>

                <x-flash-alerts />
                @yield('content')
            </main>
        </div>
    </div>

    <x-confirm-dialog />
</body>
</html>

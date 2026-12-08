@extends('layouts.app')

@section('title', 'Sistem Informasi Administrasi dan Pendaftaran PKL')

@section('content')
<div class="space-y-10">
    {{-- Hero dua kolom di latar #F5FAFE dengan border 1px --}}
    <section class="rounded-none border border-hairline bg-info-surface p-6 sm:p-8 lg:p-10">
        <div class="grid gap-8 lg:grid-cols-[1.3fr_1fr] lg:items-start">
            <div class="space-y-5">
                <p class="type-body-sm font-semibold text-ink-muted">
                    Dinas Perumahan dan Kawasan Permukiman Kota Samarinda
                </p>
                <h1 class="type-display-md text-ink">
                    Sistem Informasi Administrasi dan Pendaftaran PKL
                </h1>
                <p class="max-w-[70ch] type-body-lg text-ink-muted">
                    Pendaftaran PKL resmi untuk siswa SMK dan mahasiswa di Disperkim Samarinda.
                </p>

                <div class="flex flex-wrap gap-3 pt-2">
                    @auth
                        @if (auth()->user()->isPeserta())
                            <x-button variant="primary" :href="route('peserta.pengajuan.create')">
                                Ajukan pendaftaran PKL
                            </x-button>
                            <x-button variant="tertiary" :href="route('peserta.riwayat.index')">
                                Lihat riwayat pengajuan
                            </x-button>
                        @else
                            <x-button variant="primary" :href="route('admin.dashboard')">
                                Buka dashboard admin
                            </x-button>
                        @endif
                    @else
                        <x-button variant="primary" :href="route('login')">
                            Masuk dengan Google
                        </x-button>
                        <x-button variant="tertiary" :href="route('admin.login')">
                            Portal petugas instansi
                        </x-button>
                    @endauth
                </div>
            </div>

            <div class="rounded-none border border-hairline bg-canvas p-6">
                <h2 class="type-subhead text-ink">Alur pendaftaran PKL</h2>
                <ol class="mt-4 divide-y divide-hairline">
                    <li class="flex items-start gap-4 py-3 first:pt-0">
                        <span class="font-heading text-2xl font-bold leading-none text-primary tabular-nums">1</span>
                        <div class="space-y-0.5">
                            <p class="type-body-emphasis text-ink">Masuk dengan akun Google</p>
                            <p class="type-body-sm text-ink-muted">Masuk menggunakan akun Google aktif khusus peserta PKL.</p>
                        </div>
                    </li>
                    <li class="flex items-start gap-4 py-3">
                        <span class="font-heading text-2xl font-bold leading-none text-primary tabular-nums">2</span>
                        <div class="space-y-0.5">
                            <p class="type-body-emphasis text-ink">Pilih bidang penempatan</p>
                            <p class="type-body-sm text-ink-muted">Tinjau tugas bidang dan sisa kuota peserta yang tersedia.</p>
                        </div>
                    </li>
                    <li class="flex items-start gap-4 py-3">
                        <span class="font-heading text-2xl font-bold leading-none text-primary tabular-nums">3</span>
                        <div class="space-y-0.5">
                            <p class="type-body-emphasis text-ink">Lengkapi data dan jadwal</p>
                            <p class="type-body-sm text-ink-muted">Isi data pendaftar, periode PKL, dan anggota kelompok bila ada.</p>
                        </div>
                    </li>
                    <li class="flex items-start gap-4 py-3">
                        <span class="font-heading text-2xl font-bold leading-none text-primary tabular-nums">4</span>
                        <div class="space-y-0.5">
                            <p class="type-body-emphasis text-ink">Unggah berkas persyaratan</p>
                            <p class="type-body-sm text-ink-muted">Lampirkan Surat Pengantar dan berkas pendukung lalu kirim pengajuan.</p>
                        </div>
                    </li>
                    <li class="flex items-start gap-4 py-3 last:pb-0">
                        <span class="font-heading text-2xl font-bold leading-none text-primary tabular-nums">5</span>
                        <div class="space-y-0.5">
                            <p class="type-body-emphasis text-ink">Pantau hasil verifikasi</p>
                            <p class="type-body-sm text-ink-muted">Periksa status pemeriksaan berkas dan penerimaan di Riwayat Pengajuan.</p>
                        </div>
                    </li>
                </ol>
            </div>
        </div>
    </section>

    {{-- Bidang penempatan: grid 3 kolom desktop, 1 kolom mobile --}}
    <section aria-labelledby="heading-bidang" class="space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-4 border-b border-hairline pb-4">
            <div>
                <h2 id="heading-bidang" class="type-headline text-ink">
                    Bidang penempatan PKL Disperkim Samarinda
                </h2>
                <p class="mt-1 max-w-[70ch] type-body text-ink-muted">
                    Informasi ketersediaan kuota peserta pada masing-masing bidang aktif di Dinas Perumahan dan Kawasan Permukiman Kota Samarinda.
                </p>
            </div>
            @guest
                <a href="{{ route('login') }}" class="type-body-sm font-semibold text-primary hover:underline">
                    Masuk peserta untuk mendaftar
                </a>
            @endguest
        </div>

        <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
            @forelse ($bidangs as $bidang)
                @php
                    $terisi = $bidang->pesertaDiterimaCount();
                    $menunggu = $bidang->pesertaMenungguCount();
                    $sisa = $bidang->sisaKuota();
                    $persen = $bidang->kuota > 0 ? min(100, (int) round(($terisi / $bidang->kuota) * 100)) : 100;
                @endphp
                <article class="flex flex-col justify-between rounded-none border border-hairline bg-canvas p-6">
                    <div class="space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <span class="type-body-sm font-semibold text-ink-muted">
                                {{ $bidang->kode }}
                            </span>
                            @if ($sisa > 0)
                                <x-badge variant="success" :label="'Sisa '.$sisa.' kuota'" />
                            @else
                                <x-badge variant="error" label="Kuota penuh" />
                            @endif
                        </div>

                        <h3 class="type-card-title text-ink">{{ $bidang->nama }}</h3>
                        @if ($bidang->lokasi_ruangan)
                            <p class="type-body-sm text-ink-muted">{{ $bidang->lokasi_ruangan }}</p>
                        @endif
                        <p class="type-body-sm text-ink-muted">{{ $bidang->deskripsi }}</p>
                    </div>

                    <div class="mt-6 border-t border-hairline pt-4 space-y-2.5">
                        <div class="flex items-center justify-between type-body-sm text-ink-muted tabular-nums">
                            <span>Terisi {{ $terisi }} dari {{ $bidang->kuota }}</span>
                            <span>Menunggu: {{ $menunggu }}</span>
                        </div>
                        <div
                            class="h-1.5 w-full rounded-none bg-hairline"
                            role="progressbar"
                            aria-label="Kuota terisi bidang {{ $bidang->nama }}"
                            aria-valuemin="0"
                            aria-valuemax="{{ max(1, (int) $bidang->kuota) }}"
                            aria-valuenow="{{ min((int) $terisi, max(1, (int) $bidang->kuota)) }}"
                            aria-valuetext="Terisi {{ $terisi }} dari {{ $bidang->kuota }}"
                        >
                            <div class="h-full rounded-none {{ $sisa > 0 ? 'bg-primary' : 'bg-error' }}" style="width: {{ $persen }}%"></div>
                        </div>
                    </div>
                </article>
            @empty
                <p class="type-body text-ink-muted md:col-span-2 lg:col-span-3">
                    Belum ada bidang penempatan yang aktif saat ini.
                </p>
            @endforelse
        </div>
    </section>
</div>
@endsection

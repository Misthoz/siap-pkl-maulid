@extends('layouts.admin')

@section('title', 'Dashboard Admin')
@section('page-title', 'Dashboard admin PKL')
@section('page-subtitle', 'Ringkasan jumlah peserta yang sudah dan belum diterima serta distribusi peserta pada setiap bidang.')

@section('page-actions')
    <x-button variant="primary" :href="route('admin.pengajuan.index')">
        Periksa pengajuan masuk
    </x-button>
@endsection

@section('content')
<div class="space-y-8">
    {{-- Ringkasan Penerimaan Peserta --}}
    <section aria-labelledby="ringkasan-peserta-heading" class="space-y-4">
        <h2 id="ringkasan-peserta-heading" class="type-subhead text-ink">
            Ringkasan penerimaan peserta
        </h2>

        <div class="grid gap-px rounded-none border border-hairline bg-hairline sm:grid-cols-2 xl:grid-cols-4">
            <article class="rounded-none bg-canvas p-5">
                <p class="type-body-sm font-semibold text-success-text">Peserta Sudah Diterima</p>
                <p class="mt-2 type-headline text-ink tabular-nums">
                    {{ $stats['peserta_diterima'] }}
                    <span class="type-body-sm font-normal text-ink-muted">orang</span>
                </p>
                <p class="mt-1 type-body-sm text-ink-muted tabular-nums">Dari {{ $stats['pengajuan_diterima'] }} pengajuan diterima</p>
            </article>

            <article class="rounded-none bg-canvas p-5">
                <p class="type-body-sm font-semibold text-warning-text">Peserta belum diterima (menunggu)</p>
                <p class="mt-2 type-headline text-ink tabular-nums">
                    {{ $stats['peserta_menunggu'] }}
                    <span class="type-body-sm font-normal text-ink-muted">orang</span>
                </p>
                <p class="mt-1 type-body-sm text-ink-muted tabular-nums">Dari {{ $stats['pengajuan_menunggu'] }} pengajuan menunggu</p>
            </article>

            <article class="rounded-none bg-canvas p-5">
                <p class="type-body-sm font-semibold text-error-text">Peserta ditolak</p>
                <p class="mt-2 type-headline text-ink tabular-nums">
                    {{ $stats['peserta_ditolak'] }}
                    <span class="type-body-sm font-normal text-ink-muted">orang</span>
                </p>
                <p class="mt-1 type-body-sm text-ink-muted tabular-nums">Dari {{ $stats['pengajuan_ditolak'] }} pengajuan ditolak</p>
            </article>

            <article class="rounded-none bg-canvas p-5">
                <p class="type-body-sm font-semibold text-ink-muted">Sisa kuota aktif</p>
                <p class="mt-2 type-headline text-ink tabular-nums">
                    {{ $stats['sisa_kuota'] }}
                    <span class="type-body-sm font-normal text-ink-muted">/ {{ $stats['total_kuota'] }}</span>
                </p>
                <p class="mt-1 type-body-sm text-ink-muted tabular-nums">Total {{ $stats['total_pengajuan'] }} pengajuan masuk</p>
            </article>
        </div>
    </section>

    {{-- Peserta per Bidang --}}
    <section aria-labelledby="bidang-heading" class="space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 id="bidang-heading" class="type-subhead text-ink">
                Jumlah peserta per bidang Disperkim
            </h2>
            <a href="{{ route('admin.kuota.index') }}" class="type-body-sm font-semibold text-primary hover:underline">
                Kelola kuota bidang
            </a>
        </div>

        <x-table caption="Rekapitulasi peserta dan kapasitas per bidang" caption-id="bidang-table-caption">
            <x-slot:head>
                <tr>
                    <th>Bidang</th>
                    <th>Status bidang</th>
                    <th class="num-col">Kuota maksimal</th>
                    <th class="num-col">Peserta diterima</th>
                    <th class="num-col">Peserta menunggu</th>
                    <th class="num-col">Sisa kuota</th>
                    <th>Okupansi</th>
                </tr>
            </x-slot:head>

            @foreach ($bidangs as $bidang)
                @php
                    $diterima = $bidang->pesertaDiterimaCount();
                    $menunggu = $bidang->pesertaMenungguCount();
                    $sisa = $bidang->sisaKuota();
                    $persen = $bidang->kuota > 0 ? min(100, (int) round(($diterima / $bidang->kuota) * 100)) : 100;
                @endphp
                <tr>
                    <th scope="row">
                        <div class="font-semibold text-ink">{{ $bidang->nama }}</div>
                        <div class="type-body-sm font-normal text-ink-muted">{{ $bidang->kode }}</div>
                    </th>
                    <td>
                        <x-status-badge type="active" :value="$bidang->is_active" />
                    </td>
                    <td class="num-col font-semibold text-ink">{{ $bidang->kuota }}</td>
                    <td class="num-col font-semibold text-success-text">{{ $diterima }}</td>
                    <td class="num-col font-semibold text-warning-text">{{ $menunggu }}</td>
                    <td class="num-col font-semibold {{ $sisa > 0 ? 'text-ink' : 'text-error-text' }}">{{ $sisa }}</td>
                    <td class="min-w-36">
                        <div class="flex items-center gap-2">
                            <div class="h-1.5 flex-1 rounded-none bg-hairline">
                                <div class="h-full rounded-none {{ $sisa > 0 ? 'bg-primary' : 'bg-error' }}" style="width: {{ $persen }}%"></div>
                            </div>
                            <span class="type-body-sm text-ink-muted tabular-nums">{{ $persen }}%</span>
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-table>
    </section>

    {{-- Antrian Pengajuan Terbaru --}}
    <section aria-labelledby="antrian-heading" class="space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 id="antrian-heading" class="type-subhead text-ink">
                Pengajuan menunggu verifikasi terbaru
            </h2>
            <a href="{{ route('admin.pengajuan.index') }}" class="type-body-sm font-semibold text-primary hover:underline">
                Lihat semua pengajuan
            </a>
        </div>

        @if ($pendingPengajuans->isEmpty())
            <div class="rounded-none border border-hairline bg-surface-1 p-6 type-body-sm text-ink-muted">
                Belum ada pengajuan baru yang menunggu verifikasi. Pengajuan baru akan tampil di sini setelah peserta mengirim formulir.
            </div>
        @else
            <x-table caption="Antrian pengajuan menunggu verifikasi" caption-id="antrian-caption" :caption-hidden="true">
                <x-slot:head>
                    <tr>
                        <th>Kode</th>
                        <th>Pendaftar dan instansi</th>
                        <th>Bidang</th>
                        <th class="num-col">Jumlah peserta</th>
                        <th>Tanggal PKL</th>
                        <th class="action-col">Aksi</th>
                    </tr>
                </x-slot:head>

                @foreach ($pendingPengajuans as $item)
                    <tr>
                        <th scope="row" class="font-semibold text-ink tabular-nums">
                            <div>{{ $item->kode_pengajuan }}</div>
                            @if ($item->needsRevision())
                                <div class="mt-1">
                                    <x-status-badge type="pengajuan" value="perlu_revisi" />
                                </div>
                            @endif
                        </th>
                        <td>
                            <div class="font-semibold text-ink">{{ $item->nama_ketua }}</div>
                            <div class="type-body-sm text-ink-muted">{{ $item->jenjang }}, {{ $item->asal_instansi }}</div>
                        </td>
                        <td class="text-ink">{{ $item->bidang?->nama }}</td>
                        <td class="num-col text-ink">{{ $item->jumlahPeserta() }} orang</td>
                        <td class="whitespace-nowrap type-body-sm text-ink-muted">
                            {{ $item->tanggal_mulai->locale('id')->translatedFormat('d F Y') }} &ndash; {{ $item->tanggal_selesai->locale('id')->translatedFormat('d F Y') }}
                        </td>
                        <td class="action-col">
                            <x-button variant="tertiary" size="sm" :href="route('admin.pengajuan.show', $item)">
                                Periksa
                            </x-button>
                        </td>
                    </tr>
                @endforeach
            </x-table>
        @endif
    </section>

    {{-- Preview Aktivitas Terbaru Khusus Super Admin --}}
    @if (auth()->user()->isSuperAdmin())
        <section aria-labelledby="aktivitas-preview-heading" class="space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 id="aktivitas-preview-heading" class="type-subhead text-ink">
                    Aktivitas terbaru pengguna dan Admin Instansi
                </h2>
                <a href="{{ route('superadmin.aktivitas.index') }}" class="type-body-sm font-semibold text-primary hover:underline">
                    Buka dashboard aktivitas
                </a>
            </div>
            <div class="rounded-none border border-hairline bg-canvas divide-y divide-hairline">
                @forelse ($recentActivities as $act)
                    <div class="p-4 flex flex-wrap items-center justify-between gap-3">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="type-body-emphasis text-ink">{{ $act->actor_name }}</span>
                                <x-status-badge type="role" :value="$act->actor_role" />
                            </div>
                            <p class="type-body-sm text-ink-muted">{{ $act->description }}</p>
                        </div>
                        <span class="type-body-sm text-ink-muted tabular-nums">
                            {{ $act->created_at?->locale('id')->translatedFormat('d F Y') }}, {{ $act->created_at?->format('H.i') }} WITA
                        </span>
                    </div>
                @empty
                    <div class="p-6 type-body-sm text-ink-muted">Belum ada catatan aktivitas yang terekam.</div>
                @endforelse
            </div>
        </section>
    @endif
</div>
@endsection

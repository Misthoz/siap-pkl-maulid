@extends('layouts.admin')

@section('title', 'Laporan PKL Disperkim')
@section('page-title', 'Laporan administrasi dan pendaftaran PKL')
@section('page-subtitle', 'Laporan jumlah pengajuan, status penerimaan, peserta per bidang, dan periode pengajuan.')

@section('page-actions')
    <x-button type="button" variant="tertiary" data-print-report>
        Cetak laporan
    </x-button>
    <x-button variant="secondary" :href="route('superadmin.laporan.export', request()->query())">
        Ekspor CSV
    </x-button>
@endsection

@section('content')
<div class="space-y-8">
    {{-- Header Khusus Mode Cetak --}}
    <div class="hidden print:block border-b border-hairline pb-4">
        <p class="type-body-sm font-semibold text-ink-muted">Dinas Perumahan dan Kawasan Permukiman Kota Samarinda</p>
        <h2 class="mt-1 type-headline text-ink">Laporan administrasi dan pendaftaran PKL</h2>
        <p class="mt-1 type-body-sm text-ink-muted">
            Dicetak pada {{ now()->locale('id')->translatedFormat('d F Y') }}, {{ now()->format('H.i') }} WITA
            @if ($filters['tanggal_dari'] || $filters['tanggal_sampai'])
                &mdash; Periode: {{ $filters['tanggal_dari'] ?: 'awal' }} s.d. {{ $filters['tanggal_sampai'] ?: 'sekarang' }}
            @endif
        </p>
    </div>

    <search class="no-print">
        <form action="{{ route('superadmin.laporan.index') }}" method="GET" class="rounded-none border border-hairline bg-canvas p-5">
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <label for="tanggal_dari" class="block type-body-emphasis text-ink">Periode dari</label>
                    <input id="tanggal_dari" name="tanggal_dari" type="date" value="{{ $filters['tanggal_dari'] }}" class="field-input mt-1.5">
                </div>
                <div>
                    <label for="tanggal_sampai" class="block type-body-emphasis text-ink">Periode sampai</label>
                    <input id="tanggal_sampai" name="tanggal_sampai" type="date" value="{{ $filters['tanggal_sampai'] }}" class="field-input mt-1.5">
                </div>
                <div>
                    <label for="bidang_id" class="block type-body-emphasis text-ink">Bidang</label>
                    <select id="bidang_id" name="bidang_id" class="field-input mt-1.5">
                        <option value="">Semua bidang</option>
                        @foreach ($allBidangs as $bidang)
                            <option value="{{ $bidang->id }}" @selected($filters['bidang_id'] === $bidang->id)>{{ $bidang->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="status" class="block type-body-emphasis text-ink">Status penerimaan</label>
                    <select id="status" name="status" class="field-input mt-1.5">
                        <option value="">Semua status</option>
                        <option value="menunggu" @selected($filters['status'] === 'menunggu')>Menunggu Verifikasi</option>
                        <option value="diterima" @selected($filters['status'] === 'diterima')>Diterima</option>
                        <option value="ditolak" @selected($filters['status'] === 'ditolak')>Ditolak</option>
                        <option value="dibatalkan" @selected($filters['status'] === 'dibatalkan')>Dibatalkan</option>
                    </select>
                </div>
            </div>

            <div class="mt-4 flex flex-wrap justify-end gap-2">
                <x-button variant="tertiary" size="sm" :href="route('superadmin.laporan.index')">
                    Atur ulang
                </x-button>
                <x-button type="submit" variant="primary" size="sm">
                    Tampilkan laporan
                </x-button>
            </div>
        </form>
    </search>

    {{-- Ringkasan Laporan --}}
    <section class="grid gap-px rounded-none border border-hairline bg-hairline sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-none bg-canvas p-5">
            <p class="type-body-sm font-semibold text-ink-muted">Jumlah pengajuan</p>
            <p class="mt-2 type-headline text-ink tabular-nums">{{ $summary['total_pengajuan'] }}</p>
            <p class="mt-1 type-body-sm text-ink-muted tabular-nums">Total {{ $summary['total_peserta'] }} peserta terdaftar</p>
        </div>
        <div class="rounded-none bg-canvas p-5">
            <p class="type-body-sm font-semibold text-success-text">Status diterima</p>
            <p class="mt-2 type-headline text-ink tabular-nums">{{ $summary['diterima_peserta'] }} <span class="type-body-sm font-normal text-ink-muted">peserta</span></p>
            <p class="mt-1 type-body-sm text-ink-muted tabular-nums">Dari {{ $summary['diterima_pengajuan'] }} pengajuan</p>
        </div>
        <div class="rounded-none bg-canvas p-5">
            <p class="type-body-sm font-semibold text-warning-text">Status menunggu</p>
            <p class="mt-2 type-headline text-ink tabular-nums">{{ $summary['menunggu_peserta'] }} <span class="type-body-sm font-normal text-ink-muted">peserta</span></p>
            <p class="mt-1 type-body-sm text-ink-muted tabular-nums">Dari {{ $summary['menunggu_pengajuan'] }} pengajuan</p>
        </div>
        <div class="rounded-none bg-canvas p-5">
            <p class="type-body-sm font-semibold text-error-text">Status ditolak</p>
            <p class="mt-2 type-headline text-ink tabular-nums">{{ $summary['ditolak_peserta'] }} <span class="type-body-sm font-normal text-ink-muted">peserta</span></p>
            <p class="mt-1 type-body-sm text-ink-muted tabular-nums">Dari {{ $summary['ditolak_pengajuan'] }} pengajuan</p>
        </div>
    </section>

    {{-- Rekap Peserta per Bidang --}}
    <x-table caption="Rekapitulasi peserta per bidang pada periode terpilih" caption-id="laporan-bidang-caption">
        <x-slot:head>
            <tr>
                <th>Bidang</th>
                <th class="num-col">Kuota</th>
                <th class="num-col">Jumlah pengajuan</th>
                <th class="num-col">Peserta diterima</th>
                <th class="num-col">Peserta menunggu</th>
                <th class="num-col">Peserta ditolak</th>
                <th class="num-col">Total peserta</th>
            </tr>
        </x-slot:head>

        @foreach ($perBidang as $row)
            <tr>
                <th scope="row" class="font-semibold text-ink">{{ $row['bidang']->nama }}</th>
                <td class="num-col text-ink">{{ $row['bidang']->kuota }}</td>
                <td class="num-col text-ink">{{ $row['total_pengajuan'] }}</td>
                <td class="num-col font-semibold text-success-text">{{ $row['peserta_diterima'] }}</td>
                <td class="num-col font-semibold text-warning-text">{{ $row['peserta_menunggu'] }}</td>
                <td class="num-col font-semibold text-error-text">{{ $row['peserta_ditolak'] }}</td>
                <td class="num-col font-semibold text-ink">{{ $row['total_peserta'] }}</td>
            </tr>
        @endforeach
    </x-table>

    {{-- Rincian Daftar Pengajuan --}}
    <x-table :caption="'Rincian pengajuan PKL ('.$pengajuans->count().' pengajuan)'" caption-id="laporan-detail-caption">
        <x-slot:head>
            <tr>
                <th>Kode</th>
                <th>Tanggal pengajuan</th>
                <th>Pendaftar dan instansi</th>
                <th>Bidang</th>
                <th class="num-col">Peserta</th>
                <th>Periode PKL</th>
                <th>Status</th>
            </tr>
        </x-slot:head>

        @forelse ($pengajuans as $item)
            <tr>
                <th scope="row" class="font-semibold text-ink tabular-nums">{{ $item->kode_pengajuan }}</th>
                <td class="type-body-sm text-ink-muted whitespace-nowrap">{{ $item->created_at->locale('id')->translatedFormat('d F Y') }}</td>
                <td>
                    <div class="font-semibold text-ink">{{ $item->nama_ketua }}</div>
                    <div class="type-body-sm text-ink-muted">{{ $item->jenjang }}, {{ $item->asal_instansi }}</div>
                </td>
                <td class="text-ink">{{ $item->bidang?->nama }}</td>
                <td class="num-col text-ink">{{ $item->jumlahPeserta() }} orang</td>
                <td class="type-body-sm text-ink-muted whitespace-nowrap">{{ $item->tanggal_mulai->locale('id')->translatedFormat('d F Y') }} &ndash; {{ $item->tanggal_selesai->locale('id')->translatedFormat('d F Y') }}</td>
                <td><x-status-badge type="pengajuan" :value="$item->status" /></td>
            </tr>
        @empty
            <tr>
                <td colspan="7" class="py-8 text-center type-body-sm text-ink-muted">
                    Tidak ada data pengajuan pada periode dan saringan ini. Ubah rentang tanggal atau atur ulang saringan.
                </td>
            </tr>
        @endforelse
    </x-table>
</div>
@endsection

@extends('layouts.app')

@section('title', 'Riwayat Pengajuan PKL')

@section('content')
<div class="space-y-8">
    <div class="flex flex-wrap items-center justify-between gap-4 border-b border-hairline pb-5">
        <div>
            <p class="type-body-sm text-ink-muted">Riwayat pengajuan</p>
            <h1 class="mt-1 type-headline text-ink">
                Riwayat dan status pengajuan PKL Anda
            </h1>
            <p class="mt-1 max-w-[70ch] type-body text-ink-muted">
                Pantau apakah pengajuan Anda sudah diterima, masih menunggu pemeriksaan admin, atau ditolak.
            </p>
        </div>
        <x-button variant="primary" :href="route('peserta.pengajuan.create')">
            Ajukan pendaftaran baru
        </x-button>
    </div>

    <div class="grid gap-px rounded-none border border-hairline bg-hairline sm:grid-cols-2 lg:grid-cols-4">
        <div class="bg-canvas p-5">
            <p class="type-body-sm text-ink-muted">Total pengajuan</p>
            <p class="mt-2 type-headline text-ink tabular-nums">{{ $stats['total'] }}</p>
        </div>
        <div class="bg-canvas p-5">
            <p class="type-body-sm font-semibold text-success-text">Sudah diterima</p>
            <p class="mt-2 type-headline text-ink tabular-nums">{{ $stats['diterima'] }}</p>
        </div>
        <div class="bg-canvas p-5">
            <p class="type-body-sm font-semibold text-warning-text">Belum diterima (menunggu)</p>
            <p class="mt-2 type-headline text-ink tabular-nums">{{ $stats['menunggu'] }}</p>
        </div>
        <div class="bg-canvas p-5">
            <p class="type-body-sm font-semibold text-error-text">Ditolak</p>
            <p class="mt-2 type-headline text-ink tabular-nums">{{ $stats['ditolak'] }}</p>
        </div>
    </div>

    @if ($stats['perlu_revisi'] > 0)
        <x-alert type="error" title="Ada pengajuan yang memerlukan revisi berkas">
            <p>
                Terdapat <strong class="font-semibold text-ink">{{ $stats['perlu_revisi'] }} pengajuan</strong> yang memiliki berkas berstatus <strong class="font-semibold text-ink">Perlu Revisi</strong>. Buka detail pengajuan di bawah untuk membaca catatan admin dan mengunggah ulang berkas yang diminta.
            </p>
        </x-alert>
    @endif

    @if ($pengajuans->isEmpty())
        <div class="rounded-none border border-hairline bg-surface-1 p-8 space-y-3">
            <p class="type-subhead text-ink">Belum ada pengajuan</p>
            <p class="max-w-[70ch] type-body text-ink-muted">
                Belum ada pengajuan. Mulai dari halaman Daftar bidang untuk mengirim pendaftaran pertama Anda.
            </p>
            <div class="pt-1">
                <x-button variant="tertiary" :href="route('peserta.bidang.index')">
                    Lihat daftar bidang
                </x-button>
            </div>
        </div>
    @else
        <x-table caption="Daftar riwayat pengajuan PKL Anda" caption-id="riwayat-table-caption" :responsive-stack="true">
            <x-slot:head>
                <tr>
                    <th>Kode pengajuan</th>
                    <th>Bidang penempatan</th>
                    <th>Asal instansi</th>
                    <th class="num-col">Peserta</th>
                    <th>Periode PKL</th>
                    <th>Status</th>
                    <th class="action-col">Aksi</th>
                </tr>
            </x-slot:head>

            @foreach ($pengajuans as $item)
                <tr>
                    <th scope="row" class="font-semibold text-ink">
                        <div class="tabular-nums">{{ $item->kode_pengajuan }}</div>
                        <div class="mt-0.5 type-body-sm font-normal text-ink-muted">
                            Dikirim {{ $item->created_at->locale('id')->translatedFormat('d F Y') }}
                        </div>
                    </th>
                    <td data-label="Bidang penempatan" class="text-ink">
                        {{ $item->bidang?->nama ?? '-' }}
                    </td>
                    <td data-label="Asal instansi">
                        <div class="text-ink">{{ $item->asal_instansi }}</div>
                        <div class="type-body-sm text-ink-muted">{{ $item->jenjang }}, {{ $item->jurusan }}</div>
                    </td>
                    <td data-label="Peserta" class="num-col text-ink">
                        {{ $item->jumlahPeserta() }} orang
                    </td>
                    <td data-label="Periode PKL" class="whitespace-nowrap type-body-sm text-ink-muted">
                        <div>{{ $item->tanggal_mulai->locale('id')->translatedFormat('d F Y') }} &ndash; {{ $item->tanggal_selesai->locale('id')->translatedFormat('d F Y') }}</div>
                        @if ($item->isPeriodeSelesai())
                            <div class="mt-1">
                                <x-badge variant="neutral" label="Periode selesai" />
                            </div>
                        @endif
                    </td>
                    <td data-label="Status">
                        <div class="space-y-1">
                            <x-status-badge type="pengajuan" :value="$item->displayStatusKey()" />
                            @if ($item->needsRevision())
                                <div class="type-body-sm font-semibold text-error-text">
                                    {{ $item->berkasPerluRevisiCount() }} berkas perlu revisi
                                </div>
                            @endif
                        </div>
                    </td>
                    <td class="action-col">
                        <x-button variant="tertiary" size="sm" :href="route('peserta.riwayat.show', $item)">
                            Lihat detail
                        </x-button>
                    </td>
                </tr>
            @endforeach
        </x-table>
    @endif
</div>
@endsection

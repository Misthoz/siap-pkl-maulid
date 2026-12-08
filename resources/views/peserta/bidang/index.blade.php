@extends('layouts.app')

@section('title', 'Pilih Bidang PKL Disperkim')

@section('content')
<div class="space-y-8">
    <div class="flex flex-wrap items-center justify-between gap-4 border-b border-hairline pb-5">
        <div>
            <p class="type-body-sm text-ink-muted">Portal peserta PKL</p>
            <h1 class="mt-1 type-headline text-ink">
                Daftar bidang PKL di Disperkim Kota Samarinda
            </h1>
            <p class="mt-1 max-w-[70ch] type-body text-ink-muted">
                Lihat deskripsi tugas dan sisa kuota setiap bidang sebelum mengisi formulir pendaftaran PKL.
            </p>
        </div>
        <x-button variant="tertiary" :href="route('peserta.riwayat.index')">
            Lihat riwayat pengajuan
        </x-button>
    </div>

    <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
        @foreach ($bidangs as $bidang)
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

                    <h2 class="type-card-title text-ink">{{ $bidang->nama }}</h2>
                    @if ($bidang->lokasi_ruangan)
                        <p class="type-body-sm text-ink-muted">{{ $bidang->lokasi_ruangan }}</p>
                    @endif
                    <p class="type-body-sm text-ink-muted">{{ $bidang->deskripsi }}</p>
                </div>

                <div class="mt-6 space-y-4 border-t border-hairline pt-4">
                    <div class="space-y-2">
                        <div class="flex justify-between type-body-sm text-ink-muted tabular-nums">
                            <span>Terisi {{ $terisi }} dari {{ $bidang->kuota }}</span>
                            <span>Menunggu: {{ $menunggu }}</span>
                        </div>
                        <div class="h-1.5 w-full rounded-none bg-hairline">
                            <div class="h-full rounded-none {{ $sisa > 0 ? 'bg-primary' : 'bg-error' }}" style="width: {{ $persen }}%"></div>
                        </div>
                    </div>

                    @if ($sisa > 0)
                        <x-button
                            variant="tertiary"
                            :href="route('peserta.pengajuan.create', ['bidang_id' => $bidang->id])"
                            class="w-full"
                        >
                            Pilih bidang
                        </x-button>
                    @else
                        <span class="flex min-h-12 w-full items-center justify-center rounded-none border border-hairline bg-surface-2 px-4 py-3 type-body-sm font-semibold text-ink-muted">
                            Kuota bidang penuh
                        </span>
                    @endif
                </div>
            </article>
        @endforeach
    </div>
</div>
@endsection

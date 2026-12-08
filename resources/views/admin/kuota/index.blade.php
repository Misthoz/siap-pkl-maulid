@extends('layouts.admin')

@section('title', 'Kuota Bidang PKL')
@section('page-title', 'Pengaturan kuota bidang')
@section('page-subtitle', 'Atur jumlah maksimal peserta pada setiap bidang di Disperkim Kota Samarinda.')

@section('content')
<div class="space-y-6">
    <x-table caption="Daftar kuota maksimal peserta per bidang" caption-id="kuota-caption">
        <x-slot:head>
            <tr>
                <th>Bidang</th>
                <th>Status</th>
                <th class="num-col">Peserta diterima</th>
                <th class="num-col">Peserta menunggu</th>
                <th class="num-col">Sisa kuota</th>
                <th class="action-col">Atur kuota maksimal</th>
            </tr>
        </x-slot:head>

        @foreach ($bidangs as $bidang)
            @php
                $diterima = $bidang->pesertaDiterimaCount();
                $menunggu = $bidang->pesertaMenungguCount();
                $sisa = $bidang->sisaKuota();
            @endphp
            <tr>
                <th scope="row">
                    <div class="font-semibold text-ink">{{ $bidang->nama }}</div>
                    <div class="type-body-sm font-normal text-ink-muted">{{ $bidang->kode }}</div>
                </th>
                <td>
                    <x-status-badge type="active" :value="$bidang->is_active" />
                </td>
                <td class="num-col font-semibold text-success-text">{{ $diterima }} orang</td>
                <td class="num-col font-semibold text-warning-text">{{ $menunggu }} orang</td>
                <td class="num-col font-semibold {{ $sisa > 0 ? 'text-ink' : 'text-error-text' }}">{{ $sisa }} orang</td>
                <td class="action-col">
                    <form action="{{ route('admin.kuota.update', $bidang) }}" method="POST" class="inline-flex items-center justify-end gap-2">
                        @csrf
                        @method('PATCH')
                        <label for="kuota_{{ $bidang->id }}" class="visually-hidden">Kuota {{ $bidang->nama }}</label>
                        <input
                            id="kuota_{{ $bidang->id }}"
                            name="kuota"
                            type="number"
                            min="{{ $diterima }}"
                            max="500"
                            value="{{ $bidang->kuota }}"
                            required
                            class="field-input w-24 text-right tabular-nums"
                        >
                        <x-button type="submit" variant="secondary" size="sm">
                            Simpan kuota
                        </x-button>
                    </form>
                </td>
            </tr>
        @endforeach
    </x-table>
</div>
@endsection

@extends('layouts.admin')

@section('title', 'Kelola Bidang Disperkim')
@section('page-title', 'Kelola bidang Disperkim')
@section('page-subtitle', 'Tambah, ubah, aktifkan, nonaktifkan, atau hapus data bidang PKL di Disperkim Kota Samarinda.')

@section('page-actions')
    <x-button variant="primary" :href="route('superadmin.bidang.create')">
        Tambah bidang baru
    </x-button>
@endsection

@section('content')
<div class="space-y-6">
    <x-table caption="Master data bidang Disperkim Kota Samarinda" caption-id="kelola-bidang-caption">
        <x-slot:head>
            <tr>
                <th>Kode</th>
                <th>Nama bidang dan ruangan</th>
                <th class="num-col">Kuota</th>
                <th class="num-col">Diterima</th>
                <th class="num-col">Total pengajuan</th>
                <th>Status</th>
                <th class="action-col">Aksi</th>
            </tr>
        </x-slot:head>

        @foreach ($bidangs as $bidang)
            <tr>
                <th scope="row" class="font-semibold text-ink">{{ $bidang->kode }}</th>
                <td>
                    <div class="font-semibold text-ink">{{ $bidang->nama }}</div>
                    <div class="type-body-sm text-ink-muted">{{ $bidang->lokasi_ruangan ?: '-' }}</div>
                </td>
                <td class="num-col font-semibold text-ink">{{ $bidang->kuota }}</td>
                <td class="num-col font-semibold text-success-text">{{ $bidang->pesertaDiterimaCount() }}</td>
                <td class="num-col text-ink">{{ $bidang->pengajuans_count }}</td>
                <td>
                    <x-status-badge type="active" :value="$bidang->is_active" />
                </td>
                <td class="action-col">
                    <div class="inline-flex flex-wrap items-center justify-end gap-2">
                        <x-button variant="tertiary" size="sm" :href="route('superadmin.bidang.edit', $bidang)">
                            Edit
                        </x-button>
                        <form
                            action="{{ route('superadmin.bidang.destroy', $bidang) }}"
                            method="POST"
                            data-confirm-title="Hapus bidang ini?"
                            data-confirm-message="Apakah Anda yakin ingin menghapus bidang {{ $bidang->nama }}?"
                            data-confirm-action="Hapus bidang"
                        >
                            @csrf
                            @method('DELETE')
                            <x-button type="submit" variant="danger" size="sm">
                                Hapus bidang
                            </x-button>
                        </form>
                    </div>
                </td>
            </tr>
        @endforeach
    </x-table>
</div>
@endsection

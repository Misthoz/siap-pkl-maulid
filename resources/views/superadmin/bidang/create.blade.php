@extends('layouts.admin')

@section('title', 'Tambah Bidang Baru')

@section('breadcrumb')
    <a href="{{ route('superadmin.bidang.index') }}" class="text-primary hover:underline">Kelola bidang</a>
    <span aria-hidden="true">/</span>
    <span>Tambah bidang baru</span>
@endsection

@section('page-title', 'Tambah bidang baru')
@section('page-subtitle', 'Tambahkan bidang penempatan PKL baru di lingkungan Disperkim Kota Samarinda.')

@section('content')
<div class="max-w-[640px]">
    <form action="{{ route('superadmin.bidang.store') }}" method="POST" class="space-y-6">
        @csrf

        <x-input
            id="kode"
            name="kode"
            label="Kode bidang"
            hint="Gunakan huruf kapital tanpa spasi, contoh: PSU, PERUMAHAN, TATA-RUANG."
            error="Masukkan kode bidang yang unik."
            required
            class="uppercase"
        />

        <x-input
            id="nama"
            name="nama"
            label="Nama bidang"
            error="Masukkan nama lengkap bidang."
            required
        />

        <x-input
            id="kuota"
            name="kuota"
            type="number"
            label="Kuota maksimal peserta"
            hint="Jumlah peserta maksimal yang dapat diterima pada bidang ini."
            value="5"
            min="0"
            max="500"
            error="Masukkan angka kuota antara 0 hingga 500."
            required
        />

        <x-input
            id="lokasi_ruangan"
            name="lokasi_ruangan"
            label="Lokasi atau ruangan"
            placeholder="Contoh: Lantai 2, Gedung Utama Disperkim"
        />

        <x-textarea
            id="deskripsi"
            name="deskripsi"
            label="Deskripsi tugas dan ruang lingkup"
            rows="3"
            maxlength="1000"
        />

        <div class="flex items-center gap-3">
            <input id="is_active" name="is_active" type="checkbox" value="1" @checked(old('is_active', true)) class="field-check">
            <label for="is_active" class="type-body text-ink cursor-pointer">Aktifkan bidang ini untuk menerima pengajuan peserta</label>
        </div>

        <div class="flex flex-wrap justify-end gap-3 border-t border-hairline pt-6">
            <x-button variant="tertiary" :href="route('superadmin.bidang.index')">
                Batal
            </x-button>
            <x-button type="submit" variant="primary">
                Simpan bidang
            </x-button>
        </div>
    </form>
</div>
@endsection

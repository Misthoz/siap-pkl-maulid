@extends('layouts.admin')

@section('title', 'Edit Bidang '.$bidang->nama)

@section('breadcrumb')
    <a href="{{ route('superadmin.bidang.index') }}" class="text-primary hover:underline">Kelola bidang</a>
    <span aria-hidden="true">/</span>
    <span>Edit bidang</span>
@endsection

@section('page-title', 'Edit data bidang')
@section('page-subtitle', 'Perbarui informasi dan kuota bidang '.$bidang->nama.'.')

@section('content')
<div class="max-w-[640px]">
    <form action="{{ route('superadmin.bidang.update', $bidang) }}" method="POST" class="space-y-6">
        @csrf
        @method('PUT')

        <x-input
            id="kode"
            name="kode"
            label="Kode bidang"
            :value="$bidang->kode"
            error="Masukkan kode bidang yang unik."
            required
            class="uppercase"
        />

        <x-input
            id="nama"
            name="nama"
            label="Nama bidang"
            :value="$bidang->nama"
            error="Masukkan nama bidang."
            required
        />

        <x-input
            id="kuota"
            name="kuota"
            type="number"
            label="Kuota maksimal peserta"
            :hint="'Peserta berstatus diterima saat ini: '.$bidang->pesertaDiterimaCount().' orang.'"
            :value="$bidang->kuota"
            :min="$bidang->pesertaDiterimaCount()"
            max="500"
            error="Kuota minimal sama dengan jumlah peserta yang sudah diterima."
            required
        />

        <x-input
            id="lokasi_ruangan"
            name="lokasi_ruangan"
            label="Lokasi atau ruangan"
            :value="$bidang->lokasi_ruangan"
        />

        <x-textarea
            id="deskripsi"
            name="deskripsi"
            label="Deskripsi tugas dan ruang lingkup"
            :value="$bidang->deskripsi"
            rows="3"
            maxlength="1000"
        />

        <div class="flex items-center gap-3">
            <input id="is_active" name="is_active" type="checkbox" value="1" @checked(old('is_active', $bidang->is_active)) class="field-check">
            <label for="is_active" class="type-body text-ink cursor-pointer">Bidang aktif menerima pengajuan</label>
        </div>

        <div class="flex flex-wrap justify-end gap-3 border-t border-hairline pt-6">
            <x-button variant="tertiary" :href="route('superadmin.bidang.index')">
                Batal
            </x-button>
            <x-button type="submit" variant="primary">
                Simpan perubahan
            </x-button>
        </div>
    </form>
</div>
@endsection

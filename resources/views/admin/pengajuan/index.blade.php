@extends('layouts.admin')

@section('title', 'Daftar Pengajuan PKL')
@section('page-title', 'Daftar pengajuan PKL')
@section('page-subtitle', 'Cari, saring, periksa data peserta dan berkas, serta kelola penerimaan maupun pemindahan bidang.')

@section('content')
<div class="space-y-6">
    <search>
        <form action="{{ route('admin.pengajuan.index') }}" method="GET" class="rounded-none border border-hairline bg-canvas p-5">
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
                <div class="lg:col-span-2">
                    <label for="q" class="block type-body-emphasis text-ink">Cari peserta, kode, atau instansi</label>
                    <input
                        id="q"
                        name="q"
                        type="search"
                        value="{{ $search }}"
                        placeholder="Kode, nama, NIS/NIM, atau sekolah"
                        autocorrect="off"
                        autocapitalize="none"
                        spellcheck="false"
                        class="field-input mt-1.5"
                    >
                </div>

                <div>
                    <label for="bidang_id" class="block type-body-emphasis text-ink">Bidang</label>
                    <select id="bidang_id" name="bidang_id" class="field-input mt-1.5">
                        <option value="">Semua bidang</option>
                        @foreach ($bidangs as $bidang)
                            <option value="{{ $bidang->id }}" @selected($bidangId === $bidang->id)>{{ $bidang->nama }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="status" class="block type-body-emphasis text-ink">Status</label>
                    <select id="status" name="status" class="field-input mt-1.5">
                        <option value="">Semua status</option>
                        <option value="menunggu" @selected($status === 'menunggu')>Menunggu Verifikasi</option>
                        <option value="perlu_revisi" @selected($status === 'perlu_revisi')>Perlu Revisi</option>
                        <option value="diterima" @selected($status === 'diterima')>Diterima</option>
                        <option value="ditolak" @selected($status === 'ditolak')>Ditolak</option>
                        <option value="dibatalkan" @selected($status === 'dibatalkan')>Dibatalkan</option>
                    </select>
                </div>

                <div>
                    <label for="jenjang" class="block type-body-emphasis text-ink">Jenjang</label>
                    <select id="jenjang" name="jenjang" class="field-input mt-1.5">
                        <option value="">Semua jenjang</option>
                        <option value="SMK" @selected($jenjang === 'SMK')>SMK</option>
                        <option value="Mahasiswa" @selected($jenjang === 'Mahasiswa')>Mahasiswa</option>
                    </select>
                </div>
            </div>

            <div class="mt-4 flex flex-wrap justify-end gap-2">
                <x-button variant="tertiary" size="sm" :href="route('admin.pengajuan.index')">
                    Atur ulang
                </x-button>
                <x-button type="submit" variant="primary" size="sm">
                    Terapkan
                </x-button>
            </div>
        </form>
    </search>

    <x-table :caption="'Daftar seluruh pengajuan PKL masuk ('.$pengajuans->total().' data)'" caption-id="pengajuan-caption">
        <x-slot:head>
            <tr>
                <th>Kode</th>
                <th>Peserta utama</th>
                <th>Asal instansi</th>
                <th>Bidang</th>
                <th class="num-col">Peserta</th>
                <th>Tanggal PKL</th>
                <th>Status</th>
                <th class="action-col">Aksi</th>
            </tr>
        </x-slot:head>

        @forelse ($pengajuans as $item)
            <tr>
                <th scope="row" class="font-semibold text-ink">
                    <div class="tabular-nums">{{ $item->kode_pengajuan }}</div>
                    <div class="mt-0.5 type-body-sm font-normal text-ink-muted">
                        {{ $item->created_at->locale('id')->translatedFormat('d F Y') }}
                    </div>
                </th>
                <td>
                    <div class="font-semibold text-ink">{{ $item->nama_ketua }}</div>
                    <div class="type-body-sm text-ink-muted tabular-nums">{{ $item->nomor_induk }}</div>
                </td>
                <td>
                    <div class="text-ink">{{ $item->asal_instansi }}</div>
                    <div class="type-body-sm text-ink-muted">{{ $item->jenjang }}, {{ $item->jurusan }}</div>
                </td>
                <td class="text-ink">
                    {{ $item->bidang?->nama }}
                </td>
                <td class="num-col text-ink">
                    {{ $item->jumlahPeserta() }} orang
                </td>
                <td class="whitespace-nowrap type-body-sm text-ink-muted">
                    {{ $item->tanggal_mulai->locale('id')->translatedFormat('d F Y') }} &ndash; {{ $item->tanggal_selesai->locale('id')->translatedFormat('d F Y') }}
                </td>
                <td>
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
                    <x-button variant="tertiary" size="sm" :href="route('admin.pengajuan.show', $item)">
                        Lihat
                    </x-button>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="8" class="py-8 text-center type-body-sm text-ink-muted">
                    Tidak ada pengajuan PKL yang sesuai dengan saringan. Atur ulang saringan untuk menampilkan seluruh data.
                </td>
            </tr>
        @endforelse
    </x-table>

    <div>
        {{ $pengajuans->links() }}
    </div>
</div>
@endsection

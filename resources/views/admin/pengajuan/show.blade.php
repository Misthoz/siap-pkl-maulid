@extends('layouts.admin')

@section('title', 'Detail Pengajuan '.$pengajuan->kode_pengajuan)

@section('breadcrumb')
    <a href="{{ route('admin.pengajuan.index') }}" class="text-primary hover:underline">Daftar pengajuan</a>
    <span aria-hidden="true">/</span>
    <span>{{ $pengajuan->kode_pengajuan }}</span>
@endsection

@section('page-title', 'Detail pengajuan dan pemeriksaan berkas')
@section('page-subtitle', 'Kode '.$pengajuan->kode_pengajuan.' — Periksa berkas peserta, tetapkan penerimaan, atau pindahkan bidang sesuai kapasitas.')

@section('page-actions')
    <x-button variant="tertiary" :href="route('admin.pengajuan.index')">
        Kembali ke daftar pengajuan
    </x-button>
@endsection

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center gap-3">
        <x-status-badge type="pengajuan" :value="$pengajuan->displayStatusKey()" />
        @if ($pengajuan->needsRevision())
            <span class="type-body-sm font-semibold text-error-text">
                ({{ $pengajuan->berkasPerluRevisiCount() }} berkas perlu revisi peserta)
            </span>
        @endif
        @if ($pengajuan->isPeriodeSelesai())
            <x-badge variant="neutral" label="Periode selesai" />
        @endif
        <span class="type-body-sm text-ink-muted">
            Total peserta dalam pengajuan: <strong class="font-semibold text-ink tabular-nums">{{ $pengajuan->jumlahPeserta() }} orang</strong>
        </span>
    </div>

    @if ($pengajuan->isDibatalkan())
        <x-alert type="info" title="Pengajuan telah dibatalkan peserta">
            <p>Pengajuan ini dibatalkan oleh pendaftar sehingga pemeriksaan berkas, keputusan status, dan pemindahan bidang dinonaktifkan.</p>
        </x-alert>
    @endif

    <div class="grid gap-6 xl:grid-cols-3">
        {{-- Kolom Kiri (2/3): Data Peserta, Anggota & Berkas --}}
        <div class="space-y-6 xl:col-span-2">
            <section class="rounded-none border border-hairline bg-canvas p-6 space-y-4">
                <h2 class="type-subhead text-ink">Data pendaftar dan jadwal PKL</h2>
                <div class="grid gap-4 sm:grid-cols-2 type-body-sm">
                    <div><span class="block text-ink-muted">Nama pendaftar utama</span><span class="font-semibold text-ink">{{ $pengajuan->nama_ketua }}</span></div>
                    <div><span class="block text-ink-muted">Email atau akun Google</span><span class="text-ink">{{ $pengajuan->email_ketua }}</span></div>
                    <div><span class="block text-ink-muted">Jenjang dan instansi</span><span class="font-semibold text-ink">{{ $pengajuan->jenjang }} &mdash; {{ $pengajuan->asal_instansi }}</span></div>
                    <div><span class="block text-ink-muted">Jurusan atau prodi</span><span class="text-ink">{{ $pengajuan->jurusan }}</span></div>
                    <div><span class="block text-ink-muted">NIS atau NIM</span><span class="font-semibold text-ink tabular-nums">{{ $pengajuan->nomor_induk }}</span></div>
                    <div><span class="block text-ink-muted">Nomor HP atau WhatsApp</span><span class="text-ink tabular-nums">{{ $pengajuan->no_hp }}</span></div>
                    <div><span class="block text-ink-muted">Bidang saat ini</span><span class="font-semibold text-ink">{{ $pengajuan->bidang?->nama }}</span></div>
                    <div><span class="block text-ink-muted">Periode PKL</span><span class="font-semibold text-ink">{{ $pengajuan->tanggal_mulai->locale('id')->translatedFormat('d F Y') }} &ndash; {{ $pengajuan->tanggal_selesai->locale('id')->translatedFormat('d F Y') }} ({{ $pengajuan->durasiHari() }} hari)</span></div>
                </div>
                @if ($pengajuan->catatan_pendaftar)
                    <div class="rounded-none border-l-[3px] border-ink-subtle bg-surface-1 p-4 type-body-sm text-ink">
                        <span class="block type-body-emphasis text-ink">Catatan pendaftar</span>
                        <p class="mt-1 text-ink-muted">{{ $pengajuan->catatan_pendaftar }}</p>
                    </div>
                @endif
            </section>

            {{-- Anggota Kelompok --}}
            <section class="space-y-3">
                <h2 class="type-subhead text-ink">
                    Anggota kelompok ({{ $pengajuan->anggotaKelompoks->count() }} anggota tambahan)
                </h2>
                @if ($pengajuan->anggotaKelompoks->isEmpty())
                    <div class="rounded-none border border-hairline bg-surface-1 p-4 type-body-sm text-ink-muted">
                        Pendaftar mendaftar secara mandiri tanpa anggota tambahan.
                    </div>
                @else
                    <x-table caption="Daftar anggota kelompok" caption-id="admin-anggota-caption" :caption-hidden="true">
                        <x-slot:head>
                            <tr>
                                <th>Nama lengkap</th>
                                <th>NIS atau NIM</th>
                                <th>Jurusan</th>
                                <th>Nomor HP</th>
                            </tr>
                        </x-slot:head>
                        @foreach ($pengajuan->anggotaKelompoks as $anggota)
                            <tr>
                                <th scope="row" class="font-semibold text-ink">{{ $anggota->nama }}</th>
                                <td class="tabular-nums text-ink">{{ $anggota->nomor_induk }}</td>
                                <td class="text-ink-muted">{{ $anggota->jurusan ?: '-' }}</td>
                                <td class="tabular-nums text-ink-muted">{{ $anggota->no_hp ?: '-' }}</td>
                            </tr>
                        @endforeach
                    </x-table>
                @endif
            </section>

            {{-- Berkas Peserta --}}
            <section class="rounded-none border border-hairline bg-canvas p-6 space-y-4">
                <div>
                    <p class="type-body-sm text-ink-muted">Berkas peserta</p>
                    <h2 class="type-subhead text-ink">Buka dan periksa berkas persyaratan</h2>
                </div>

                <div class="space-y-4">
                    @foreach ($pengajuan->berkasPengajuans as $berkas)
                        <div class="rounded-none border border-hairline bg-surface-1 p-4 space-y-4">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <p class="type-body-emphasis text-ink">{{ $berkas->jenisLabel() }}</p>
                                    <p class="type-body-sm text-ink-muted">{{ $berkas->nama_asli }} ({{ $berkas->ukuranTerformat() }}, {{ $berkas->mime_type }})</p>
                                </div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <x-status-badge type="berkas" :value="$berkas->status_verifikasi" />
                                    <x-button variant="tertiary" size="sm" :href="route('berkas.show', $berkas)" target="_blank" rel="noopener">
                                        Buka
                                    </x-button>
                                    <x-button variant="secondary" size="sm" :href="route('berkas.show', ['berkas' => $berkas, 'download' => 1])">
                                        Unduh
                                    </x-button>
                                </div>
                            </div>

                            @if ($berkas->catatan_admin && $pengajuan->isDibatalkan())
                                <p class="type-body-sm text-ink-muted">Catatan berkas: {{ $berkas->catatan_admin }}</p>
                            @endif

                            @if (! $pengajuan->isDibatalkan())
                                <form action="{{ route('admin.berkas.verify', $berkas) }}" method="POST" class="grid gap-3 border-t border-hairline pt-3 sm:grid-cols-[12rem_1fr_auto] sm:items-end">
                                    @csrf
                                    @method('PATCH')
                                    <div>
                                        <label for="status_berkas_{{ $berkas->id }}" class="block type-body-emphasis text-ink">Hasil pemeriksaan</label>
                                        <select id="status_berkas_{{ $berkas->id }}" name="status_verifikasi" class="field-input mt-1.5 bg-canvas">
                                            <option value="menunggu" @selected($berkas->status_verifikasi === 'menunggu')>Menunggu pemeriksaan</option>
                                            <option value="valid" @selected($berkas->status_verifikasi === 'valid')>Valid / memenuhi</option>
                                            <option value="perlu_revisi" @selected($berkas->status_verifikasi === 'perlu_revisi')>Perlu revisi</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label for="catatan_berkas_{{ $berkas->id }}" class="block type-body-emphasis text-ink">Catatan berkas</label>
                                        <input id="catatan_berkas_{{ $berkas->id }}" name="catatan_admin" type="text" value="{{ $berkas->catatan_admin }}" placeholder="Catatan pemeriksaan berkas" class="field-input mt-1.5 bg-canvas">
                                    </div>
                                    <x-button type="submit" variant="secondary" size="sm">
                                        Simpan berkas
                                    </x-button>
                                </form>
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>
        </div>

        {{-- Kolom Kanan (1/3): Keputusan Penerimaan & Pemindahan Bidang --}}
        <div class="space-y-6">
            {{-- Form Penerimaan (Satu tombol primary di layar ini) --}}
            <section class="rounded-none border border-hairline bg-canvas p-6 space-y-4">
                <h2 class="type-subhead text-ink">Keputusan penerimaan PKL</h2>
                <p class="type-body-sm text-ink-muted">
                    Untuk status <strong class="font-semibold text-ink">Diterima</strong>, Surat Pengantar wajib berstatus <strong class="font-semibold text-ink">Valid</strong>, tidak ada berkas Perlu Revisi, dan sisa kuota <strong class="font-semibold text-ink">{{ $pengajuan->bidang?->nama }}</strong> mencukupi (sisa aktif: {{ $pengajuan->bidang?->freshSisaKuota($pengajuan->id) }} peserta). Untuk status <strong class="font-semibold text-ink">Ditolak</strong>, alasan penolakan wajib diisi.
                </p>

                @if (! $pengajuan->isDibatalkan())
                    <form action="{{ route('admin.pengajuan.status', $pengajuan) }}" method="POST" class="space-y-5">
                        @csrf
                        @method('PATCH')

                        <x-select id="status_keputusan" name="status" label="Status penerimaan" required>
                            <option value="menunggu" @selected($pengajuan->status === 'menunggu')>Menunggu verifikasi</option>
                            <option value="diterima" @selected($pengajuan->status === 'diterima')>Diterima</option>
                            <option value="ditolak" @selected($pengajuan->status === 'ditolak')>Ditolak</option>
                        </x-select>

                        <x-textarea
                            id="catatan_status"
                            name="catatan_admin"
                            label="Catatan keputusan admin"
                            :value="$pengajuan->catatan_admin"
                            rows="3"
                            maxlength="1000"
                            placeholder="Keterangan penerimaan, jadwal lapor diri, atau alasan penolakan"
                        />

                        <x-button type="submit" variant="primary" class="w-full">
                            Simpan status penerimaan
                        </x-button>
                    </form>
                @endif

                @if ($pengajuan->processor)
                    <p class="border-t border-hairline pt-3 type-body-sm text-ink-muted">
                        Terakhir diproses oleh <strong class="font-semibold text-ink">{{ $pengajuan->processor->name }}</strong> pada {{ $pengajuan->diproses_pada?->locale('id')->translatedFormat('d F Y') }}, {{ $pengajuan->diproses_pada?->format('H.i') }} WITA.
                    </p>
                @endif
            </section>

            {{-- Form Pemindahan Antarbidang --}}
            <section class="rounded-none border border-hairline bg-canvas p-6 space-y-4">
                <h2 class="type-subhead text-ink">Pindahkan peserta antarbidang</h2>
                <p class="type-body-sm text-ink-muted">
                    Pindahkan pengajuan ini ({{ $pengajuan->jumlahPeserta() }} peserta) ke bidang lain di Disperkim sesuai sisa kapasitas bidang tujuan.
                </p>

                @if (! in_array($pengajuan->status, ['ditolak', 'dibatalkan'], true))
                    <form action="{{ route('admin.pengajuan.move-bidang', $pengajuan) }}" method="POST" class="space-y-5">
                        @csrf
                        @method('PATCH')

                        <x-select id="bidang_tujuan" name="bidang_id" label="Bidang tujuan" required>
                            @foreach ($bidangs as $b)
                                @php
                                    $sisaB = $b->freshSisaKuota($pengajuan->id);
                                    $cukup = $sisaB >= $pengajuan->jumlahPeserta();
                                @endphp
                                <option
                                    value="{{ $b->id }}"
                                    @selected($b->id === $pengajuan->bidang_id)
                                    @disabled($b->id === $pengajuan->bidang_id || !$cukup)
                                >
                                    {{ $b->nama }} (Sisa: {{ $sisaB }} / {{ $b->kuota }}){{ $b->id === $pengajuan->bidang_id ? ' — Saat ini' : (!$cukup ? ' — Kapasitas kurang' : '') }}
                                </option>
                            @endforeach
                        </x-select>

                        <x-textarea
                            id="catatan_pindah"
                            name="catatan_admin"
                            label="Catatan pemindahan (opsional)"
                            rows="2"
                            maxlength="1000"
                            placeholder="Alasan pemindahan bidang"
                        />

                        <x-button type="submit" variant="secondary" class="w-full">
                            Pindahkan ke bidang tujuan
                        </x-button>
                    </form>
                @else
                    <p class="rounded-none border border-hairline bg-surface-1 p-3 type-body-sm text-ink-muted">
                        Pemindahan bidang dinonaktifkan karena pengajuan sudah {{ $pengajuan->status === 'dibatalkan' ? 'dibatalkan' : 'ditolak' }}.
                    </p>
                @endif
            </section>
        </div>
    </div>
</div>
@endsection

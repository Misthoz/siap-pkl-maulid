@extends('layouts.app')

@section('title', 'Detail Pengajuan '.$pengajuan->kode_pengajuan)

@section('content')
<div class="mx-auto max-w-4xl space-y-8">
    <div class="flex flex-wrap items-center justify-between gap-4 border-b border-hairline pb-5">
        <div class="space-y-2">
            <p class="type-caption text-ink-muted">
                <a href="{{ route('peserta.riwayat.index') }}" class="text-primary hover:underline">Riwayat pengajuan</a>
                <span aria-hidden="true">/</span>
                <span>{{ $pengajuan->kode_pengajuan }}</span>
            </p>
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="type-headline text-ink tabular-nums">
                    Pengajuan {{ $pengajuan->kode_pengajuan }}
                </h1>
                <x-status-badge type="pengajuan" :value="$pengajuan->displayStatusKey()" />
                @if ($pengajuan->isPeriodeSelesai())
                    <x-badge variant="neutral" label="Periode selesai" />
                @endif
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if ($pengajuan->canBeCancelledByPeserta())
                <form
                    action="{{ route('peserta.riwayat.cancel', $pengajuan) }}"
                    method="POST"
                    data-confirm-title="Batalkan pengajuan ini?"
                    data-confirm-message="Apakah Anda yakin ingin membatalkan pengajuan {{ $pengajuan->kode_pengajuan }}? Tindakan ini tidak dapat dikembalikan, namun Anda dapat membuat pengajuan baru setelahnya."
                    data-confirm-action="Batalkan pengajuan"
                >
                    @csrf
                    @method('PATCH')
                    <x-button type="submit" variant="danger" size="sm">
                        Batalkan pengajuan
                    </x-button>
                </form>
            @endif
            <x-button variant="tertiary" :href="route('peserta.riwayat.index')">
                Kembali ke riwayat
            </x-button>
        </div>
    </div>

    {{-- Status Penerimaan & Catatan Admin --}}
    @php
        $revisionCount = $pengajuan->berkasPerluRevisiCount();
        $needsRevision = $pengajuan->needsRevision();

        $statusAlertType = match (true) {
            $needsRevision => 'error',
            $pengajuan->status === 'diterima' => 'success',
            $pengajuan->status === 'ditolak' => 'error',
            $pengajuan->status === 'dibatalkan' => 'info',
            default => 'warning',
        };
    @endphp
    <div class="space-y-4">
        <x-alert :type="$statusAlertType" title="Status penerimaan saat ini">
            <p>
                @if ($needsRevision)
                    Terdapat <strong class="font-semibold text-ink">{{ $revisionCount }} berkas</strong> yang berstatus <strong class="font-semibold text-ink">Perlu Revisi</strong>. Unggah ulang berkas terkait pada bagian berkas di bawah agar admin dapat melanjutkan pemeriksaan.
                @elseif ($pengajuan->status === 'diterima')
                    Pengajuan Anda diterima di {{ $pengajuan->bidang?->nama }}. Periode PKL: {{ $pengajuan->tanggal_mulai->locale('id')->translatedFormat('d F Y') }} sampai {{ $pengajuan->tanggal_selesai->locale('id')->translatedFormat('d F Y') }}.
                @elseif ($pengajuan->status === 'ditolak')
                    Pengajuan Anda belum dapat diterima. Lihat catatan admin di bawah.
                @elseif ($pengajuan->status === 'dibatalkan')
                    Pengajuan ini telah Anda batalkan dan tidak lagi diproses oleh admin.
                @else
                    Pengajuan Anda sedang menunggu verifikasi admin. Admin akan memeriksa data dan berkas Anda.
                @endif
            </p>

            @if ($pengajuan->diproses_pada)
                <p class="mt-1.5 type-body-sm">
                    Diperbarui {{ $pengajuan->diproses_pada->locale('id')->translatedFormat('d F Y') }}, {{ $pengajuan->diproses_pada->format('H.i') }} WITA.
                </p>
            @endif
        </x-alert>

        @if ($pengajuan->catatan_admin)
            <x-alert type="info" title="Catatan admin Disperkim">
                <p>{{ $pengajuan->catatan_admin }}</p>
            </x-alert>
        @endif
    </div>

    <div class="grid gap-6 md:grid-cols-2">
        <section class="rounded-none border border-hairline bg-canvas p-6 space-y-3">
            <h2 class="type-subhead text-ink">Informasi pendaftar dan instansi</h2>
            <dl class="divide-y divide-hairline type-body-sm">
                <div class="py-2.5 flex justify-between gap-4"><dt class="text-ink-muted">Nama pendaftar</dt><dd class="font-semibold text-right text-ink">{{ $pengajuan->nama_ketua }}</dd></div>
                <div class="py-2.5 flex justify-between gap-4"><dt class="text-ink-muted">Email</dt><dd class="text-right text-ink">{{ $pengajuan->email_ketua }}</dd></div>
                <div class="py-2.5 flex justify-between gap-4"><dt class="text-ink-muted">Jenjang</dt><dd class="text-right text-ink">{{ $pengajuan->jenjang }}</dd></div>
                <div class="py-2.5 flex justify-between gap-4"><dt class="text-ink-muted">Asal instansi</dt><dd class="font-semibold text-right text-ink">{{ $pengajuan->asal_instansi }}</dd></div>
                <div class="py-2.5 flex justify-between gap-4"><dt class="text-ink-muted">Jurusan atau prodi</dt><dd class="text-right text-ink">{{ $pengajuan->jurusan }}</dd></div>
                <div class="py-2.5 flex justify-between gap-4"><dt class="text-ink-muted">NIS atau NIM</dt><dd class="text-right text-ink tabular-nums">{{ $pengajuan->nomor_induk }}</dd></div>
                <div class="py-2.5 flex justify-between gap-4"><dt class="text-ink-muted">Nomor HP</dt><dd class="text-right text-ink tabular-nums">{{ $pengajuan->no_hp }}</dd></div>
            </dl>
        </section>

        <section class="rounded-none border border-hairline bg-canvas p-6 space-y-3">
            <h2 class="type-subhead text-ink">Bidang dan jadwal PKL</h2>
            <dl class="divide-y divide-hairline type-body-sm">
                <div class="py-2.5 flex justify-between gap-4"><dt class="text-ink-muted">Bidang penempatan</dt><dd class="font-semibold text-right text-ink">{{ $pengajuan->bidang?->nama }}</dd></div>
                <div class="py-2.5 flex justify-between gap-4"><dt class="text-ink-muted">Lokasi ruangan</dt><dd class="text-right text-ink">{{ $pengajuan->bidang?->lokasi_ruangan ?? '-' }}</dd></div>
                <div class="py-2.5 flex justify-between gap-4"><dt class="text-ink-muted">Tanggal mulai</dt><dd class="font-semibold text-right text-ink">{{ $pengajuan->tanggal_mulai->locale('id')->translatedFormat('d F Y') }}</dd></div>
                <div class="py-2.5 flex justify-between gap-4"><dt class="text-ink-muted">Tanggal selesai</dt><dd class="font-semibold text-right text-ink">{{ $pengajuan->tanggal_selesai->locale('id')->translatedFormat('d F Y') }}</dd></div>
                <div class="py-2.5 flex justify-between gap-4"><dt class="text-ink-muted">Durasi</dt><dd class="text-right text-ink tabular-nums">{{ $pengajuan->durasiHari() }} hari kalender</dd></div>
                <div class="py-2.5 flex justify-between gap-4"><dt class="text-ink-muted">Total peserta</dt><dd class="font-semibold text-right text-ink tabular-nums">{{ $pengajuan->jumlahPeserta() }} orang</dd></div>
            </dl>
            @if ($pengajuan->catatan_pendaftar)
                <div class="rounded-none border-l-[3px] border-ink-subtle bg-surface-1 p-3 type-body-sm text-ink-muted">
                    <span class="font-semibold text-ink">Catatan Anda:</span> {{ $pengajuan->catatan_pendaftar }}
                </div>
            @endif
        </section>
    </div>

    {{-- Anggota Kelompok --}}
    @if ($pengajuan->anggotaKelompoks->isNotEmpty())
        <section class="space-y-3">
            <h2 class="type-subhead text-ink">Anggota kelompok ({{ $pengajuan->anggotaKelompoks->count() }} orang)</h2>
            <x-table caption="Daftar anggota kelompok" caption-id="anggota-caption" :caption-hidden="true" :responsive-stack="true">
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
                        <td data-label="NIS atau NIM" class="tabular-nums text-ink">{{ $anggota->nomor_induk }}</td>
                        <td data-label="Jurusan" class="text-ink-muted">{{ $anggota->jurusan ?: '-' }}</td>
                        <td data-label="Nomor HP" class="tabular-nums text-ink-muted">{{ $anggota->no_hp ?: '-' }}</td>
                    </tr>
                @endforeach
            </x-table>
        </section>
    @endif

    {{-- Berkas Terunggah --}}
    <section class="rounded-none border border-hairline bg-canvas p-6 space-y-4">
        <div class="space-y-1">
            <h2 class="type-subhead text-ink">Berkas persyaratan terunggah</h2>
            @if ($pengajuan->isMenunggu())
                <p class="type-body-sm text-ink-muted">
                    Jika admin menandai berkas perlu revisi, unggah ulang file pengganti di bawah sebelum pengajuan diputuskan.
                </p>
            @endif
        </div>
        <div class="divide-y divide-hairline">
            @foreach ($pengajuan->berkasPengajuans as $berkas)
                <div class="py-4 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <p class="type-body-emphasis text-ink">{{ $berkas->jenisLabel() }}</p>
                            <p class="type-body-sm text-ink-muted">{{ $berkas->nama_asli }} ({{ $berkas->ukuranTerformat() }})</p>
                            @if ($berkas->catatan_admin)
                                <p class="mt-1 rounded-none border-l-[3px] {{ $berkas->status_verifikasi === 'perlu_revisi' ? 'border-error bg-error-bg px-3 py-1.5 text-error-text font-semibold' : 'border-ink-subtle bg-surface-1 px-3 py-1.5 text-ink' }} type-body-sm">
                                    Catatan berkas: {{ $berkas->catatan_admin }}
                                </p>
                            @endif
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

                    @if ($pengajuan->canReplaceBerkas($berkas))
                        <form
                            action="{{ route('peserta.riwayat.berkas.replace', [$pengajuan, $berkas]) }}"
                            method="POST"
                            enctype="multipart/form-data"
                            class="grid gap-3 rounded-none border border-hairline bg-surface-1 p-3.5 sm:grid-cols-[1fr_auto] sm:items-end"
                        >
                            @csrf
                            @method('PATCH')
                            <div>
                                <label for="berkas_baru_{{ $berkas->id }}" class="block type-body-emphasis text-ink">
                                    {{ $berkas->status_verifikasi === 'perlu_revisi' ? 'Unggah ulang berkas revisi' : 'Ganti berkas sebelum diperiksa' }}
                                    <span class="font-normal text-ink-muted">(PDF, JPG, PNG, maks 5 MB)</span>
                                </label>
                                <input
                                    id="berkas_baru_{{ $berkas->id }}"
                                    name="berkas_baru"
                                    type="file"
                                    accept=".pdf,.jpg,.jpeg,.png"
                                    required
                                    class="field-input mt-1.5 bg-canvas file:mr-3 file:border-0 file:border-r file:border-hairline file:bg-surface-2 file:px-3 file:py-1.5 file:type-body-sm file:font-semibold file:text-ink"
                                >
                            </div>
                            <x-button type="submit" variant="secondary" size="sm">
                                Unggah ulang berkas
                            </x-button>
                        </form>
                    @endif
                </div>
            @endforeach
        </div>
    </section>
</div>
@endsection

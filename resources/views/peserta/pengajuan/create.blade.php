@extends('layouts.app')

@section('title', 'Formulir Pendaftaran PKL')

@section('content')
@php
    $sections = [
        ['id' => 'bagian-penempatan', 'num' => '1', 'label' => 'Penempatan bidang dan periode PKL'],
        ['id' => 'bagian-pendaftar', 'num' => '2', 'label' => 'Data pendaftar utama'],
        ['id' => 'bagian-anggota', 'num' => '3', 'label' => 'Anggota kelompok'],
        ['id' => 'bagian-berkas', 'num' => '4', 'label' => 'Unggah berkas persyaratan'],
    ];

    $anggotaFields = [
        ['key' => 'nama', 'label' => 'Nama lengkap anggota', 'type' => 'text', 'required' => true],
        ['key' => 'nomor_induk', 'label' => 'NIS atau NIM anggota', 'type' => 'text', 'required' => true],
        ['key' => 'jurusan', 'label' => 'Jurusan atau program studi', 'type' => 'text', 'required' => false],
        ['key' => 'no_hp', 'label' => 'Nomor HP', 'type' => 'tel', 'required' => false],
    ];
@endphp

<div class="space-y-8">
    <div class="border-b border-hairline pb-5 space-y-2">
        <p class="type-caption text-ink-muted">
            <a href="{{ route('peserta.bidang.index') }}" class="text-primary hover:underline">Daftar bidang</a>
            <span aria-hidden="true">/</span>
            <span>Formulir pendaftaran</span>
        </p>
        <h1 class="type-headline text-ink">
            Ajukan pendaftaran PKL
        </h1>
        <p class="max-w-[70ch] type-body text-ink-muted">
            Lengkapi seluruh bagian formulir di bawah ini dalam satu halaman, tambahkan anggota jika mendaftar berkelompok, lalu unggah berkas persyaratan.
        </p>
    </div>

    @if ($pendingPengajuan)
        <x-alert type="warning" title="Pengajuan sebelumnya masih menunggu verifikasi">
            <p>
                Anda masih memiliki pengajuan <strong class="font-semibold text-ink">{{ $pendingPengajuan->kode_pengajuan }}</strong> yang sedang menunggu pemeriksaan admin. Setiap akun peserta hanya dapat memiliki satu pengajuan aktif berstatus Menunggu Verifikasi dalam satu waktu.
            </p>
            <p class="mt-2">
                <a href="{{ route('peserta.riwayat.show', $pendingPengajuan) }}" class="font-semibold text-primary underline">
                    Lihat detail atau batalkan pengajuan {{ $pendingPengajuan->kode_pengajuan }}
                </a>
            </p>
        </x-alert>
    @endif

    {{-- Desktop (>=1056px): dua kolom dengan panel bagian sticky di kiri; Mobile: satu kolom dengan legend bernomor --}}
    <div class="min-[1056px]:grid min-[1056px]:grid-cols-[260px_minmax(0,640px)] min-[1056px]:items-start min-[1056px]:gap-10">
        <aside class="hidden min-[1056px]:block sticky top-24 rounded-none border border-hairline bg-surface-1 p-5" aria-label="Navigasi bagian formulir">
            <p class="type-subhead text-ink">Pendaftaran PKL</p>
            <nav data-section-nav class="mt-4 space-y-1">
                @foreach ($sections as $idx => $sec)
                    <a
                        href="#{{ $sec['id'] }}"
                        data-section-link="{{ $sec['id'] }}"
                        class="flex items-start gap-2.5 border-l-[3px] px-3 py-2.5 type-body-sm transition rounded-none {{ $idx === 0 ? 'border-primary bg-surface-2 font-semibold text-ink' : 'border-transparent text-ink-muted hover:bg-layer-hover hover:text-ink' }}"
                    >
                        <span class="tabular-nums">{{ $sec['num'] }}.</span>
                        <span>{{ $sec['label'] }}</span>
                    </a>
                @endforeach
            </nav>
        </aside>

        <form
            action="{{ route('peserta.pengajuan.store') }}"
            method="POST"
            enctype="multipart/form-data"
            class="max-w-[640px] space-y-10"
            aria-labelledby="form-daftar-heading"
        >
            @csrf
            <h2 id="form-daftar-heading" class="visually-hidden">Formulir Pengajuan PKL</h2>

            {{-- 1. Penempatan Bidang & Periode PKL --}}
            <fieldset id="bagian-penempatan" class="scroll-mt-24 space-y-6">
                <legend class="w-full border-b border-hairline pb-2.5 type-subhead text-ink">
                    1. Penempatan bidang dan periode PKL
                </legend>

                <div>
                    <label for="bidang_id" class="block type-body-emphasis text-ink">
                        Bidang penempatan di Disperkim <span class="font-normal text-ink-muted">(wajib)</span>
                    </label>
                    <span id="bidang-hint" class="mt-1 block type-body-sm text-ink-muted">
                        Pastikan sisa kuota bidang mencukupi untuk total jumlah peserta (ketua dan anggota kelompok).
                    </span>
                    <select
                        id="bidang_id"
                        name="bidang_id"
                        required
                        aria-describedby="bidang-hint"
                        data-error="bidang-error"
                        class="field-input mt-1.5"
                    >
                        <option value="">Pilih bidang penempatan</option>
                        @foreach ($bidangs as $bidang)
                            @php
                                $sisa = $bidang->sisaKuota();
                                $selected = (string) old('bidang_id', $selectedBidangId) === (string) $bidang->id;
                            @endphp
                            <option
                                value="{{ $bidang->id }}"
                                data-sisa="{{ $sisa }}"
                                @selected($selected)
                                @disabled($sisa <= 0)
                            >
                                {{ $bidang->nama }} (Sisa kuota: {{ $sisa }} / {{ $bidang->kuota }} peserta){{ $sisa <= 0 ? ' — Penuh' : '' }}
                            </option>
                        @endforeach
                    </select>
                    <div id="bidang-error" class="field-error-msg">
                        <svg aria-hidden="true" class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                        </svg>
                        <span>Pilih salah satu bidang penempatan PKL yang tersedia.</span>
                    </div>
                    <p data-kuota-warning role="status" class="mt-3 hidden rounded-none border-l-[3px] border-warning bg-warning-bg px-4 py-3 type-body-sm font-semibold text-warning-text"></p>
                </div>

                <div class="grid gap-6 min-[672px]:grid-cols-2">
                    <div>
                        <label for="tanggal_mulai" class="block type-body-emphasis text-ink">
                            Tanggal mulai PKL <span class="font-normal text-ink-muted">(wajib)</span>
                        </label>
                        <span id="tgl-mulai-hint" class="mt-1 block type-body-sm text-ink-muted">Minimal hari ini, maksimal 6 bulan dari hari ini.</span>
                        <input
                            id="tanggal_mulai"
                            name="tanggal_mulai"
                            type="date"
                            min="{{ now()->toDateString() }}"
                            max="{{ now()->addMonthsNoOverflow(6)->toDateString() }}"
                            value="{{ old('tanggal_mulai') }}"
                            required
                            aria-describedby="tgl-mulai-hint"
                            data-error="tgl-mulai-error"
                            class="field-input mt-1.5"
                        >
                        <div id="tgl-mulai-error" class="field-error-msg">
                            <svg aria-hidden="true" class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                            </svg>
                            <span>Masukkan tanggal mulai PKL yang valid.</span>
                        </div>
                    </div>

                    <div>
                        <label for="tanggal_selesai" class="block type-body-emphasis text-ink">
                            Tanggal selesai PKL <span class="font-normal text-ink-muted">(wajib)</span>
                        </label>
                        <span id="tgl-selesai-hint" class="mt-1 block type-body-sm text-ink-muted">Durasi PKL minimal 7 hari dan maksimal 6 bulan.</span>
                        <input
                            id="tanggal_selesai"
                            name="tanggal_selesai"
                            type="date"
                            min="{{ now()->addDay()->toDateString() }}"
                            max="{{ now()->addMonthsNoOverflow(12)->toDateString() }}"
                            value="{{ old('tanggal_selesai') }}"
                            required
                            aria-describedby="tgl-selesai-hint"
                            data-error="tgl-selesai-error"
                            class="field-input mt-1.5"
                        >
                        <div id="tgl-selesai-error" class="field-error-msg">
                            <svg aria-hidden="true" class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                            </svg>
                            <span>Masukkan tanggal selesai setelah tanggal mulai PKL.</span>
                        </div>
                    </div>
                </div>
            </fieldset>

            {{-- 2. Data Pendaftar Utama --}}
            <fieldset id="bagian-pendaftar" class="scroll-mt-24 space-y-6">
                <legend class="w-full border-b border-hairline pb-2.5 type-subhead text-ink">
                    2. Data pendaftar utama
                </legend>

                <x-input
                    id="nama_ketua"
                    name="nama_ketua"
                    label="Nama lengkap"
                    :value="$user->name"
                    error="Masukkan nama lengkap sesuai identitas resmi."
                    required
                    autocomplete="name"
                />

                <x-input
                    id="email_ketua"
                    name="email_ketua"
                    type="email"
                    label="Email aktif"
                    :value="$user->email"
                    error="Masukkan alamat email yang valid (contoh: nama@domain.com)."
                    required
                    autocomplete="email"
                    autocorrect="off"
                    autocapitalize="none"
                    spellcheck="false"
                />

                <div>
                    <span class="block type-body-emphasis text-ink">
                        Jenjang pendidikan <span class="font-normal text-ink-muted">(wajib)</span>
                    </span>
                    <div class="mt-2.5 flex flex-wrap gap-6">
                        <label class="inline-flex items-center gap-3 type-body text-ink cursor-pointer">
                            <input type="radio" name="jenjang" value="SMK" @checked(old('jenjang', 'SMK') === 'SMK') required class="field-check">
                            <span>Siswa SMK</span>
                        </label>
                        <label class="inline-flex items-center gap-3 type-body text-ink cursor-pointer">
                            <input type="radio" name="jenjang" value="Mahasiswa" @checked(old('jenjang') === 'Mahasiswa') required class="field-check">
                            <span>Mahasiswa</span>
                        </label>
                    </div>
                </div>

                <x-input
                    id="asal_instansi"
                    name="asal_instansi"
                    label="Nama sekolah atau perguruan tinggi"
                    placeholder="Contoh: SMK Negeri 1 Samarinda"
                    error="Masukkan nama sekolah atau perguruan tinggi asal Anda."
                    required
                />

                <x-input
                    id="jurusan"
                    name="jurusan"
                    label="Jurusan atau program studi"
                    placeholder="Contoh: Teknik Komputer dan Jaringan"
                    error="Masukkan jurusan atau program studi Anda."
                    required
                />

                <div class="grid gap-6 min-[672px]:grid-cols-2">
                    <x-input
                        id="nomor_induk"
                        name="nomor_induk"
                        label="NIS atau NIM"
                        error="Masukkan NIS atau NIM yang terdaftar."
                        required
                        autocorrect="off"
                        spellcheck="false"
                    />

                    <x-input
                        id="no_hp"
                        name="no_hp"
                        type="tel"
                        label="Nomor HP atau WhatsApp aktif"
                        hint="Gunakan nomor aktif 10–13 digit yang dapat dihubungi petugas."
                        placeholder="Contoh: 081234567890"
                        error="Nomor HP wajib diisi dengan format angka yang benar."
                        required
                        inputmode="tel"
                        autocomplete="tel"
                    />
                </div>

                <x-textarea
                    id="catatan_pendaftar"
                    name="catatan_pendaftar"
                    label="Catatan tambahan untuk admin (opsional)"
                    maxlength="1000"
                />
            </fieldset>

            {{-- 3. Anggota Kelompok --}}
            <fieldset id="bagian-anggota" class="scroll-mt-24 space-y-5">
                <legend class="w-full border-b border-hairline pb-2.5 type-subhead text-ink">
                    3. Anggota kelompok (opsional jika mendaftar bersama teman)
                </legend>

                <div class="flex flex-wrap items-center justify-between gap-3 rounded-none border border-hairline bg-surface-1 p-4">
                    <div class="type-body-sm text-ink">
                        Total peserta dalam pengajuan ini:
                        <strong data-peserta-total class="font-semibold text-ink">1 orang (1 Pendaftar + 0 Anggota)</strong>
                    </div>
                    <x-button type="button" variant="secondary" size="sm" data-anggota-add>
                        Tambah anggota kelompok
                    </x-button>
                </div>

                <div data-anggota-list class="space-y-4">
                    @foreach (old('anggota', []) as $idx => $member)
                        <div data-anggota-row class="rounded-none border border-hairline bg-surface-1 p-5 space-y-4">
                            <div class="flex items-center justify-between border-b border-hairline pb-2.5">
                                <span data-anggota-number class="type-body-emphasis text-ink">Anggota #{{ $idx + 1 }}</span>
                                <button type="button" data-anggota-remove class="type-body-sm font-semibold text-error-text hover:underline cursor-pointer">Hapus</button>
                            </div>
                            <div class="grid gap-4 min-[672px]:grid-cols-2">
                                @foreach ($anggotaFields as $f)
                                    <div>
                                        <label data-for-field="{{ $f['key'] }}" for="anggota_{{ $idx }}_{{ $f['key'] }}" class="block type-body-emphasis text-ink">
                                            {{ $f['label'] }}
                                            <span class="font-normal text-ink-muted">{{ $f['required'] ? '(wajib)' : '(opsional)' }}</span>
                                        </label>
                                        <input
                                            id="anggota_{{ $idx }}_{{ $f['key'] }}"
                                            data-field="{{ $f['key'] }}"
                                            name="anggota[{{ $idx }}][{{ $f['key'] }}]"
                                            type="{{ $f['type'] }}"
                                            value="{{ $member[$f['key']] ?? '' }}"
                                            @required($f['required'])
                                            class="field-input mt-1.5 bg-canvas"
                                        >
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>

                <template id="anggota-row-template">
                    <div data-anggota-row class="rounded-none border border-hairline bg-surface-1 p-5 space-y-4">
                        <div class="flex items-center justify-between border-b border-hairline pb-2.5">
                            <span data-anggota-number class="type-body-emphasis text-ink">Anggota</span>
                            <button type="button" data-anggota-remove class="type-body-sm font-semibold text-error-text hover:underline cursor-pointer">Hapus</button>
                        </div>
                        <div class="grid gap-4 min-[672px]:grid-cols-2">
                            @foreach ($anggotaFields as $f)
                                <div>
                                    <label data-for-field="{{ $f['key'] }}" class="block type-body-emphasis text-ink">
                                        {{ $f['label'] }}
                                        <span class="font-normal text-ink-muted">{{ $f['required'] ? '(wajib)' : '(opsional)' }}</span>
                                    </label>
                                    <input
                                        data-field="{{ $f['key'] }}"
                                        type="{{ $f['type'] }}"
                                        @required($f['required'])
                                        class="field-input mt-1.5 bg-canvas"
                                    >
                                </div>
                            @endforeach
                        </div>
                    </div>
                </template>
            </fieldset>

            {{-- 4. Unggah Berkas Persyaratan --}}
            <fieldset id="bagian-berkas" class="scroll-mt-24 space-y-6">
                <legend class="w-full border-b border-hairline pb-2.5 type-subhead text-ink">
                    4. Unggah berkas persyaratan
                </legend>
                <p class="type-body-sm text-ink-muted">
                    Format yang diterima: <strong class="font-semibold text-ink">PDF, JPG, JPEG, atau PNG</strong> dengan ukuran maksimal <strong class="font-semibold text-ink">5 MB</strong> per berkas.
                </p>

                <div>
                    <label for="surat_pengantar" class="block type-body-emphasis text-ink">
                        Surat pengantar resmi sekolah atau kampus <span class="font-normal text-ink-muted">(wajib)</span>
                    </label>
                    <span class="mt-1 block type-body-sm text-ink-muted">Format PDF, JPG, JPEG, atau PNG, maksimal 5 MB.</span>
                    <input
                        id="surat_pengantar"
                        name="surat_pengantar"
                        type="file"
                        accept=".pdf,.jpg,.jpeg,.png"
                        required
                        data-file-preview="surat-preview"
                        data-error="surat-error"
                        class="field-input mt-1.5 px-3 py-2.5 type-body-sm text-ink file:mr-4 file:border-0 file:bg-ink file:px-4 file:py-2 file:type-body-sm file:font-semibold file:text-inverse-ink cursor-pointer"
                    >
                    <p id="surat-preview" class="mt-2 rounded-none border border-hairline bg-canvas px-3 py-2 type-body-sm text-ink-muted">Belum ada berkas dipilih</p>
                    <div id="surat-error" class="field-error-msg">
                        <svg aria-hidden="true" class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                        </svg>
                        <span>Unggah Surat Pengantar resmi berformat PDF, JPG, JPEG, atau PNG.</span>
                    </div>
                </div>

                <div>
                    <label for="proposal_cv" class="block type-body-emphasis text-ink">
                        Proposal PKL atau CV <span class="font-normal text-ink-muted">(opsional)</span>
                    </label>
                    <span class="mt-1 block type-body-sm text-ink-muted">Format PDF, JPG, JPEG, atau PNG, maksimal 5 MB.</span>
                    <input
                        id="proposal_cv"
                        name="proposal_cv"
                        type="file"
                        accept=".pdf,.jpg,.jpeg,.png"
                        data-file-preview="proposal-preview"
                        class="field-input mt-1.5 px-3 py-2.5 type-body-sm text-ink file:mr-4 file:border-0 file:bg-ink file:px-4 file:py-2 file:type-body-sm file:font-semibold file:text-inverse-ink cursor-pointer"
                    >
                    <p id="proposal-preview" class="mt-2 rounded-none border border-hairline bg-canvas px-3 py-2 type-body-sm text-ink-muted">Belum ada berkas dipilih</p>
                </div>

                <div>
                    <label for="kartu_identitas" class="block type-body-emphasis text-ink">
                        Kartu pelajar atau KTM <span class="font-normal text-ink-muted">(opsional)</span>
                    </label>
                    <span class="mt-1 block type-body-sm text-ink-muted">Format PDF, JPG, JPEG, atau PNG, maksimal 5 MB.</span>
                    <input
                        id="kartu_identitas"
                        name="kartu_identitas"
                        type="file"
                        accept=".pdf,.jpg,.jpeg,.png"
                        data-file-preview="ktm-preview"
                        class="field-input mt-1.5 px-3 py-2.5 type-body-sm text-ink file:mr-4 file:border-0 file:bg-ink file:px-4 file:py-2 file:type-body-sm file:font-semibold file:text-inverse-ink cursor-pointer"
                    >
                    <p id="ktm-preview" class="mt-2 rounded-none border border-hairline bg-canvas px-3 py-2 type-body-sm text-ink-muted">Belum ada berkas dipilih</p>
                </div>
            </fieldset>

            <div class="flex flex-wrap items-center justify-end gap-3 border-t border-hairline pt-6">
                <x-button variant="tertiary" :href="route('peserta.bidang.index')">
                    Batal
                </x-button>
                <x-button type="submit" variant="primary">
                    Kirim pengajuan PKL
                </x-button>
            </div>
        </form>
    </div>
</div>

<script nonce="{{ Vite::cspNonce() }}">
    document.addEventListener('DOMContentLoaded', () => {
        const nav = document.querySelector('[data-section-nav]');
        if (!nav || !('IntersectionObserver' in window)) return;

        const links = Array.from(nav.querySelectorAll('a[data-section-link]'));

        const setActive = (id) => {
            links.forEach((link) => {
                const match = link.getAttribute('data-section-link') === id;
                link.classList.toggle('border-primary', match);
                link.classList.toggle('bg-surface-2', match);
                link.classList.toggle('font-semibold', match);
                link.classList.toggle('text-ink', match);
                link.classList.toggle('border-transparent', !match);
                link.classList.toggle('text-ink-muted', !match);
            });
        };

        const observer = new IntersectionObserver((entries) => {
            const visible = entries.find((entry) => entry.isIntersecting);
            if (visible?.target?.id) {
                setActive(visible.target.id);
            }
        }, { rootMargin: '-20% 0px -65% 0px', threshold: 0 });

        links.forEach((link) => {
            const target = document.getElementById(link.getAttribute('data-section-link'));
            if (target) observer.observe(target);
            link.addEventListener('click', () => setActive(link.getAttribute('data-section-link')));
        });
    });
</script>
@endsection

<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Bidang;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * KF-13: Pengelolaan master data bidang di Disperkim Kota Samarinda oleh Super Admin.
 */
class BidangController extends Controller
{
    public function index(): View
    {
        $bidangs = Bidang::query()
            ->withCount('pengajuans')
            ->withPesertaCounts()
            ->orderBy('nama')
            ->get();

        return view('superadmin.bidang.index', compact('bidangs'));
    }

    public function create(): View
    {
        return view('superadmin.bidang.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'kode' => Str::upper(Str::slug((string) $request->input('kode'), '-')),
        ]);

        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:40', Rule::unique('bidangs', 'kode')],
            'nama' => ['required', 'string', 'max:150'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
            'lokasi_ruangan' => ['nullable', 'string', 'max:150'],
            'kuota' => ['required', 'integer', 'min:0', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'kode.required' => 'Kode bidang wajib diisi.',
            'kode.unique' => 'Kode bidang sudah digunakan.',
            'nama.required' => 'Nama bidang wajib diisi.',
        ]);

        $bidang = Bidang::create([
            'kode' => $validated['kode'],
            'nama' => $validated['nama'],
            'deskripsi' => $validated['deskripsi'] ?? null,
            'lokasi_ruangan' => $validated['lokasi_ruangan'] ?? null,
            'kuota' => $validated['kuota'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        AuditLogger::log(
            'bidang.created',
            "Bidang baru '{$bidang->nama}' ({$bidang->kode}) ditambahkan dengan kuota {$bidang->kuota} peserta.",
            $bidang,
            ['kode' => $bidang->kode, 'nama' => $bidang->nama, 'kuota' => $bidang->kuota]
        );

        return redirect()
            ->route('superadmin.bidang.index')
            ->with('success', "Bidang '{$bidang->nama}' berhasil ditambahkan.");
    }

    public function edit(Bidang $bidang): View
    {
        return view('superadmin.bidang.edit', compact('bidang'));
    }

    public function update(Request $request, Bidang $bidang): RedirectResponse
    {
        $request->merge([
            'kode' => Str::upper(Str::slug((string) $request->input('kode'), '-')),
        ]);

        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:40', Rule::unique('bidangs', 'kode')->ignore($bidang->id)],
            'nama' => ['required', 'string', 'max:150'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
            'lokasi_ruangan' => ['nullable', 'string', 'max:150'],
            'kuota' => ['required', 'integer', 'min:0', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $terisi = $bidang->freshPesertaDiterimaCount();
        if ($validated['kuota'] < $terisi) {
            return back()
                ->withInput()
                ->withErrors(['kuota' => "Kuota tidak boleh lebih kecil dari {$terisi} peserta yang sudah diterima pada bidang ini."]);
        }

        $oldData = $bidang->only(['kode', 'nama', 'kuota', 'is_active']);

        $bidang->update([
            'kode' => $validated['kode'],
            'nama' => $validated['nama'],
            'deskripsi' => $validated['deskripsi'] ?? null,
            'lokasi_ruangan' => $validated['lokasi_ruangan'] ?? null,
            'kuota' => $validated['kuota'],
            'is_active' => $request->boolean('is_active'),
        ]);

        AuditLogger::log(
            'bidang.updated',
            "Data bidang '{$bidang->nama}' ({$bidang->kode}) diperbarui.",
            $bidang,
            ['before' => $oldData, 'after' => $bidang->only(['kode', 'nama', 'kuota', 'is_active'])]
        );

        return redirect()
            ->route('superadmin.bidang.index')
            ->with('success', "Data bidang '{$bidang->nama}' berhasil diperbarui.");
    }

    public function destroy(Bidang $bidang): RedirectResponse
    {
        if ($bidang->pengajuans()->exists()) {
            return back()->with('error', "Bidang '{$bidang->nama}' tidak dapat dihapus karena sudah memiliki riwayat pengajuan PKL. Nonaktifkan status bidang jika tidak lagi menerima peserta.");
        }

        $nama = $bidang->nama;
        $kode = $bidang->kode;
        $bidangId = $bidang->id;
        $bidang->delete();

        AuditLogger::log(
            'bidang.deleted',
            "Bidang '{$nama}' ({$kode}) dihapus dari daftar bidang Disperkim.",
            null,
            ['bidang_id' => $bidangId, 'kode' => $kode, 'nama' => $nama]
        );

        return redirect()
            ->route('superadmin.bidang.index')
            ->with('success', "Bidang '{$nama}' berhasil dihapus.");
    }
}

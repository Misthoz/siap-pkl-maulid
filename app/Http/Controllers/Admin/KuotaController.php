<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bidang;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * KF-11: Pengaturan jumlah maksimal peserta (kuota) tiap bidang oleh Admin Instansi & Super Admin.
 */
class KuotaController extends Controller
{
    public function index(): View
    {
        $bidangs = Bidang::query()
            ->withPesertaCounts()
            ->orderBy('nama')
            ->get();

        return view('admin.kuota.index', compact('bidangs'));
    }

    public function update(Request $request, Bidang $bidang): RedirectResponse
    {
        $validated = $request->validate([
            'kuota' => ['required', 'integer', 'min:0', 'max:500'],
        ], [
            'kuota.required' => 'Kuota wajib diisi.',
            'kuota.integer' => 'Kuota harus berupa angka bulat.',
            'kuota.min' => 'Kuota minimal 0.',
            'kuota.max' => 'Kuota maksimal 500.',
        ]);

        DB::transaction(function () use ($bidang, $validated) {
            $lockedBidang = Bidang::query()->whereKey($bidang->id)->lockForUpdate()->firstOrFail();
            $terisi = $lockedBidang->freshPesertaDiterimaCount();

            if ($validated['kuota'] < $terisi) {
                throw ValidationException::withMessages([
                    'kuota' => "Kuota {$lockedBidang->nama} tidak dapat ditetapkan menjadi {$validated['kuota']} karena sudah ada {$terisi} peserta berstatus Diterima.",
                ]);
            }

            $oldKuota = $lockedBidang->kuota;
            $lockedBidang->update(['kuota' => $validated['kuota']]);

            AuditLogger::log(
                'kuota.updated',
                "Kuota {$lockedBidang->nama} diubah dari {$oldKuota} menjadi {$validated['kuota']} peserta.",
                $lockedBidang,
                [
                    'bidang_nama' => $lockedBidang->nama,
                    'old_kuota' => $oldKuota,
                    'new_kuota' => (int) $validated['kuota'],
                ]
            );
        });

        return back()->with('success', "Kuota {$bidang->nama} berhasil diperbarui.");
    }
}

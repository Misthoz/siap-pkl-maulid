<?php

namespace App\Http\Controllers\Peserta;

use App\Http\Controllers\Controller;
use App\Models\Bidang;
use Illuminate\View\View;

/**
 * KF-02: Daftar bidang PKL yang tersedia di Disperkim beserta informasi kuota.
 */
class BidangController extends Controller
{
    public function index(): View
    {
        $bidangs = Bidang::query()
            ->where('is_active', true)
            ->withPesertaCounts()
            ->orderBy('nama')
            ->get();

        return view('peserta.bidang.index', compact('bidangs'));
    }
}

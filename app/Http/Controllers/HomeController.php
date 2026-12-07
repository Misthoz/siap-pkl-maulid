<?php

namespace App\Http\Controllers;

use App\Models\Bidang;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $bidangs = Bidang::query()
            ->where('is_active', true)
            ->withPesertaCounts()
            ->orderBy('nama')
            ->get();

        return view('welcome', compact('bidangs'));
    }
}

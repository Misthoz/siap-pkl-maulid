<?php

namespace App\Http\Controllers;

use App\Models\BerkasPengajuan;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * KF-05 & KF-10: Akses berkas pendaftaran secara aman (pemilik pengajuan atau Admin/Super Admin).
 */
class BerkasDownloadController extends Controller
{
    public function show(Request $request, BerkasPengajuan $berkas): StreamedResponse
    {
        $berkas->loadMissing('pengajuan');
        $user = Auth::user();

        $allowed = $user && ($user->isAdmin() || $berkas->pengajuan->user_id === $user->id);
        abort_unless($allowed, 404, 'Berkas tidak ditemukan.');

        abort_unless(Storage::disk('local')->exists($berkas->path), 404, 'File berkas tidak ditemukan di penyimpanan.');

        $fullPath = Storage::disk('local')->path($berkas->path);
        $detectedMime = BerkasPengajuan::detectStoredMimeType($fullPath, $berkas->mime_type);
        $isSafeInline = BerkasPengajuan::isSafeInlineMime($detectedMime);
        $isDownload = $request->boolean('download') || ! $isSafeInline;

        $safeFilename = basename(str_replace(['"', "\r", "\n", '\\', '/', '%'], '', $berkas->nama_asli));
        $asciiFilename = trim((string) preg_replace('/[^\x20-\x7E]/', '_', $safeFilename)) ?: 'berkas-'.$berkas->id;

        AuditLogger::log(
            $isDownload ? 'berkas.downloaded' : 'berkas.viewed',
            ($isDownload ? 'Mengunduh' : 'Membuka')." berkas {$berkas->jenisLabel()} ({$safeFilename}) pada pengajuan ".($berkas->pengajuan->kode_pengajuan ?? '#'.$berkas->pengajuan_id).'.',
            $berkas,
            [
                'pengajuan_id' => $berkas->pengajuan_id,
                'kode_pengajuan' => $berkas->pengajuan->kode_pengajuan,
                'jenis_berkas' => $berkas->jenis_berkas,
                'mime_type' => $detectedMime ?? $berkas->mime_type,
                'forced_download' => ! $isSafeInline,
            ],
            $user
        );

        $securityHeaders = [
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "sandbox; default-src 'none'",
        ];

        if ($isDownload) {
            return Storage::disk('local')->download($berkas->path, $asciiFilename, array_merge($securityHeaders, [
                'Content-Type' => $isSafeInline ? $detectedMime : 'application/octet-stream',
            ]));
        }

        return Storage::disk('local')->response($berkas->path, $asciiFilename, array_merge($securityHeaders, [
            'Content-Type' => $detectedMime,
            'Content-Disposition' => 'inline; filename="'.$asciiFilename.'"',
        ]));
    }
}

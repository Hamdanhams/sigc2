<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\RekonsiliasiDokumen;
use Illuminate\Support\Facades\Storage;

class RekonsiliasiController extends Controller
{
    /**
     * Semua dokumen Rekonsiliasi (aplikasi menyaring per periode).
     * Urut abjad/angka alami pada judul: "W-2" sebelum "W-10".
     */
    public function index()
    {
        $daftar = RekonsiliasiDokumen::all()
            ->sort(fn($a, $b) => strnatcasecmp($a->judul, $b->judul))
            ->values()
            ->map(fn(RekonsiliasiDokumen $d) => [
                'id' => $d->id,
                'periode' => $d->periode,
                'judul' => $d->judul,
                'ukuran' => $d->ukuran,
                'download_url' => route('api.rekonsiliasi.download', $d->id),
                'updated_at' => $d->updated_at,
            ]);

        return response()->json($daftar);
    }

    public function download(int $id)
    {
        $dokumen = RekonsiliasiDokumen::findOrFail($id);
        $disk = Storage::disk('local');

        if (!$dokumen->file_pdf || !$disk->exists($dokumen->file_pdf)) {
            return response()->json(['message' => 'File tidak ditemukan'], 404);
        }

        return response()->file($disk->path($dokumen->file_pdf), [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="rekonsiliasi-' . $dokumen->id . '.pdf"',
        ]);
    }
}

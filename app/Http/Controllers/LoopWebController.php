<?php

namespace App\Http\Controllers;

use App\Models\LoopSampel;
use App\Services\GeolensLinkService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Halaman web GeoLens (/geolens/{kode}). Pencocokan foto berjalan di browser; server hanya menyajikan halaman dan model. */
class LoopWebController extends Controller
{
    public function halaman(Request $request, GeolensLinkService $links, string $kode)
    {
        $link = $links->cariAktif($kode);

        if (!$link) {
            return $this->nonaktif();
        }

        $links->catatBuka($link, $request->userAgent());

        // no-store: setelah link mati, halaman tidak boleh terbuka lagi dari simpanan browser.
        // no-referrer: kode di alamat jangan ikut terkirim ke situs lain (CDN).
        return response()
            ->view('geolens', ['modelVersi' => LoopSampel::MODEL_VERSI])
            ->header('Cache-Control', 'no-store, private')
            ->header('Referrer-Policy', 'no-referrer');
    }

    /** Alamat tanpa kode, atau link yang salah, kedaluwarsa, maupun dimatikan. */
    public function nonaktif()
    {
        return response()
            ->view('geolens-nonaktif', [], 404)
            ->header('Cache-Control', 'no-store, private');
    }

    /** Foto sampel referensi (hanya tampil saat pengguna menekan "Lihat foto referensi"). */
    public function foto(string $code)
    {
        $sampel = LoopSampel::where('code', $code)->first();
        $disk = Storage::disk('public');

        if (!$sampel || !$sampel->foto || !$disk->exists($sampel->foto)) {
            abort(404);
        }

        return response()->file($disk->path($sampel->foto), [
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    /**
     * Model ONNX (sama dengan yang dibundel di aplikasi). Versi ada di URL, jadi boleh di-cache
     * browser selamanya; ganti model = ganti MODEL_VERSI = URL baru.
     */
    public function model(string $versi)
    {
        $path = config('loop.model');

        if ($versi !== LoopSampel::MODEL_VERSI || !is_file($path)) {
            abort(404);
        }

        return response()->file($path, [
            'Content-Type' => 'application/octet-stream',
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
    }
}

<?php

namespace App\Services;

use App\Models\Tamu;
use Illuminate\Http\Request;

/**
 * Tamu masuk tanpa password dan HANYA boleh membaca daftar di bawah. Apa pun yang tidak
 * terdaftar ditolak, jadi rute baru otomatis tertutup untuk Tamu sampai ditambahkan di sini.
 */
class TamuService
{
    private const BOLEH_DIBACA = [
        'api/me',
        'api/master/fronts',
        'api/peta',
        'api/peta/{id}/download',
        'api/peta-block-model',
        'api/peta-block-model/{id}/download',
        'api/peta-block-model/{id}/sebaran',
        'api/section',
        'api/section/{id}/download',
        'api/rekonsiliasi',
        'api/rekonsiliasi/{id}/download',
        'api/arsip/produksi',
        'api/arsip/produksi/{id}/pdf',
        'api/arsip/produksi/tanggal/{tanggal}/pdf',
        'api/arsip/fsbs',
        'api/arsip/fsbs/pdf',
    ];

    public function aktif(): bool
    {
        return (bool) config('tamu.aktif');
    }

    public function buatToken(): string
    {
        $tamu = Tamu::query()->first() ?? Tamu::create(['nama' => 'Tamu']);

        // Tiap perangkat mendapat token sendiri; buang yang sudah lama tidak dipakai.
        $batas = now()->subDays(90);
        $tamu->tokens()
            ->where(fn($q) => $q->where('last_used_at', '<', $batas)
                ->orWhere(fn($q) => $q->whereNull('last_used_at')->where('created_at', '<', $batas)))
            ->delete();

        return $tamu->createToken('flutter-tamu')->plainTextToken;
    }

    public function bolehMengakses(Request $request): bool
    {
        $uri = $request->route()?->uri();

        // Keluar selalu boleh, termasuk saat akses Tamu sudah dimatikan.
        if ($request->isMethod('POST') && $uri === 'api/logout') {
            return true;
        }

        return $this->aktif()
            && ($request->isMethod('GET') || $request->isMethod('HEAD'))
            && in_array($uri, self::BOLEH_DIBACA, true);
    }
}

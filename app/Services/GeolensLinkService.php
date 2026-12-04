<?php

namespace App\Services;

use App\Models\GeolensLink;
use Illuminate\Support\Str;

/** Aturan link web GeoLens. Alamat tanpa kode (/geolens, /loop) selalu tertutup. */
class GeolensLinkService
{
    public const HARI_BAWAAN = 2;

    /** Link tetap tim; dibuat otomatis saat pertama kali dibutuhkan. */
    public function linkTim(): GeolensLink
    {
        return GeolensLink::firstWhere('jenis', 'tim')
            ?? GeolensLink::create(['jenis' => 'tim', 'kode' => $this->kodeTim()]);
    }

    /** Ubah akhiran alamat tim; alamat yang lama langsung tidak berlaku. */
    public function ubahLinkTim(string $kode): GeolensLink
    {
        $link = $this->linkTim();

        if ($link->kode !== $kode) {
            $link->update(['kode' => $kode, 'jumlah_dibuka' => 0, 'terakhir_dibuka' => null]);
        }

        return $link;
    }

    public function buatSebar(?string $keterangan, int $hari): GeolensLink
    {
        return GeolensLink::create([
            'jenis' => 'sebar',
            'kode' => Str::random(10),
            'keterangan' => $keterangan,
            'berlaku_sampai' => now()->addDays($hari),
        ]);
    }

    /** Tambah masa aktif dari batas yang sekarang (atau dari saat ini bila sudah lewat), lalu hidupkan lagi. */
    public function perpanjang(GeolensLink $link, int $hari): void
    {
        $dari = $link->berlaku_sampai?->isFuture() ? $link->berlaku_sampai->copy() : now();
        $link->update(['berlaku_sampai' => $dari->addDays($hari), 'dimatikan_pada' => null]);
    }

    public function matikan(GeolensLink $link): void
    {
        $link->update(['dimatikan_pada' => now()]);
    }

    public function cariAktif(string $kode): ?GeolensLink
    {
        $link = GeolensLink::firstWhere('kode', $kode);

        // Bandingkan persis: pencarian database tidak membedakan huruf besar dan kecil.
        return $link && $link->kode === $kode && $link->status === 'aktif' ? $link : null;
    }

    /** Hitung pembukaan; robot pratinjau (WhatsApp, Telegram, dll) tidak ikut dihitung. */
    public function catatBuka(GeolensLink $link, ?string $userAgent): void
    {
        if (preg_match('/bot|crawler|spider|preview|facebookexternalhit|^WhatsApp/i', (string) $userAgent)) {
            return;
        }

        $link->increment('jumlah_dibuka', 1, ['terakhir_dibuka' => now()]);
    }

    /** Akhiran acak untuk link tim (sulit ditebak). */
    public function kodeTim(): string
    {
        return 'tim-' . Str::random(12);
    }
}

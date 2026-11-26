<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/** Arsip PDF Rekonsiliasi per periode. Pola sama dengan SectionDokumen. */
class RekonsiliasiDokumen extends Model
{
    public const PERIODE = [
        'mingguan' => 'Mingguan',
        'bulanan' => 'Bulanan',
        'triwulan' => 'Triwulan',
    ];

    protected $fillable = ['periode', 'judul', 'file_pdf', 'ukuran'];

    protected static function booted(): void
    {
        // Ukuran file dicatat otomatis supaya aplikasi bisa menampilkannya.
        static::saving(function (RekonsiliasiDokumen $d) {
            if ($d->file_pdf && Storage::disk('local')->exists($d->file_pdf)) {
                $d->ukuran = Storage::disk('local')->size($d->file_pdf);
            }
        });

        // Ganti file -> file lama dihapus.
        static::updated(function (RekonsiliasiDokumen $d) {
            $lama = $d->getOriginal('file_pdf');
            if ($lama && $lama !== $d->file_pdf) {
                Storage::disk('local')->delete($lama);
            }
        });

        static::deleted(function (RekonsiliasiDokumen $d) {
            if ($d->file_pdf) {
                Storage::disk('local')->delete($d->file_pdf);
            }
        });
    }
}

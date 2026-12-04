<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Alamat web GeoLens: satu link tetap untuk tim ('tim') dan link berbatas waktu ('sebar'). */
class GeolensLink extends Model
{
    protected $fillable = [
        'jenis', 'kode', 'keterangan', 'berlaku_sampai', 'dimatikan_pada', 'jumlah_dibuka', 'terakhir_dibuka',
    ];

    protected $attributes = ['jumlah_dibuka' => 0];

    protected $casts = [
        'berlaku_sampai' => 'datetime',
        'dimatikan_pada' => 'datetime',
        'terakhir_dibuka' => 'datetime',
    ];

    public function getUrlAttribute(): string
    {
        return url('geolens/' . $this->kode);
    }

    public function getStatusAttribute(): string
    {
        if ($this->dimatikan_pada !== null) {
            return 'dimatikan';
        }

        return $this->berlaku_sampai !== null && $this->berlaku_sampai->isPast() ? 'kedaluwarsa' : 'aktif';
    }
}

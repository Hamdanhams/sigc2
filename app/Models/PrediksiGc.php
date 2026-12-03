<?php

namespace App\Models;

use App\Services\PrediksiGcService;
use Illuminate\Database\Eloquent\Model;

/** Hasil prediksi tim GC per Personil per bulan. "Tidak sesuai" selalu = data - sesuai, tidak disimpan. */
class PrediksiGc extends Model
{
    protected $fillable = [
        'personil_id',
        'bulan', // 'Y-m-01'
        'jumlah_data',
        'jumlah_sesuai',
    ];

    protected $casts = [
        'jumlah_data' => 'integer',
        'jumlah_sesuai' => 'integer',
    ];

    public function personil()
    {
        return $this->belongsTo(Personil::class);
    }

    public function getJumlahTidakSesuaiAttribute(): int
    {
        return max(0, $this->jumlah_data - $this->jumlah_sesuai);
    }

    public function getPersentaseAttribute(): float
    {
        return PrediksiGcService::persentase($this->jumlah_sesuai, $this->jumlah_data);
    }
}

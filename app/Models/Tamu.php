<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Laravel\Sanctum\HasApiTokens;

/** Akun bersama untuk "Masuk sebagai Tamu". Hak aksesnya dibatasi middleware BatasiTamu. */
class Tamu extends Model
{
    use HasApiTokens;

    protected $fillable = ['nama'];
}

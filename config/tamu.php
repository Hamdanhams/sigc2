<?php

return [
    // Masuk sebagai Tamu di aplikasi (tanpa password, hanya melihat).
    // Matikan dengan TAMU_AKTIF=false di .env lalu "php artisan optimize".
    'aktif' => env('TAMU_AKTIF', true),
];

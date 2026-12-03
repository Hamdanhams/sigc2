<?php

namespace App\Http\Middleware;

use App\Models\Tamu;
use App\Services\TamuService;
use Closure;
use Illuminate\Http\Request;

class BatasiTamu
{
    public function __construct(private TamuService $tamu)
    {
    }

    public function handle(Request $request, Closure $next)
    {
        if ($request->user() instanceof Tamu && !$this->tamu->bolehMengakses($request)) {
            abort(403, $this->tamu->aktif() ? 'Akun Tamu hanya untuk melihat' : 'Akses Tamu sedang dinonaktifkan');
        }

        return $next($request);
    }
}

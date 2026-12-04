<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Personil;
use App\Services\SerahTerimaService;
use Illuminate\Http\Request;

class SerahTerimaController extends Controller
{
    public function index(Request $request, SerahTerimaService $serahTerima)
    {
        abort_unless($request->user() instanceof Personil, 403, 'Serah Terima hanya untuk Personil');

        return response()->json($serahTerima->data());
    }
}

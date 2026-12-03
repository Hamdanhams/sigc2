<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\PrediksiGcService;
use Illuminate\Http\Request;

class PrediksiGcController extends Controller
{
    public function index(Request $request, PrediksiGcService $prediksi)
    {
        abort_unless(
            $prediksi->bolehAkses($request->user()),
            403,
            'Prediksi GC hanya untuk Personil, Pengawas, dan Work Unit Head'
        );
        $data = $request->validate(['bulan' => 'required|date_format:Y-m']);

        return response()->json($prediksi->daftar($request->user(), $data['bulan']));
    }
}

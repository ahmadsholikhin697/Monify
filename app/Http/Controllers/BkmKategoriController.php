<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

class BkmKategoriController extends Controller
{
    public function getJenis()
    {
        try {
            // Ambil data kategori dari tabel AIS_JENIS
            $data = DB::connection('oracle')
                ->table('AIS_JENIS')
                ->select('ID', 'JENIS')
                ->orderBy('JENIS', 'asc')
                ->get();

            return response()->json($data);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Gagal mengambil data kategori: ' . $e->getMessage()
            ], 500);
        }
    }
}

<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DivisiController extends Controller
{
    public function getDivisi($estate)
    {
        try {
            // ambil data divisi berdasarkan ESTATEID
            $divisi = DB::table('MASTER_DIVISI')
                ->select('KODE', 'DIVISI', 'ESTATEID')
                ->where('ESTATEID', $estate)
                ->orderBy('DIVISI', 'asc')
                ->get();

            return response()->json($divisi);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function getNamaDivisi($estate, $kode)
    {
        try {
            $divisi = DB::table('MASTER_DIVISI')
                ->where('ESTATEID', $estate)
                ->where('KODE', $kode)
                ->value('DIVISI');

            return response()->json(['nama' => $divisi ?? '-']);
        } catch (\Exception $e) {
            return response()->json(['nama' => '-', 'error' => $e->getMessage()]);
        }
    }
}

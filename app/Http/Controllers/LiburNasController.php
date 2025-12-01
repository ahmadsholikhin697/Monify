<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LiburNasController extends Controller
{
    public function getLiburNasional(Request $request)
    {
        try {
            $tahun = $request->tahun;

            $query = DB::connection('server_ksk')
                ->table('HRD_LIBURNASIONAL')
                ->where('IDDATA', 'KSKINTI'); // ⬅ ambil yang KSKINTI saja

            // Filter berdasarkan tahun
            if ($tahun) {
                $query->whereRaw("EXTRACT(YEAR FROM TGLLIBUR) = ?", [$tahun]);
            }

            $data = $query->orderBy('TGLLIBUR', 'desc')->get();

            // Hilangkan duplikat berdasarkan TGLLIBUR
            $data = $data->unique(function ($row) {
                return date('Y-m-d', strtotime($row->tgllibur));
            })->values();

            // Format response
            $result = $data->map(function ($row) {
                return [
                    "tanggal" => date('d-m-Y', strtotime($row->tgllibur)),
                    "info"    => $row->infolibur,
                    "tahun"   => date('Y', strtotime($row->tgllibur))
                ];
            });

            return response()->json($result);

        } catch (\Exception $e) {
            return response()->json([
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
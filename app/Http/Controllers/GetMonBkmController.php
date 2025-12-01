<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class GetMonBkmController extends Controller
{
    // =======================================================
    // === GET FILTERED DATA (PER USER + PERIODE + REMISE) ===
    // =======================================================
    public function getFilteredData(Request $request)
    {
        $username = $request->query('username');
        $currentDate = now();
        $periode = $currentDate->format('Ym');
        $remise = $currentDate->day <= 15 ? 1 : 2;

        try {
            $data = DB::table('MON_BKM as bkm')
                ->leftJoin('AIS_JENIS as jenis', 'bkm.PEKERJAAN', '=', 'jenis.ID')
                ->select(
                    'bkm.ID_AUTO',        // 🟢 tambahkan ini!
                    'bkm.NAMA',
                    'bkm.DIVISI',
                    'bkm.PEKERJAAN',
                    'bkm.TANGGAL',
                    'bkm.INPOT',
                    'bkm.REMISE',
                    'jenis.JENIS as KATEGORI'
                )
                ->where('bkm.NAMA', $username)
                ->where('bkm.PERIODE', $periode)
                ->where('bkm.REMISE', $remise)
                ->orderByDesc('bkm.TANGGAL')
                ->get();

            return response()->json($data);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    // =================================================
    // === GET MONITORING DATA DAFTAR LAPORAN TERBARU===
    // =================================================
    public function getMonBkm(Request $request)
    {
        $username = $request->query('username');
        $tanggal = $request->query('tanggal'); // format: YYYY-MM-DD (atau kosong)
        $periode = now()->format('Ym');
        $today = now()->day;
        $remise = $today <= 15 ? 1 : 2;

        try {
            $query = DB::table('MON_BKM')
                ->leftJoin('AIS_JENIS', 'MON_BKM.PEKERJAAN', '=', 'AIS_JENIS.ID')
                ->leftJoin('MASTER_DIVISI', function ($join) {
                    $join->on('MON_BKM.DIVISI', '=', 'MASTER_DIVISI.KODE')
                        ->on('MON_BKM.ESTATE', '=', 'MASTER_DIVISI.ESTATEID');
                })
                ->select(
                    'MON_BKM.ID_AUTO',
                    'MON_BKM.NAMA',
                    'MON_BKM.DIVISI',
                    'MON_BKM.ESTATE',
                    'MASTER_DIVISI.DIVISI AS NAMA_DIVISI',
                    'MASTER_DIVISI.KODE AS KODE_DIVISI',
                    DB::raw("TO_CHAR(MON_BKM.TANGGAL, 'YYYY-MM-DD') AS TANGGAL"),
                    DB::raw("TO_CHAR(MON_BKM.INPUT, 'YYYY-MM-DD') AS INPUT"), // 🟢 tambahkan kolom INPUT di sini
                    DB::raw("TO_CHAR(MON_BKM.TERIMA, 'YYYY-MM-DD') AS TERIMA"),
                    'MON_BKM.REMISE',
                    DB::raw("
                        CASE 
                            WHEN UPPER(AIS_JENIS.JENIS) = 'RAWAT' THEN 'PERAWATAN'
                            ELSE AIS_JENIS.JENIS
                        END AS KATEGORI
                    "),
                )
                ->where('MON_BKM.NAMA', $username);

            // Filter tanggal jika dikirim dari frontend
            if (!empty($tanggal)) {
                $query->whereRaw("TRUNC(MON_BKM.TANGGAL) = TO_DATE(?, 'YYYY-MM-DD')", [$tanggal]);
            } else {
                $query->whereRaw('EXTRACT(YEAR FROM MON_BKM.TANGGAL) = ?', [now()->year])
                    ->whereRaw('EXTRACT(MONTH FROM MON_BKM.TANGGAL) = ?', [now()->month])
                    ->where('MON_BKM.REMISE', $remise);
            }

            // Urutan kategori
            $query->orderByRaw("
                CASE
                    WHEN UPPER(AIS_JENIS.JENIS) = 'RAWAT' THEN 1
                    WHEN UPPER(AIS_JENIS.JENIS) = 'PANEN' THEN 2
                    WHEN UPPER(AIS_JENIS.JENIS) = 'UMUM' THEN 3
                    WHEN UPPER(AIS_JENIS.JENIS) = 'BIBITAN' THEN 4
                    ELSE 5
                END
            ");

            $query->orderByDesc('MON_BKM.TANGGAL');
            $query->orderBy('MASTER_DIVISI.KODE', 'asc');

            $data = $query->get();

            return response()->json($data);

        } catch (\Exception $e) {
            return response()->json([
                'error' => $e->getMessage(),
                'file'  => $e->getFile(),
                'line'  => $e->getLine(),
            ], 500);
        }
    }

    // ===========================
    // === CEK DATA DI MON BKM ===
    // ===========================
    public function checkExists(Request $request)
    {
        $request->validate([
            'estate'   => 'required|string',
            'divisi'   => 'required|string',   // ini KODE, misal "23"
            'pekerjaan'=> 'required|string',
            'tanggal'  => 'required|date',
        ]);

        $estateReq = $request->query('estate');
        $kodeDivisi = $request->query('divisi');   // kode (01, 23, dst)
        $pekerjaan  = $request->query('pekerjaan');
        $tanggal    = $request->query('tanggal');

        try {
            // 🔹 Ambil semua baris yang punya KODE sama (bisa beda estate)
            $rows = DB::table('MASTER_DIVISI')
                ->whereRaw('UPPER(TRIM(KODE)) = UPPER(TRIM(?))', [$kodeDivisi])
                ->get();

            if ($rows->isEmpty()) {
                return response()->json([
                    'exists' => false,
                    'message' => 'Divisi dengan KODE tersebut tidak ditemukan di MASTER_DIVISI.'
                ]);
            }

            // 🔹 Cari baris yang kolom estate-nya cocok dengan nilai estate dari request
            $chosen = null;
            foreach ($rows as $r) {
                $arr = (array) $r;
                foreach ($arr as $colName => $val) {
                    if ($val === null) continue;
                    if (preg_match('/estate/i', $colName)) {
                        if (strtoupper(trim($val)) === strtoupper(trim($estateReq))) {
                            $chosen = $r;
                            break 2;
                        }
                    }
                }
            }

            // fallback ambil baris pertama kalau gak ketemu estate yg cocok
            if (!$chosen) {
                $chosen = $rows->first();
            }

            $chosenArr = (array) $chosen;
            $estateIdValue = null;
            foreach ($chosenArr as $colName => $val) {
                if ($val === null) continue;
                if (preg_match('/estateid|estate_id|estate/i', $colName)) {
                    $estateIdValue = trim($val);
                    break;
                }
            }

            // 🔹 Cari nama divisi (hanya untuk debug)
            $divisiName = null;
            foreach ($chosenArr as $colName => $val) {
                if ($val === null) continue;
                if (preg_match('/^divisi$/i', $colName)) {
                    $divisiName = trim($val);
                    break;
                }
            }

            // kalau tidak ada, cari alternatif nama
            if (!$divisiName) {
                foreach ($chosenArr as $colName => $val) {
                    if ($val === null) continue;
                    if (preg_match('/nama|divisi/i', $colName)) {
                        $divisiName = trim($val);
                        break;
                    }
                }
            }

            $estateForCheck = $estateIdValue ?: $estateReq;

            // 🔹 Cek di MON_BKM: cocokan ESTATE = kode estate, DIVISI = kode (bukan nama), PEKERJAAN, dan tanggal
            $count = DB::table('MON_BKM AS bkm')
                ->whereRaw('UPPER(TRIM(bkm.ESTATE)) = UPPER(TRIM(?))', [$estateForCheck])
                ->whereRaw('UPPER(TRIM(bkm.DIVISI)) = UPPER(TRIM(?))', [$kodeDivisi]) // 🔥 penting: ini pakai KODE, bukan nama divisi
                ->whereRaw('UPPER(TRIM(bkm.PEKERJAAN)) = UPPER(TRIM(?))', [$pekerjaan])
                ->whereRaw("TRUNC(bkm.TANGGAL) = TO_DATE(?, 'YYYY-MM-DD')", [$tanggal])
                ->count();

            return response()->json([
                'exists' => $count > 0,
                'count' => $count,
                'debug' => [
                    'selected_master_row' => $chosenArr,
                    'estate_for_check' => $estateForCheck,
                    'kode_divisi_used' => $kodeDivisi,
                    'divisi_name_used' => $divisiName
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('checkExists error: ' . $e->getMessage());
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SaveMonBkmController extends Controller
{
    // ===========================
    // === SIMPAN DATA MON BKM ===
    // ===========================
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama'       => 'required|string',
            'ptlokasi'   => 'nullable|string',
            'estate'     => 'required|string',
            'divisi'     => 'required|string',
            'tanggal'    => 'required|date',
            'remise'     => 'required',
            'pekerjaan'  => 'required',
            'periode'    => 'nullable|string',
            'terima'     => 'nullable|date',
            'input'      => 'nullable|date',
            'terima_cek' => 'nullable|string',
            'input_cek'  => 'nullable|string',
            'force'      => 'nullable|boolean',
        ]);

        $divisi = $validated['divisi'];
        $pekerjaan = $validated['pekerjaan'];
        $tanggal = $validated['tanggal'];
        $estate = $validated['estate'];
        $force = isset($validated['force']) && $validated['force'];

        try {
            // === CEK DUPLIKAT di backend juga
            $exists = DB::table('MON_BKM AS bkm')
                ->join('MASTER_DIVISI AS div', 'bkm.DIVISI', '=', 'div.DIVISI')
                ->whereRaw('div.ESTATEID = ?', [$estate])
                ->whereRaw('UPPER(TRIM(bkm.DIVISI)) = UPPER(TRIM(?))', [$divisi])
                ->whereRaw('UPPER(TRIM(bkm.PEKERJAAN)) = UPPER(TRIM(?))', [$pekerjaan])
                ->whereRaw("TO_CHAR(bkm.TANGGAL, 'YYYY-MM-DD') = ?", [$tanggal])
                ->exists();

            if ($exists && !$force) {
                return response()->json([
                    'success' => false,
                    'duplicate' => true,
                    'message' => 'Data sudah ada untuk kombinasi Estate + Divisi + Kategori + Tanggal ini.'
                ], 409);
            }

            // === INSERT ===
            $nama = strtoupper(preg_replace('/\s+/', '', $validated['nama']));
            $timestamp = now()->format('YmdHis');
            $id_auto = $nama . $timestamp;
            $ipAddress = $request->ip();
            $periode = (int) ($validated['periode'] ?? now()->format('Ym'));

            DB::insert("
                INSERT INTO MON_BKM (
                    ID_AUTO, NAMA, PTLOKASI, ESTATE, DIVISI, TANGGAL, REMISE,
                    PEKERJAAN, PERIODE, TERIMA, INPUT, TERIMA_CEK, INPUT_CEK, IPADDR
                ) VALUES (
                    ?, ?, ?, ?, ?, TO_DATE(?, 'YYYY-MM-DD'), ?, ?, ?, 
                    TO_DATE(?, 'YYYY-MM-DD'), TO_DATE(?, 'YYYY-MM-DD'), ?, ?, ?
                )
            ", [
                $id_auto,
                $validated['nama'],
                $validated['ptlokasi'],
                $validated['estate'],
                $validated['divisi'],
                $validated['tanggal'],
                $validated['remise'],
                $validated['pekerjaan'],
                $periode,
                $validated['terima'] ?? $validated['tanggal'],
                $validated['input'] ?? $validated['tanggal'],
                $validated['terima_cek'] ?? 'Y',
                $validated['input_cek'] ?? 'T',
                $ipAddress
            ]);

            return response()->json(['success' => true]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }
}
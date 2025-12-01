<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

class UserController extends Controller
{
    public function getUsers()
    {
        // Ambil hanya user aktif dari tabel MON_USER
        $users = DB::connection('oracle')->table('MON_USER')
            ->select('KODE', 'NAMA', 'ESTATE', 'PTLOKASI')
            ->where('AKTIF', '=', 'Y')      // hanya user aktif
            ->where('LVL', '=', 'ADM')      // hanya user dengan level ADM
            ->whereNotNull('NAMA')          // pastikan nama tidak null
            ->whereNotIn(DB::raw("TRIM(NAMA)"), ['--', '-', 'N/A'])
            ->orderBy('NAMA', 'asc')
            ->get();

        return response()->json($users);
    }
    public function index()
    {
        // ambil data user dari Oracle
        $users = DB::select("SELECT KODE as kode, NAMA as nama FROM MON_USER");
        // kirim ke view
        return view('users.index', compact('users'));
    }

}

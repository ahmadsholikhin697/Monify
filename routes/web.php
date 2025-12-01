<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserController;
use App\Http\Controllers\DivisiController;
use App\Http\Controllers\SaveMonBkmController;
use App\Http\Controllers\BkmKategoriController;
use App\Http\Controllers\LiburNasController;
use App\Http\Controllers\GetMonBkmController;
use App\Http\Controllers\PrintController;
use App\Http\Controllers\HapusController;

Route::get('/', function () {
    return view('dashboard');
});

Route::get('/get-users', [UserController::class, 'getUsers']);
Route::get('/users', [UserController::class, 'index'])->name('users.index');

Route::get('/get-divisi/{estate}', [DivisiController::class, 'getDivisi']);
Route::get('/get-nama-divisi/{estate}/{kode}', [DivisiController::class, 'getNamaDivisi']);

Route::post('/save-mon-bkm', [SaveMonBkmController::class, 'store'])->name('save-mon-bkm');

Route::get('/print-mon-bkm', [PrintController::class, 'printMonBkm'])->name('print-mon-bkm');
Route::get('/export-mon-bkm', [PrintController::class, 'exportMonBkm']);

Route::get('/get-mon-bkm-filtered', [GetMonBkmController::class, 'getFilteredData']);
Route::get('/get-mon-bkm', [GetMonBkmController::class, 'getMonBkm']);
Route::get('/check-mon-bkm', [GetMonBkmController::class, 'checkExists']);

Route::get('/get-jenis', [BkmKategoriController::class, 'getJenis']);

Route::get('/liburnasional', [LiburNasController::class, 'getLiburNasional']);

Route::post('/delete-mon-bkm', [HapusController::class, 'deleteMonBkm'])->name('delete-mon-bkm');
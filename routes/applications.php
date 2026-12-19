<?php

use App\Http\Controllers\ApplicationController as A;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:warga'])->group(function () {
    Route::get('/layanan/{service}/ajukan', [A::class, 'form']);
    Route::post('/layanan/{service}/ajukan', [A::class, 'store']);
    Route::get('/warga/pengajuan', [A::class, 'index']);
    Route::get('/warga/pengajuan/{application}/ubah', [A::class, 'edit']);
    Route::post('/warga/pengajuan/{application}/ubah', [A::class, 'update']);
});
Route::middleware(['auth', 'role:petugas'])->group(function () {
    Route::get('/petugas/pengajuan', [A::class, 'index']);
    Route::post('/petugas/pengajuan/{application}/tindakan', [A::class, 'act']);
});
Route::middleware(['auth', 'role:petugas,lurah'])->group(function () {
    Route::get('/{role}/pengesahan', [A::class, 'queue'])->whereIn('role', ['petugas', 'lurah']);
    Route::get('/pengesahan/{decision}', [A::class, 'review']);
    Route::post('/pengesahan/{decision}', [A::class, 'decide']);
});
Route::middleware('auth')->group(function () {
    Route::get('/pengajuan/{application}', [A::class, 'show']);
    Route::get('/pengajuan/{application}/berkas/{file}', [A::class, 'download']);
    Route::get('/pengajuan/{application}/draf', [A::class, 'pdf']);
});

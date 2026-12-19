<?php

use App\Http\Controllers\MonitoringController;
use Illuminate\Support\Facades\Route;

Route::get('/monitoring', [MonitoringController::class, 'index'])
    ->middleware(['auth', 'role:petugas,lurah'])->name('monitoring');

Route::middleware(['auth', 'role:lurah'])->group(function () {
    Route::get('/rekap', [MonitoringController::class, 'index'])->name('rekap');
    Route::get('/rekap/pdf', [MonitoringController::class, 'pdf'])->name('rekap.pdf');
});

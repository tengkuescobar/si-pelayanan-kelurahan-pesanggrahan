<?php

use App\Http\Controllers\ComplaintController;
use Illuminate\Support\Facades\Route;

Route::get('/pengaduan', [ComplaintController::class, 'create']);

foreach (['warga', 'petugas'] as $role) {
    Route::middleware(['auth', 'role:'.$role])->prefix($role.'/pengaduan')->group(function () use ($role) {
        Route::get('/', [ComplaintController::class, 'index']);
        Route::get('/{id}', [ComplaintController::class, 'show'])->whereNumber('id');
        Route::get('/{id}/bukti/{event}', [ComplaintController::class, 'download'])->whereNumber(['id', 'event']);
        if ($role === 'warga') {
            Route::post('/', [ComplaintController::class, 'store']);
        } else {
            Route::post('/{id}', [ComplaintController::class, 'update'])->whereNumber('id');
        }
    });
}

<?php

use App\Http\Controllers\PortalController as P;
use Illuminate\Support\Facades\Route;

Route::get('/', [P::class, 'home'])->name('home');
Route::get('/layanan', [P::class, 'catalog']);
Route::get('/layanan/{service}', [P::class, 'detail']);
Route::view('/panduan', 'portal.guide');
Route::get('/lacak', [P::class, 'track'])->middleware('throttle:40,1');
Route::middleware('guest')->group(function () {
    Route::get('/masuk', [P::class, 'authForm'])->name('login');
    Route::get('/daftar', [P::class, 'authForm']);
    Route::post('/masuk', [P::class, 'login'])->middleware('throttle:8,1');
    Route::post('/daftar', [P::class, 'register'])->middleware('throttle:6,1');
});
Route::middleware('auth')->group(function () {
    Route::get('/profil', [P::class, 'profile']);
    Route::post('/profil', [P::class, 'update']);
    Route::post('/keluar', [P::class, 'logout']);
    Route::get('/notifikasi', [P::class, 'inbox']);
    Route::post('/notifikasi/{notice}', [P::class, 'read'])->whereNumber('notice');
    Route::post('/notifikasi/baca-semua', [P::class, 'readAll']);
});
foreach (['applications', 'complaints', 'monitoring', 'management'] as $part) {
    if (is_file(__DIR__."/$part.php")) {
        require __DIR__."/$part.php";
    }
}

<?php

use App\Http\Controllers\ManagementController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:petugas', 'manager'])->prefix('kelola')->controller(ManagementController::class)->group(function () {
    Route::get('akun', 'accounts');
    Route::get('akun/tambah', 'accountForm');
    Route::get('akun/{account}/verifikasi', 'reviewRegistration')->whereNumber('account');
    Route::post('akun/{account}/verifikasi', 'approveRegistration')->whereNumber('account');
    Route::post('akun/{account}/tolak', 'approveRegistration')->whereNumber('account')->name('management.registration.reject');
    Route::get('akun/{account}/ubah', 'accountForm')->whereNumber('account');
    Route::post('akun/{account?}', 'saveAccount')->whereNumber('account');
    Route::post('akun/{account}/status', 'accountStatus')->whereNumber('account');

    Route::get('layanan', 'services');
    Route::get('layanan/tambah', 'serviceForm');
    Route::get('layanan/{service}/ubah', 'serviceForm')->whereNumber('service');
    Route::post('layanan/{service?}', 'saveService')->whereNumber('service');

    Route::get('kategori', 'categories');
    Route::get('kategori/{category}/ubah', 'categories')->whereNumber('category');
    Route::post('kategori/{category?}', 'saveCategory')->whereNumber('category');
});

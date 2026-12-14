<?php

use App\Http\Controllers\AlertController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CameraController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'show'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/beranda/{lokasi}', [DashboardController::class, 'index'])->whereIn('lokasi', ['ruang-makan', 'dapur', 'parkiran'])->name('beranda');
    Route::get('/laporan', [DashboardController::class, 'report'])->name('report');
    Route::get('/laporan/pdf', [DashboardController::class, 'reportPdf'])->name('report.pdf');
    Route::get('/stats', [DashboardController::class, 'stats'])->name('stats');
    Route::get('/meja/{table}', [DashboardController::class, 'history'])->name('history');
    Route::get('/media/dapur', [DashboardController::class, 'kitchenVideo'])->name('kitchen-video');
    Route::get('/live', [DashboardController::class, 'live'])->name('live');
    Route::get('/export', ExportController::class)->name('export');
    Route::get('/peringatan', [AlertController::class, 'index'])->name('alerts');
    Route::get('/peringatan/{id}/foto', [AlertController::class, 'photo'])->whereNumber('id')->name('alerts.photo');
    Route::post('/demo/aktif', [DashboardController::class, 'demoActive'])->name('demo.active');  // uji.sh demo only

    Route::middleware('can:admin')->group(function () {
        Route::put('/cctv/{cam}', [CameraController::class, 'update'])->whereNumber('cam')->name('cameras.update');
        Route::post('/cctv/{cam}/kenali-meja', [CameraController::class, 'recalibrate'])->whereNumber('cam')->name('cameras.recalibrate');
        Route::post('/cctv/{cam}/meja', [CameraController::class, 'saveTables'])->whereNumber('cam')->name('cameras.tables');
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
    });
});

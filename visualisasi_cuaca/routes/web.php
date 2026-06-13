<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\VisualisasiDataController;

/*
|--------------------------------------------------------------------------
| Rute Web Application
|--------------------------------------------------------------------------
|
| Rute-rute ini menangani permintaan untuk halaman visualisasi data cuaca.
| Semua rute menggunakan bahasa Indonesia untuk nama dan komentar.
|
*/

// Rute halaman utama visualisasi
Route::get('/', [VisualisasiDataController::class, 'index'])
    ->name('visualisasi.index');

// Rute API untuk mengambil data cuaca terbaru
Route::get('/api/data-terbaru', [VisualisasiDataController::class, 'ambilDataTerbaru'])
    ->name('api.data.terbaru');

// Rute API untuk mengambil riwayat data per kota
Route::get('/api/riwayat/{kota}', [VisualisasiDataController::class, 'ambilRiwayatData'])
    ->name('api.riwayat');

// Rute API untuk mengambil statistik data
Route::get('/api/statistik', [VisualisasiDataController::class, 'ambilStatistik'])
    ->name('api.statistik');

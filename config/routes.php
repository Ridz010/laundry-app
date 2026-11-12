<?php

declare(strict_types=1);

/*
 * Peta URL bersih -> Controller@method.
 * Semua perubahan data memakai POST (dilindungi token CSRF di front controller).
 */

use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\LaporanController;
use App\Controllers\LayananController;
use App\Controllers\OrderController;
use App\Controllers\PelangganController;
use App\Controllers\PembayaranController;
use App\Core\Router;

return static function (Router $r): void {
    $r->get('/', [DashboardController::class, 'index']);

    $r->get('/login', [AuthController::class, 'formLogin']);
    $r->post('/login', [AuthController::class, 'login']);
    $r->post('/logout', [AuthController::class, 'logout']);

    $r->get('/pelanggan', [PelangganController::class, 'index']);
    $r->get('/pelanggan/create', [PelangganController::class, 'create']);
    $r->post('/pelanggan/store', [PelangganController::class, 'store']);
    $r->get('/pelanggan/show/{id}', [PelangganController::class, 'show']);
    $r->get('/pelanggan/edit/{id}', [PelangganController::class, 'edit']);
    $r->post('/pelanggan/update/{id}', [PelangganController::class, 'update']);
    $r->post('/pelanggan/delete/{id}', [PelangganController::class, 'delete']);

    $r->get('/layanan', [LayananController::class, 'index']);
    $r->get('/layanan/create', [LayananController::class, 'create']);
    $r->post('/layanan/store', [LayananController::class, 'store']);
    $r->get('/layanan/edit/{id}', [LayananController::class, 'edit']);
    $r->post('/layanan/update/{id}', [LayananController::class, 'update']);
    $r->post('/layanan/delete/{id}', [LayananController::class, 'delete']);

    $r->get('/order', [OrderController::class, 'index']);
    $r->get('/order/create', [OrderController::class, 'create']);
    $r->post('/order/store', [OrderController::class, 'store']);
    $r->get('/order/show/{id}', [OrderController::class, 'show']);
    $r->post('/order/status/{id}', [OrderController::class, 'status']);
    $r->get('/order/nota/{id}', [OrderController::class, 'nota']);

    $r->post('/pembayaran/store/{id}', [PembayaranController::class, 'store']);

    $r->get('/laporan', [LaporanController::class, 'index']);
    $r->get('/laporan/lihat/{jenis}', [LaporanController::class, 'lihat']);
    $r->get('/laporan/csv/{jenis}', [LaporanController::class, 'csv']);
};

<?php

declare(strict_types=1);

use App\Controllers\AkunController;
use App\Controllers\AntarJemputController;
use App\Controllers\AuthController;
use App\Controllers\BerandaController;
use App\Controllers\DashboardController;
use App\Controllers\LaporanController;
use App\Controllers\LayananController;
use App\Controllers\OrderController;
use App\Controllers\PelangganController;
use App\Controllers\PembayaranController;
use App\Controllers\PenggunaController;
use App\Core\Router;

return static function (Router $r): void {
    $r->get('/', [BerandaController::class, 'index']);
    $r->get('/jemput', [BerandaController::class, 'formJemput']);
    $r->post('/jemput', [BerandaController::class, 'kirimJemput']);
    $r->get('/jemput/terkirim', [BerandaController::class, 'jemputTerkirim']);

    $r->get('/login', [AuthController::class, 'formLogin']);
    $r->post('/login', [AuthController::class, 'login']);
    $r->post('/logout', [AuthController::class, 'logout']);

    $r->get('/dashboard', [DashboardController::class, 'index']);

    $r->get('/akun/password', [AkunController::class, 'formPassword']);
    $r->post('/akun/password', [AkunController::class, 'gantiPassword']);

    $r->get('/pengguna', [PenggunaController::class, 'index']);
    $r->get('/pengguna/create', [PenggunaController::class, 'create']);
    $r->post('/pengguna/store', [PenggunaController::class, 'store']);
    $r->get('/pengguna/edit/{id}', [PenggunaController::class, 'edit']);
    $r->post('/pengguna/update/{id}', [PenggunaController::class, 'update']);
    $r->post('/pengguna/status/{id}', [PenggunaController::class, 'status']);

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

    $r->get('/antar-jemput', [AntarJemputController::class, 'index']);
    $r->get('/antar-jemput/create', [AntarJemputController::class, 'create']);
    $r->post('/antar-jemput/store', [AntarJemputController::class, 'store']);
    $r->get('/antar-jemput/show/{id}', [AntarJemputController::class, 'show']);
    $r->post('/antar-jemput/jadwal/{id}', [AntarJemputController::class, 'jadwal']);
    $r->post('/antar-jemput/berangkat/{id}', [AntarJemputController::class, 'berangkat']);
    $r->post('/antar-jemput/selesai/{id}', [AntarJemputController::class, 'selesai']);
    $r->post('/antar-jemput/batal/{id}', [AntarJemputController::class, 'batal']);

    $r->post('/pembayaran/store/{id}', [PembayaranController::class, 'store']);

    $r->get('/laporan', [LaporanController::class, 'index']);
    $r->get('/laporan/lihat/{jenis}', [LaporanController::class, 'lihat']);
    $r->get('/laporan/csv/{jenis}', [LaporanController::class, 'csv']);
};

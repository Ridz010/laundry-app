<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Laporan\LaporanHarian;
use App\Models\OrderCucian;
use DateTimeImmutable;

/** Ringkasan harian untuk pemilik: pendapatan, order, cucian belum diambil, sisa tagihan. */
final class DashboardController extends Controller
{
    public function index(): void
    {
        $tanggal = $this->tanggalDariQuery('tanggal', new DateTimeImmutable('today'));
        $ambang = (float) $this->config['bisnis']['ambang_transaksi_besar'];
        $harian = new LaporanHarian($tanggal, $ambang);

        $this->render('dashboard/index', [
            'judul'          => 'Dashboard',
            'tanggal'        => $tanggal,
            'ambang'         => $ambang,
            'uangDiterima'   => $harian->uangDiterima(),
            'nilaiOrder'     => $harian->nilaiOrder(),
            'jumlahOrder'    => $harian->jumlahOrder(),
            'transaksiBesar' => $harian->transaksiBesar(),
            'belumDiambil'   => OrderCucian::jumlahBelumDiambil(),
            'sisaTagihan'    => OrderCucian::totalSisaTagihan(),
        ]);
    }
}

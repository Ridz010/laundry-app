<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Exceptions\ValidationException;
use App\Models\OrderCucian;
use App\Models\Pembayaran;
use App\Validation\Validator;

/** Mencatat pembayaran bertahap untuk sebuah order. */
final class PembayaranController extends Controller
{
    public function store(int $idOrder): void
    {
        $order = OrderCucian::temukan($idOrder);
        $input = $this->request->semuaInput();
        try {
            $data = Validator::make($input, Pembayaran::rules())->validasi();
            $bayar = $order->terimaPembayaran($data['metode_pembayaran'], (float) $data['jumlah_bayar']);
        } catch (ValidationException $e) {
            $this->kembaliDenganError('/order/show/' . $idOrder, $e, $input);

            return;
        }

        $this->suksesKe(
            '/order/show/' . $idOrder,
            'Pembayaran ' . $bayar->getMetode() . ' ' . rupiah($bayar->getJumlahBayar())
            . ' dicatat. Status pembayaran: ' . $order->getStatusPembayaran() . '.',
        );
    }
}

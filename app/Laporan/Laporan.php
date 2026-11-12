<?php

declare(strict_types=1);

namespace App\Laporan;

/**
 * Kontrak untuk semua laporan (Tahap C: interface + polymorphism).
 * LaporanController, view laporan/tampil.php, dan ekspor CSV hanya memanggil
 * method-method ini, sehingga laporan baru cukup mengimplementasikan interface
 * tanpa mengubah controller maupun view.
 */
interface Laporan
{
    public function judul(): string;

    /**
     * Definisi kolom: kunci data => [label, format], format: teks|uang|angka|tanggal.
     *
     * @return array<string, array{0: string, 1: string}>
     */
    public function kolom(): array;

    /** @return list<array<string, mixed>> */
    public function baris(): array;

    /**
     * Ringkasan siap tampil, mis. ['Total nilai order' => 'Rp282.000'].
     *
     * @return array<string, string>
     */
    public function ringkasan(): array;

    /** Nama file untuk ekspor CSV (tanpa ekstensi). */
    public function namaFile(): string;
}

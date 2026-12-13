<?php

declare(strict_types=1);

use App\Models\AntarJemput;
use App\Models\OrderCucian;

$aj = $antarJemput;
$id = $aj->getId();
$status = $aj->getStatus();
$jadwalForm = $aj->getJadwal() > new DateTimeImmutable() ? $aj->getJadwal()->format('Y-m-d\TH:i') : '';
$pesanWa = 'Halo ' . $aj->getNamaPelanggan() . ', ini ' . $namaToko . '. Kami konfirmasi jadwal '
    . strtolower($aj->getJenis()) . ' cucian pada ' . tanggal($aj->getJadwal(), true) . ' di ' . $aj->getAlamat() . '.';

$tahapan = [AntarJemput::STATUS_DIJADWALKAN, AntarJemput::STATUS_JALAN, AntarJemput::STATUS_SELESAI];
if ($aj->getSumber() === AntarJemput::SUMBER_PELANGGAN) {
    array_unshift($tahapan, AntarJemput::STATUS_MENUNGGU);
}
$posisi = array_search($status, $tahapan, true);
?>
<div class="judul-baris">
    <h1><?= e($aj->getJenis()) ?> #<?= e($id) ?></h1>
    <span class="<?= e(badge($status)) ?>"><?= e($status) ?></span>
</div>

<?php if ($status !== AntarJemput::STATUS_BATAL): ?>
    <ol class="alur">
        <?php foreach ($tahapan as $i => $t): ?>
            <li class="<?= $posisi !== false && $i < $posisi ? 'lewat' : ($i === $posisi ? 'sekarang' : '') ?>"><?= e($t) ?></li>
        <?php endforeach; ?>
    </ol>
<?php endif; ?>

<section class="kartu">
    <dl class="info">
        <dt>Pelanggan</dt>
        <dd><a href="<?= e(url('/pelanggan/show/' . $aj->getIdPelanggan())) ?>"><?= e($aj->getNamaPelanggan()) ?></a></dd>
        <dt>No HP</dt>
        <dd>
            <?php if ($aj->getNoHp() !== null): ?>
                <?= e($aj->getNoHp()) ?> · <a href="<?= e(tautan_wa($aj->getNoHp(), $pesanWa)) ?>" target="_blank" rel="noopener">WhatsApp</a>
            <?php else: ?>
                -
            <?php endif; ?>
        </dd>
        <dt>Alamat</dt>
        <dd><?= e($aj->getAlamat()) ?> · <a href="<?= e(tautan_peta($aj->getAlamat())) ?>" target="_blank" rel="noopener">Peta</a></dd>
        <dt>Jadwal</dt><dd><?= e(tanggal($aj->getJadwal(), true)) ?></dd>
        <dt>Kurir</dt><dd><?= e($aj->getKurir() ?? 'Belum ditentukan') ?></dd>
        <dt>Catatan</dt><dd><?= e($aj->getCatatan() ?? '-') ?></dd>
        <dt>Order</dt>
        <dd>
            <?php if ($order !== null): ?>
                <a href="<?= e(url('/order/show/' . $order->getId())) ?>">#<?= e($order->getId()) ?></a>
                <span class="<?= e(badge($order->getStatusCucian())) ?>"><?= e($order->getStatusCucian()) ?></span>
                <span class="<?= e(badge($order->getStatusPembayaran())) ?>"><?= e($order->getStatusPembayaran()) ?></span>
            <?php else: ?>
                Belum ada
            <?php endif; ?>
        </dd>
        <dt>Masuk dari</dt><dd><?= e($aj->getSumber() === AntarJemput::SUMBER_PELANGGAN ? 'Form website' : 'Petugas') ?> · <?= e(tanggal($aj->getDibuatPada(), true)) ?></dd>
        <?php if ($aj->getWaktuSelesai() !== null): ?>
            <dt>Selesai</dt><dd><?= e(tanggal($aj->getWaktuSelesai(), true)) ?></dd>
        <?php endif; ?>
        <?php if ($aj->getAlasanBatal() !== null): ?>
            <dt>Alasan batal</dt><dd><?= e($aj->getAlasanBatal()) ?></dd>
        <?php endif; ?>
    </dl>
</section>

<?php if ($status === AntarJemput::STATUS_MENUNGGU): ?>
    <section class="kartu">
        <h2>Konfirmasi permintaan</h2>
        <p class="kecil">Hubungi pelanggan lewat WhatsApp, sepakati jam jemput, lalu simpan jadwalnya di sini.</p>
        <form method="post" action="<?= e(url('/antar-jemput/jadwal/' . $id)) ?>" class="formulir">
            <?= csrf_field($csrfToken) ?>
            <label>Jadwal jemput
                <input type="datetime-local" name="jadwal" required value="<?= e($jadwalForm) ?>">
            </label>
            <label>Kurir <span class="kecil">(boleh diisi nanti)</span>
                <input type="text" name="kurir" maxlength="100" value="<?= e($aj->getKurir()) ?>">
            </label>
            <button type="submit" class="tombol tombol-penuh">Konfirmasi Jadwal</button>
        </form>
    </section>
<?php elseif ($status === AntarJemput::STATUS_DIJADWALKAN): ?>
    <section class="kartu">
        <h2>Berangkat</h2>
        <?php if (!$aj->isJemput() && $order?->getStatusCucian() !== OrderCucian::STATUS_SELESAI): ?>
            <p class="pesan pesan-info">Cucian masih berstatus <?= e($order?->getStatusCucian() ?? '-') ?>. Tandai Selesai di halaman order sebelum kurir berangkat.</p>
        <?php endif; ?>
        <form method="post" action="<?= e(url('/antar-jemput/berangkat/' . $id)) ?>" class="formulir">
            <?= csrf_field($csrfToken) ?>
            <label>Kurir
                <input type="text" name="kurir" maxlength="100" required value="<?= e($aj->getKurir()) ?>">
            </label>
            <button type="submit" class="tombol tombol-penuh">Kurir Berangkat</button>
        </form>
        <details>
            <summary>Ubah jadwal</summary>
            <form method="post" action="<?= e(url('/antar-jemput/jadwal/' . $id)) ?>" class="formulir">
                <?= csrf_field($csrfToken) ?>
                <label>Jadwal baru
                    <input type="datetime-local" name="jadwal" required value="<?= e($jadwalForm) ?>">
                </label>
                <input type="hidden" name="kurir" value="<?= e($aj->getKurir()) ?>">
                <button type="submit" class="tombol tombol-garis">Simpan Jadwal</button>
            </form>
        </details>
    </section>
<?php elseif ($status === AntarJemput::STATUS_JALAN): ?>
    <section class="kartu">
        <?php if ($aj->isJemput()): ?>
            <h2>Cucian sudah sampai di toko?</h2>
            <p class="kecil">Timbang cucian lalu buat order. Jemputan ini otomatis selesai setelah order tersimpan.</p>
            <a class="tombol tombol-penuh" href="<?= e(url('/order/create?jemput=' . $id)) ?>">Timbang &amp; Buat Order</a>
        <?php else: ?>
            <h2>Serahkan ke pelanggan</h2>
            <?php if ($order !== null && $order->getSisaTagihan() > 0): ?>
                <p class="pesan pesan-info">Tagih ke pelanggan: <strong><?= e(rupiah($order->getSisaTagihan())) ?></strong>.
                    Catat pembayarannya di <a href="<?= e(url('/order/show/' . $order->getId())) ?>">halaman order</a>.</p>
            <?php endif; ?>
            <form method="post" action="<?= e(url('/antar-jemput/selesai/' . $id)) ?>">
                <?= csrf_field($csrfToken) ?>
                <button type="submit" class="tombol tombol-penuh">Sudah Diterima Pelanggan</button>
            </form>
        <?php endif; ?>
        <details>
            <summary>Pelanggan tidak di tempat? Jadwalkan ulang</summary>
            <form method="post" action="<?= e(url('/antar-jemput/jadwal/' . $id)) ?>" class="formulir">
                <?= csrf_field($csrfToken) ?>
                <label>Jadwal baru
                    <input type="datetime-local" name="jadwal" required>
                </label>
                <input type="hidden" name="kurir" value="<?= e($aj->getKurir()) ?>">
                <button type="submit" class="tombol tombol-garis">Jadwalkan Ulang</button>
            </form>
        </details>
    </section>
<?php endif; ?>

<?php if ($aj->isAktif()): ?>
    <details class="kartu">
        <summary>Batalkan <?= e(strtolower($aj->getJenis())) ?></summary>
        <form method="post" action="<?= e(url('/antar-jemput/batal/' . $id)) ?>" class="formulir"
              onsubmit="return confirm('Batalkan jadwal ini?');">
            <?= csrf_field($csrfToken) ?>
            <label>Alasan
                <input type="text" name="alasan_batal" maxlength="255" required placeholder="Contoh: pelanggan antar sendiri ke toko">
            </label>
            <button type="submit" class="tombol tombol-bahaya">Batalkan</button>
        </form>
    </details>
<?php endif; ?>

<a class="tombol tombol-garis" href="<?= e(url('/antar-jemput')) ?>">Kembali ke daftar</a>

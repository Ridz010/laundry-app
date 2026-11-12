<?php declare(strict_types=1) ?>
<div class="judul-baris">
    <h1>Daftar Order</h1>
    <a class="tombol" href="<?= e(url('/order/create')) ?>">+ Order Baru</a>
</div>

<form method="get" action="<?= e(url('/order')) ?>" class="filter">
    <select name="status" aria-label="Status cucian">
        <option value="">Semua status</option>
        <?php foreach ($daftarStatus as $s): ?>
            <option value="<?= e($s) ?>" <?= $status === $s ? 'selected' : '' ?>><?= e($s) ?></option>
        <?php endforeach; ?>
    </select>
    <input type="search" name="q" value="<?= e($cari) ?>" placeholder="Nama pelanggan" aria-label="Nama pelanggan">
    <button type="submit" class="tombol tombol-garis">Saring</button>
</form>

<?php if ($order === []): ?>
    <p class="kosong">Tidak ada order.</p>
<?php else: ?>
    <ul class="daftar">
        <?php foreach ($order as $o): ?>
            <li>
                <a href="<?= e(url('/order/show/' . $o->getId())) ?>">
                    <span>
                        <strong>#<?= e($o->getId()) ?> <?= e($o->getNamaPelanggan()) ?></strong><br>
                        <span class="kecil"><?= e(tanggal($o->getTanggalMasuk())) ?></span>
                        <span class="<?= e(badge($o->getStatusCucian())) ?>"><?= e($o->getStatusCucian()) ?></span>
                        <span class="<?= e(badge($o->getStatusPembayaran())) ?>"><?= e($o->getStatusPembayaran()) ?></span>
                    </span>
                    <strong><?= e(rupiah($o->getTotalHarga())) ?></strong>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

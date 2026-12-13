<?php declare(strict_types=1) ?>
<div class="judul-baris">
    <h1><?= e($pelanggan->getNama()) ?></h1>
    <div class="aksi">
        <a class="tombol tombol-garis" href="<?= e(url('/antar-jemput/create?pelanggan=' . $pelanggan->getId())) ?>">+ Jemput</a>
        <a class="tombol" href="<?= e(url('/order/create?pelanggan=' . $pelanggan->getId())) ?>">+ Order</a>
    </div>
</div>
<p class="kecil">No HP: <?= e($pelanggan->getNoHp() ?? '-') ?></p>
<p class="kecil">Lokasi: <?= e($pelanggan->getLokasi() ?? 'Belum diisi') ?></p>

<div class="grid-angka">
    <div class="angka">
        <span class="label">Total tagihan</span>
        <strong><?= e(rupiah($totalTagihan)) ?></strong>
    </div>
    <div class="angka">
        <span class="label">Sisa tagihan</span>
        <strong><?= e(rupiah($sisaTagihan)) ?></strong>
    </div>
</div>

<section class="kartu">
    <h2>Riwayat order (<?= e(count($riwayat)) ?>)</h2>
    <?php if ($riwayat === []): ?>
        <p class="kosong">Belum pernah order.</p>
    <?php else: ?>
        <ul class="daftar">
            <?php foreach ($riwayat as $o): ?>
                <li>
                    <a href="<?= e(url('/order/show/' . $o->getId())) ?>">
                        <span>#<?= e($o->getId()) ?> · <?= e(tanggal($o->getTanggalMasuk())) ?>
                            <span class="<?= e(badge($o->getStatusCucian())) ?>"><?= e($o->getStatusCucian()) ?></span>
                            <span class="<?= e(badge($o->getStatusPembayaran())) ?>"><?= e($o->getStatusPembayaran()) ?></span>
                        </span>
                        <strong><?= e(rupiah($o->getTotalHarga())) ?></strong>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<div class="aksi">
    <a class="tombol tombol-garis" href="<?= e(url('/pelanggan/edit/' . $pelanggan->getId())) ?>">Ubah data</a>
    <?php if (boleh($pengguna, App\Models\Pengguna::HAK_HAPUS_PELANGGAN)): ?>
        <form method="post" action="<?= e(url('/pelanggan/delete/' . $pelanggan->getId())) ?>"
              onsubmit="return confirm('Hapus pelanggan ini?');">
            <?= csrf_field($csrfToken) ?>
            <button type="submit" class="tombol tombol-bahaya">Hapus</button>
        </form>
    <?php endif; ?>
</div>

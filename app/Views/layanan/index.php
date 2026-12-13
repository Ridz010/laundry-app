<?php declare(strict_types=1) ?>
<?php $pemilik = boleh($pengguna, App\Models\Pengguna::HAK_KELOLA_LAYANAN); ?>
<div class="judul-baris">
    <h1>Layanan &amp; Tarif</h1>
    <?php if ($pemilik): ?>
        <a class="tombol" href="<?= e(url('/layanan/create')) ?>">+ Tambah</a>
    <?php endif; ?>
</div>
<p class="kecil">Mengubah tarif tidak mengubah order lama: harga dicatat pada setiap order saat transaksi.</p>

<div class="tabel-gulir">
    <table class="tabel">
        <thead>
        <tr><th>Layanan</th><th>Varian</th><th>Satuan</th><th class="kanan">Tarif</th><?php if ($pemilik): ?><th></th><?php endif; ?></tr>
        </thead>
        <tbody>
        <?php foreach ($layanan as $l): ?>
            <tr>
                <td><?= e($l->getNama()) ?></td>
                <td><?= e($l->getVarian() ?? '-') ?></td>
                <td><?= e($l->getSatuan()) ?></td>
                <td class="kanan"><?= e(rupiah($l->getTarif())) ?></td>
                <?php if ($pemilik): ?>
                    <td class="kanan"><a href="<?= e(url('/layanan/edit/' . $l->getId())) ?>">Ubah</a></td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

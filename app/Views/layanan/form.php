<?php declare(strict_types=1) ?>
<?php $aksi = $layanan === null ? '/layanan/store' : '/layanan/update/' . $layanan->getId(); ?>
<section class="kartu sempit">
    <h1><?= e($judul) ?></h1>
    <form method="post" action="<?= e(url($aksi)) ?>" class="formulir">
        <?= csrf_field($csrfToken) ?>
        <label>Nama layanan
            <input type="text" name="nama_layanan" maxlength="100" required placeholder="Cuci Lipat"
                   value="<?= e($old['nama_layanan'] ?? $layanan?->getNama()) ?>">
        </label>
        <?php if (isset($errors['nama_layanan'])): ?><p class="error"><?= e($errors['nama_layanan']) ?></p><?php endif; ?>

        <label>Varian <span class="kecil">(mis. Reguler, Express, Kecil; boleh kosong)</span>
            <input type="text" name="varian" maxlength="50"
                   value="<?= e($old['varian'] ?? $layanan?->getVarian()) ?>">
        </label>
        <?php if (isset($errors['varian'])): ?><p class="error"><?= e($errors['varian']) ?></p><?php endif; ?>

        <label>Satuan
            <input type="text" name="satuan" maxlength="20" required placeholder="kg / pcs"
                   value="<?= e($old['satuan'] ?? $layanan?->getSatuan()) ?>">
        </label>
        <?php if (isset($errors['satuan'])): ?><p class="error"><?= e($errors['satuan']) ?></p><?php endif; ?>

        <label>Tarif (Rp per satuan)
            <input type="number" name="tarif" min="0" step="1" required inputmode="numeric"
                   value="<?= e($old['tarif'] ?? ($layanan !== null ? (int) $layanan->getTarif() : '')) ?>">
        </label>
        <?php if (isset($errors['tarif'])): ?><p class="error"><?= e($errors['tarif']) ?></p><?php endif; ?>

        <div class="aksi">
            <button type="submit" class="tombol">Simpan</button>
            <a class="tombol tombol-garis" href="<?= e(url('/layanan')) ?>">Batal</a>
        </div>
    </form>

    <?php if ($layanan !== null): ?>
        <form method="post" action="<?= e(url('/layanan/delete/' . $layanan->getId())) ?>"
              onsubmit="return confirm('Hapus layanan ini?');" class="aksi">
            <?= csrf_field($csrfToken) ?>
            <button type="submit" class="tombol tombol-bahaya">Hapus layanan</button>
        </form>
    <?php endif; ?>
</section>

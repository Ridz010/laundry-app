<?php

declare(strict_types=1);

$pelangganTerpilih = (int) ($old['id_pelanggan'] ?? $pilihPelanggan);
$batal = $order !== null ? '/order/show/' . $order->getId() : '/antar-jemput';
?>
<section class="kartu sempit">
    <h1><?= e($judul) ?></h1>
    <form method="post" action="<?= e(url('/antar-jemput/store')) ?>" class="formulir">
        <?= csrf_field($csrfToken) ?>

        <?php if ($order !== null): ?>
            <input type="hidden" name="id_order" value="<?= e($order->getId()) ?>">
            <dl class="info">
                <dt>Order</dt><dd>#<?= e($order->getId()) ?> · <?= e(rupiah($order->getTotalHarga())) ?></dd>
                <dt>Pelanggan</dt><dd><?= e($order->getNamaPelanggan()) ?></dd>
                <dt>Status cucian</dt>
                <dd><span class="<?= e(badge($order->getStatusCucian())) ?>"><?= e($order->getStatusCucian()) ?></span></dd>
            </dl>
            <?php if (isset($errors['id_order'])): ?><p class="error"><?= e($errors['id_order']) ?></p><?php endif; ?>
        <?php else: ?>
            <label>Pelanggan
                <select name="id_pelanggan" required>
                    <option value="">— pilih —</option>
                    <?php foreach ($pelanggan as $p): ?>
                        <option value="<?= e($p->getId()) ?>" <?= $pelangganTerpilih === $p->getId() ? 'selected' : '' ?>>
                            <?= e($p->getNama()) ?><?= $p->getLokasi() !== null ? ' · ' . e($p->getLokasi()) : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <?php if (isset($errors['id_pelanggan'])): ?><p class="error"><?= e($errors['id_pelanggan']) ?></p><?php endif; ?>
        <?php endif; ?>

        <label>Alamat <?= $order !== null ? 'antar' : 'jemput' ?>
            <input type="text" name="alamat" maxlength="255"
                   placeholder="Kosongkan untuk memakai lokasi pelanggan"
                   value="<?= e($old['alamat'] ?? $pelangganOrder?->getLokasi()) ?>">
        </label>
        <?php if (isset($errors['alamat'])): ?><p class="error"><?= e($errors['alamat']) ?></p><?php endif; ?>

        <label>Jadwal
            <input type="datetime-local" name="jadwal" required value="<?= e($old['jadwal'] ?? $jadwalBawaan) ?>">
        </label>
        <?php if (isset($errors['jadwal'])): ?><p class="error"><?= e($errors['jadwal']) ?></p><?php endif; ?>

        <label>Kurir <span class="kecil">(boleh diisi nanti, wajib sebelum berangkat)</span>
            <input type="text" name="kurir" maxlength="100" value="<?= e($old['kurir'] ?? '') ?>">
        </label>
        <?php if (isset($errors['kurir'])): ?><p class="error"><?= e($errors['kurir']) ?></p><?php endif; ?>

        <label>Catatan untuk kurir <span class="kecil">(boleh kosong)</span>
            <input type="text" name="catatan" maxlength="255" placeholder="Contoh: rumah pagar hijau, telepon dulu"
                   value="<?= e($old['catatan'] ?? '') ?>">
        </label>
        <?php if (isset($errors['catatan'])): ?><p class="error"><?= e($errors['catatan']) ?></p><?php endif; ?>

        <div class="aksi">
            <button type="submit" class="tombol">Simpan Jadwal</button>
            <a class="tombol tombol-garis" href="<?= e(url($batal)) ?>">Batal</a>
        </div>
    </form>
</section>

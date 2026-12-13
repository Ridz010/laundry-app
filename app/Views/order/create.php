<?php

declare(strict_types=1);

$barisLama = is_array($old['layanan'] ?? null) ? $old['layanan'] : [''];
$jumlahLama = is_array($old['jumlah'] ?? null) ? $old['jumlah'] : [];
$pelangganTerpilih = (int) ($old['id_pelanggan'] ?? $pilihPelanggan);
?>
<h1>Order Baru</h1>

<form method="post" action="<?= e(url('/order/store')) ?>" class="formulir" id="form-order"
      data-kelipatan="<?= e($kelipatan) ?>">
    <?= csrf_field($csrfToken) ?>

    <?php if ($jemput !== null): ?>
        <input type="hidden" name="id_antar_jemput" value="<?= e($jemput->getId()) ?>">
        <p class="pesan pesan-info">
            Order dari <a href="<?= e(url('/antar-jemput/show/' . $jemput->getId())) ?>">jemputan #<?= e($jemput->getId()) ?></a>
            · <?= e($jemput->getNamaPelanggan()) ?>, <?= e($jemput->getAlamat()) ?>
        </p>
        <?php if (isset($errors['id_antar_jemput'])): ?><p class="error"><?= e($errors['id_antar_jemput']) ?></p><?php endif; ?>
    <?php endif; ?>

    <section class="kartu">
        <h2>1. Pelanggan</h2>
        <label>Pilih pelanggan lama
            <select name="id_pelanggan">
                <option value="">— pilih —</option>
                <?php foreach ($pelanggan as $p): ?>
                    <option value="<?= e($p->getId()) ?>" <?= $pelangganTerpilih === $p->getId() ? 'selected' : '' ?>>
                        <?= e($p->getNama()) ?><?= $p->getNoHp() !== null ? ' · ' . e($p->getNoHp()) : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <?php if (isset($errors['id_pelanggan'])): ?><p class="error"><?= e($errors['id_pelanggan']) ?></p><?php endif; ?>

        <details <?= !empty($old['nama_pelanggan_baru']) ? 'open' : '' ?>>
            <summary>atau pelanggan baru</summary>
            <label>Nama pelanggan baru
                <input type="text" name="nama_pelanggan_baru" maxlength="100" value="<?= e($old['nama_pelanggan_baru'] ?? '') ?>">
            </label>
            <?php if (isset($errors['nama_pelanggan_baru'])): ?><p class="error"><?= e($errors['nama_pelanggan_baru']) ?></p><?php endif; ?>
            <label>No HP <span class="kecil">(boleh kosong)</span>
                <input type="tel" name="no_hp_baru" maxlength="20" value="<?= e($old['no_hp_baru'] ?? '') ?>">
            </label>
            <label>Lokasi / alamat <span class="kecil">(boleh kosong)</span>
                <input type="text" name="lokasi_baru" maxlength="255" placeholder="Alamat, area, atau patokan"
                       value="<?= e($old['lokasi_baru'] ?? '') ?>">
            </label>
            <?php foreach (['no_hp_baru', 'nama_pelanggan', 'no_hp', 'lokasi_baru', 'lokasi'] as $f): ?>
                <?php if (isset($errors[$f])): ?><p class="error"><?= e($errors[$f]) ?></p><?php endif; ?>
            <?php endforeach; ?>
        </details>
    </section>

    <section class="kartu">
        <h2>2. Layanan</h2>
        <p class="kecil">Satu layanan hanya sekali per order. Subtotal dibulatkan ke bawah ke kelipatan <?= e(rupiah($kelipatan)) ?>.</p>
        <div id="baris-layanan">
            <?php foreach ($barisLama as $i => $idLama): ?>
                <div class="baris-layanan">
                    <select name="layanan[]" aria-label="Layanan">
                        <option value="">— layanan —</option>
                        <?php foreach ($layanan as $l): ?>
                            <option value="<?= e($l->getId()) ?>" data-tarif="<?= e($l->getTarif()) ?>"
                                    data-satuan="<?= e($l->getSatuan()) ?>"
                                <?= (string) $idLama === (string) $l->getId() ? 'selected' : '' ?>>
                                <?= e($l->getLabel()) ?> · <?= e(rupiah($l->getTarif())) ?>/<?= e($l->getSatuan()) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <input type="number" name="jumlah[]" min="0.01" step="0.01" inputmode="decimal"
                           placeholder="Berat/jumlah" aria-label="Berat atau jumlah" value="<?= e($jumlahLama[$i] ?? '') ?>">
                    <output class="subtotal">-</output>
                    <button type="button" class="tombol tombol-garis tombol-kecil hapus-baris" aria-label="Hapus baris">✕</button>
                </div>
            <?php endforeach; ?>
        </div>
        <button type="button" class="tombol tombol-garis" id="tambah-baris">+ Tambah layanan</button>
        <?php if (isset($errors['detail'])): ?><p class="error"><?= e($errors['detail']) ?></p><?php endif; ?>
        <p class="total-perkiraan">Perkiraan total: <strong id="total-perkiraan">Rp0</strong></p>
    </section>

    <section class="kartu">
        <h2>3. Estimasi selesai</h2>
        <label>Tanggal &amp; jam
            <input type="datetime-local" name="estimasi_selesai" value="<?= e($old['estimasi_selesai'] ?? $estimasiBawaan) ?>">
        </label>
        <?php if (isset($errors['estimasi_selesai'])): ?><p class="error"><?= e($errors['estimasi_selesai']) ?></p><?php endif; ?>
    </section>

    <button type="submit" class="tombol tombol-penuh">Simpan Order</button>
</form>

<script src="<?= e(aset('/assets/js/order-form.js')) ?>"></script>

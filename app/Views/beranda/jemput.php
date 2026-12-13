<?php declare(strict_types=1) ?>
<main class="publik-bagian">
    <div class="publik-wadah publik-form">
        <a class="kecil" href="<?= e(url('/')) ?>">← Kembali ke beranda</a>
        <h1>Ajukan antar jemput</h1>
        <p class="kecil">Kami hubungi nomor Anda untuk konfirmasi jadwal sebelum kurir berangkat. Total biaya cucian dihitung setelah ditimbang di toko.</p>

        <?php if (!empty($flash['gagal'])): ?>
            <div class="pesan pesan-gagal" role="alert"><?= e($flash['gagal']) ?></div>
        <?php endif; ?>

        <form method="post" action="<?= e(url('/jemput')) ?>" class="formulir kartu">
            <?= csrf_field($csrfToken) ?>
            <label class="tersembunyi" aria-hidden="true">Situs
                <input type="text" name="situs" tabindex="-1" autocomplete="off">
            </label>

            <label>Nama
                <input type="text" name="nama_pelanggan" maxlength="100" autocomplete="name" required
                       value="<?= e($old['nama_pelanggan'] ?? '') ?>">
            </label>
            <?php if (isset($errors['nama_pelanggan'])): ?><p class="error"><?= e($errors['nama_pelanggan']) ?></p><?php endif; ?>

            <label>No HP / WhatsApp
                <input type="tel" name="no_hp" maxlength="20" inputmode="tel" autocomplete="tel" required
                       placeholder="08xxxxxxxxxx" value="<?= e($old['no_hp'] ?? '') ?>">
            </label>
            <?php if (isset($errors['no_hp'])): ?><p class="error"><?= e($errors['no_hp']) ?></p><?php endif; ?>

            <label>Alamat jemput
                <input type="text" name="alamat" maxlength="255" autocomplete="street-address" required
                       placeholder="Jalan, nomor rumah, atau patokan" value="<?= e($old['alamat'] ?? '') ?>">
            </label>
            <?php if (isset($errors['alamat'])): ?><p class="error"><?= e($errors['alamat']) ?></p><?php endif; ?>

            <label>Jam jemput yang diinginkan
                <input type="datetime-local" name="jadwal" required min="<?= e($jadwalMin) ?>"
                       value="<?= e($old['jadwal'] ?? $jadwalBawaan) ?>">
            </label>
            <?php if (isset($errors['jadwal'])): ?><p class="error"><?= e($errors['jadwal']) ?></p><?php endif; ?>

            <label>Catatan <span class="kecil">(boleh kosong)</span>
                <input type="text" name="catatan" maxlength="255" placeholder="Contoh: 2 bed cover, minta express"
                       value="<?= e($old['catatan'] ?? '') ?>">
            </label>
            <?php if (isset($errors['catatan'])): ?><p class="error"><?= e($errors['catatan']) ?></p><?php endif; ?>

            <button type="submit" class="tombol tombol-penuh">Kirim Permintaan</button>
        </form>
    </div>
</main>

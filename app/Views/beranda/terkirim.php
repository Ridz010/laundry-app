<?php

declare(strict_types=1);

$jadwal = new DateTimeImmutable($permintaan['jadwal']);
?>
<main class="publik-bagian">
    <div class="publik-wadah publik-form">
        <section class="kartu tengah">
            <p class="ikon-sukses" aria-hidden="true">✓</p>
            <h1>Permintaan terkirim</h1>
            <p>Terima kasih, <?= e($permintaan['nama']) ?>. Kami akan menghubungi <strong><?= e($permintaan['no_hp']) ?></strong> untuk memastikan jadwal jemput.</p>
        </section>

        <section class="kartu">
            <dl class="info">
                <dt>Alamat</dt><dd><?= e($permintaan['alamat']) ?></dd>
                <dt>Jam diminta</dt><dd><?= e(tanggal($jadwal, true)) ?></dd>
                <dt>Status</dt><dd><span class="badge badge-menunggu">Menunggu konfirmasi</span></dd>
            </dl>
            <p class="kecil">Jadwal baru pasti setelah kami konfirmasi. Kalau perlu mengubah jam, balas saja pesan konfirmasi kami.</p>
        </section>

        <div class="aksi">
            <?php if ($toko['whatsapp'] !== ''): ?>
                <a class="tombol" href="<?= e(tautan_wa($toko['whatsapp'], 'Halo, saya ' . $permintaan['nama'] . ', baru saja mengajukan jemput cucian.')) ?>" target="_blank" rel="noopener">Chat WhatsApp</a>
            <?php endif; ?>
            <a class="tombol tombol-garis" href="<?= e(url('/')) ?>">Kembali ke beranda</a>
        </div>
    </div>
</main>

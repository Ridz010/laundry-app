<?php declare(strict_types=1) ?>
<section class="publik-sambutan">
    <div class="publik-wadah publik-sambutan-grid">
        <div>
            <p class="publik-label">📍 <?= e($toko['alamat']) ?></p>
            <h1>Cucian numpuk? Biar kami yang jemput.</h1>
            <p class="publik-lead">Laundry kiloan dan satuan untuk baju harian, selimut, sprei, sampai bed cover. Antar sendiri ke toko, atau ajukan jemput dan kurir kami datang ke rumah.</p>
            <div class="aksi">
                <a class="tombol" href="<?= e(url('/jemput')) ?>">Ajukan Antar Jemput</a>
                <a class="tombol tombol-garis" href="#layanan">Lihat Layanan</a>
            </div>
        </div>
        <aside class="publik-ringkas">
            <?php if ($tarifTermurah !== null): ?>
                <p>Layanan kiloan mulai</p>
                <strong><?= e(rupiah($tarifTermurah)) ?><span>/kg</span></strong>
            <?php endif; ?>
            <ul>
                <li>Dijemput dan diantar balik ke rumah</li>
                <li>Pilihan reguler sampai express</li>
                <li>Total ditimbang di toko, ada nota</li>
            </ul>
        </aside>
    </div>
</section>

<section class="publik-bagian">
    <div class="publik-wadah">
        <div class="publik-keunggulan">
            <article>
                <h3>Tidak perlu keluar rumah</h3>
                <p>Isi form, kurir datang di jam yang disepakati, cucian diantar lagi setelah selesai.</p>
            </article>
            <article>
                <h3>Harga jelas di depan</h3>
                <p>Tarif per kilo atau per potong. Subtotal dibulatkan ke bawah ke ribuan terdekat.</p>
            </article>
            <article>
                <h3>Bisa express</h3>
                <p>Butuh cepat? Pilih layanan express saat cucian ditimbang di toko.</p>
            </article>
        </div>
    </div>
</section>

<section id="layanan" class="publik-bagian publik-bagian-putih">
    <div class="publik-wadah">
        <header class="publik-judul">
            <h2>Layanan &amp; tarif</h2>
            <p>Harga per kg atau per potong, sesuai tarif yang berlaku di toko.</p>
        </header>
        <?php if ($kategori === []): ?>
            <p class="kosong">Daftar tarif sedang diperbarui.</p>
        <?php else: ?>
            <div class="grid-tarif">
                <?php foreach ($kategori as $nama => $daftar): ?>
                    <article class="kartu-tarif">
                        <h3><?= e($nama) ?></h3>
                        <ul class="daftar daftar-rapat">
                            <?php foreach ($daftar as $l): ?>
                                <li><div>
                                    <span><?= e($l->getVarian() ?? 'Per ' . $l->getSatuan()) ?></span>
                                    <strong><?= e(rupiah($l->getTarif())) ?><span class="kecil">/<?= e($l->getSatuan()) ?></span></strong>
                                </div></li>
                            <?php endforeach; ?>
                        </ul>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<section id="cara-kerja" class="publik-bagian">
    <div class="publik-wadah">
        <header class="publik-judul">
            <h2>Cara kerja antar jemput</h2>
            <p>Empat langkah, dari form sampai cucian kembali ke rumah.</p>
        </header>
        <ol class="langkah langkah-grid">
            <li>
                <strong>Ajukan jemput</strong>
                <span>Isi nama, nomor WhatsApp, alamat, dan jam yang pas.</span>
            </li>
            <li>
                <strong>Konfirmasi</strong>
                <span>Kami hubungi lewat WhatsApp untuk memastikan jadwal.</span>
            </li>
            <li>
                <strong>Kurir menjemput</strong>
                <span>Cucian dibawa ke toko, ditimbang, lalu kami kirim totalnya.</span>
            </li>
            <li>
                <strong>Diantar balik</strong>
                <span>Setelah selesai, cucian diantar ke alamat Anda.</span>
            </li>
        </ol>
    </div>
</section>

<section class="publik-ajakan">
    <div class="publik-wadah">
        <h2>Siap kirim cucian hari ini?</h2>
        <p>Ajukan jemput sekarang, kami konfirmasi lewat WhatsApp.</p>
        <a class="tombol" href="<?= e(url('/jemput')) ?>">Ajukan Antar Jemput</a>
    </div>
</section>

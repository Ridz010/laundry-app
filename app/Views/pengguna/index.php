<?php

declare(strict_types=1);

use App\Models\Pengguna;
?>
<div class="judul-baris">
    <h1>Pengguna</h1>
    <a class="tombol" href="<?= e(url('/pengguna/create')) ?>">+ Tambah Kasir</a>
</div>

<section class="kartu">
    <ul class="daftar">
        <?php foreach ($daftar as $akun): ?>
            <li>
                <div>
                    <span>
                        <strong><?= e($akun->getUsername()) ?></strong>
                        <?php if ($akun->getId() === $idSaya): ?><span class="kecil">(Anda)</span><?php endif; ?><br>
                        <span class="<?= e(badge($akun->getPeran())) ?>"><?= e(ucfirst($akun->getPeran())) ?></span>
                        <span class="<?= e(badge($akun->isAktif() ? 'aktif' : 'nonaktif')) ?>"><?= $akun->isAktif() ? 'Aktif' : 'Nonaktif' ?></span>
                    </span>
                    <span class="aksi">
                        <a class="tombol tombol-garis tombol-kecil" href="<?= e(url('/pengguna/edit/' . $akun->getId())) ?>">Ubah</a>
                        <?php if ($akun->getId() !== $idSaya): ?>
                            <form method="post" action="<?= e(url('/pengguna/status/' . $akun->getId())) ?>"
                                  onsubmit="return confirm('<?= $akun->isAktif() ? 'Nonaktifkan akun ini? Akun tidak bisa login sampai diaktifkan lagi.' : 'Aktifkan kembali akun ini?' ?>');">
                                <?= csrf_field($csrfToken) ?>
                                <button type="submit" class="tombol tombol-kecil <?= $akun->isAktif() ? 'tombol-bahaya' : '' ?>">
                                    <?= $akun->isAktif() ? 'Nonaktifkan' : 'Aktifkan' ?>
                                </button>
                            </form>
                        <?php endif; ?>
                    </span>
                </div>
            </li>
        <?php endforeach; ?>
    </ul>
</section>

<section class="kartu">
    <h2>Pembagian peran</h2>
    <dl class="info">
        <dt>Kasir</dt>
        <dd class="normal">Operasional harian: dashboard, order, pembayaran, nota, pelanggan (tambah dan ubah), antar jemput, laporan, dan ganti password sendiri.</dd>
        <dt>Pemilik</dt>
        <dd class="normal">
            Semua yang bisa dilakukan kasir, ditambah:
            <ul>
                <?php foreach ($hakAkses as $hak => $peran): ?>
                    <?php if (!in_array(Pengguna::PERAN_KASIR, $peran, true)): ?>
                        <li><?= e(Pengguna::LABEL_HAK[$hak]) ?></li>
                    <?php endif; ?>
                <?php endforeach; ?>
            </ul>
        </dd>
    </dl>
    <p class="kecil">Akun yang tidak dipakai lagi cukup dinonaktifkan, tidak dihapus. Akun itu langsung keluar dari sesi yang sedang berjalan.</p>
</section>

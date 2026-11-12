<?php declare(strict_types=1) ?>
<h1>Laporan</h1>

<nav class="tab">
    <?php foreach ($daftarJenis as $kunci => $label): ?>
        <a href="<?= e(url('/laporan/lihat/' . $kunci)) ?>" class="<?= $kunci === $jenis ? 'aktif' : '' ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
</nav>

<form method="get" action="<?= e(url('/laporan/lihat/' . $jenis)) ?>" class="filter">
    <?php if ($jenis === 'bulanan'): ?>
        <input type="number" name="tahun" min="2000" max="2100" value="<?= e($filter['tahun']) ?>" aria-label="Tahun">
    <?php elseif ($jenis === 'harian'): ?>
        <input type="date" name="tanggal" value="<?= e($filter['tanggal']) ?>" aria-label="Tanggal">
    <?php elseif ($jenis === 'rincian'): ?>
        <input type="date" name="dari" value="<?= e($filter['dari']) ?>" aria-label="Dari tanggal">
        <input type="date" name="sampai" value="<?= e($filter['sampai']) ?>" aria-label="Sampai tanggal">
    <?php else: ?>
        <label class="pil"><input type="checkbox" name="semua" value="1" <?= $filter['semua'] === '1' ? 'checked' : '' ?>> Tampilkan juga yang lunas</label>
    <?php endif; ?>
    <button type="submit" class="tombol tombol-garis">Tampilkan</button>
    <a class="tombol tombol-garis" href="<?= e(url($urlCsv)) ?>">Unduh CSV</a>
</form>

<h2><?= e($judul) ?></h2>

<div class="grid-angka">
    <?php foreach ($ringkasan as $label => $nilai): ?>
        <div class="angka"><span class="label"><?= e($label) ?></span><strong><?= e($nilai) ?></strong></div>
    <?php endforeach; ?>
</div>

<?php if ($baris === []): ?>
    <p class="kosong">Tidak ada data untuk filter ini.</p>
<?php else: ?>
    <div class="tabel-gulir">
        <table class="tabel">
            <thead>
            <tr>
                <?php foreach ($kolom as [$label, $format]): ?>
                    <th class="<?= $format === 'uang' || $format === 'angka' ? 'kanan' : '' ?>"><?= e($label) ?></th>
                <?php endforeach; ?>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($baris as $b): ?>
                <tr>
                    <?php foreach ($kolom as $kunci => [, $format]): ?>
                        <td class="<?= $format === 'uang' || $format === 'angka' ? 'kanan' : '' ?>"><?= e(format_sel($b[$kunci] ?? null, $format)) ?></td>
                    <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

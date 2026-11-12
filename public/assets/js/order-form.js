// Form order baru: tambah/hapus baris layanan dan tampilkan perkiraan subtotal.
// Hanya untuk kenyamanan; harga resmi tetap dihitung ulang di server.
(function () {
    'use strict';

    var form = document.getElementById('form-order');
    if (!form) {
        return;
    }
    var wadah = document.getElementById('baris-layanan');
    var kelipatan = Number(form.dataset.kelipatan) || 1;
    var rupiah = new Intl.NumberFormat('id-ID');

    function bulatkan(nilai) {
        // Sama dengan OrderCucian::bulatkan(): ke bawah ke kelipatan terdekat.
        return Math.floor(Math.round(nilai * 100) / 100 / kelipatan) * kelipatan;
    }

    function hitung() {
        var total = 0;
        wadah.querySelectorAll('.baris-layanan').forEach(function (baris) {
            var opsi = baris.querySelector('select').selectedOptions[0];
            var jumlah = Number(baris.querySelector('input').value.replace(',', '.'));
            var keluaran = baris.querySelector('.subtotal');
            if (!opsi || !opsi.dataset.tarif || !(jumlah > 0)) {
                keluaran.textContent = '-';
                return;
            }
            var subtotal = bulatkan(jumlah * Number(opsi.dataset.tarif));
            total += subtotal;
            keluaran.textContent = 'Rp' + rupiah.format(subtotal);
        });
        document.getElementById('total-perkiraan').textContent = 'Rp' + rupiah.format(total);
    }

    document.getElementById('tambah-baris').addEventListener('click', function () {
        var baru = wadah.querySelector('.baris-layanan').cloneNode(true);
        baru.querySelector('select').value = '';
        baru.querySelector('input').value = '';
        wadah.appendChild(baru);
        baru.querySelector('select').focus();
        hitung();
    });

    wadah.addEventListener('click', function (e) {
        if (!e.target.classList.contains('hapus-baris')) {
            return;
        }
        var semua = wadah.querySelectorAll('.baris-layanan');
        var baris = e.target.closest('.baris-layanan');
        if (semua.length > 1) {
            baris.remove();
        } else {
            baris.querySelector('select').value = '';
            baris.querySelector('input').value = '';
        }
        hitung();
    });

    wadah.addEventListener('input', hitung);
    wadah.addEventListener('change', hitung);
    hitung();
}());

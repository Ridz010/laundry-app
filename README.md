# Fitrah Laundry Manager

Aplikasi manajemen transaksi cucian untuk Laundry Fitrah Express di Kilo 15, Balikpapan. Dibuat dengan PHP native dan MySQL sebagai studi kasus mata kuliah Pemrograman Lanjut (PBO) serta pengembangan dari rancangan basis data transaksi laundry.

Aplikasi ini membantu pemilik dan kasir mencatat pelanggan, tarif layanan, order cucian, pembayaran, status pengerjaan, nota, dan laporan tanpa harus mencatat semuanya di buku secara manual.

## Daftar isi

- [1. Fitur aplikasi](#1-fitur-aplikasi)
- [2. Teknologi dan persyaratan](#2-teknologi-dan-persyaratan)
- [3. Instalasi untuk pemula](#3-instalasi-untuk-pemula)
- [4. Login dan seed akun](#4-login-dan-seed-akun)
- [5. Cara menggunakan aplikasi](#5-cara-menggunakan-aplikasi)
- [6. Aturan bisnis](#6-aturan-bisnis)
- [7. Struktur folder](#7-struktur-folder)
- [8. Arsitektur dan alur program](#8-arsitektur-dan-alur-program)
- [9. Struktur database](#9-struktur-database)
- [10. Konsep pemrograman berorientasi objek](#10-konsep-pemrograman-berorientasi-objek)
- [11. Routing](#11-routing)
- [12. Pengujian](#12-pengujian)
- [13. Memperbarui database lama](#13-memperbarui-database-lama)
- [14. Keamanan dan penggunaan Git](#14-keamanan-dan-penggunaan-git)
- [15. Pemecahan masalah](#15-pemecahan-masalah)
- [16. Rencana pengembangan](#16-rencana-pengembangan)

## 1. Fitur aplikasi

| Fitur | Kegunaan |
| --- | --- |
| Login | Masuk sebagai pemilik atau kasir. |
| Dashboard | Melihat ringkasan transaksi berdasarkan tanggal dan transaksi bernilai besar. |
| Pelanggan | Tambah, cari, lihat, ubah, dan hapus pelanggan sesuai hak akses. |
| Lokasi pelanggan | Menyimpan alamat, area, atau patokan opsional. Dipakai sebagai alamat bawaan antar jemput. |
| Antar jemput | Permintaan jemput dari website atau petugas, konfirmasi, penugasan kurir, berangkat, selesai, atau batal dengan alasan. |
| Landing page | Halaman publik berisi layanan, tarif, cara kerja, dan tombol ke form pengajuan antar jemput. |
| Pengguna | Pemilik menambah kasir, mengubah peran, me-reset password, dan menonaktifkan akun. |
| Layanan | Mengelola jenis layanan, varian, satuan, dan tarif. |
| Order | Membuat order untuk pelanggan lama atau baru dengan satu atau lebih layanan. |
| Pembayaran | Mencatat DP atau pelunasan melalui Tunai, Transfer, QRIS, atau E-Wallet. |
| Status cucian | Memantau progres cucian hingga diambil. |
| Nota | Melihat dan mencetak nota order. |
| Laporan | Menampilkan rekap bulanan, harian, sisa tagihan, rincian nota, dan ekspor CSV. |

### Hak akses

Aplikasi punya dua peran. **Kasir** menjalankan operasional harian. **Pemilik** bisa melakukan semua yang dikerjakan kasir, ditambah hal yang menyangkut aturan usaha dan akun.

| Aktivitas | Pemilik | Kasir |
| --- | --- | --- |
| Dashboard, order, pembayaran, nota, laporan | Ya | Ya |
| Konfirmasi, jadwalkan, berangkatkan, selesaikan, batalkan antar jemput | Ya | Ya |
| Tambah, lihat, cari, ubah pelanggan | Ya | Ya |
| Lihat layanan dan tarif | Ya | Ya |
| Ganti password sendiri (klik nama akun di kanan atas) | Ya | Ya |
| Hapus pelanggan tanpa riwayat order | Ya | Tidak |
| Tambah, ubah, hapus layanan dan tarif | Ya | Tidak |
| Tambah kasir, ubah peran, reset password, nonaktifkan akun (menu **Pengguna**) | Ya | Tidak |

Hak khusus pemilik didefinisikan di satu tempat, `Pengguna::HAK_AKSES`. Controller memeriksanya lewat `wajibHak()` atau `hakHalaman()`, dan view lewat helper `boleh()`, sehingga menu dan tombol yang tidak boleh dipakai kasir juga tidak tampil. Kasir yang membuka URL khusus pemilik secara langsung mendapat halaman 403.

## 2. Teknologi dan persyaratan

- PHP 8.1 atau lebih baru, tanpa framework dan tanpa Composer.
- MySQL 8.0.16+ (mendukung constraint `CHECK` dan ekspresi default yang digunakan skema). MariaDB yang kompatibel mungkin dapat digunakan, tetapi kompatibilitasnya perlu diuji.
- Ekstensi PHP `mbstring`, `pdo_mysql` (driver PDO), dan `mysqli` (driver MySQLi; gunakan build dengan mysqlnd). Aktifkan keduanya apabila ingin menguji kedua driver.
- HTML, CSS, dan JavaScript native; tidak perlu Node.js atau npm untuk menjalankan aplikasi.
- Laragon, XAMPP, atau PHP dan MySQL yang sudah dipasang terpisah.
- Browser dan editor seperti VS Code.

PHP menjalankan aturan bisnis, MySQL menyimpan data, dan browser menampilkan hasilnya. Bayangkan aplikasi ini seperti petugas laundry: PHP menerima permintaan, MySQL adalah buku catatannya, dan browser adalah meja pelayanan.

## 3. Instalasi untuk pemula

### 3.1 Siapkan program

1. Instal Laragon atau XAMPP, lalu jalankan MySQL. Jalankan Apache juga jika ingin mengakses aplikasi melalui Apache.
2. Ekstrak ZIP proyek. Untuk Laragon, folder bisa ditempatkan di `C:\laragon\www\LaundryApp`. Untuk XAMPP, gunakan `C:\xampp\htdocs\LaundryApp`. Jika memakai server bawaan PHP, lokasi folder bebas.
3. Buka folder `LaundryApp` di VS Code dan buka terminal melalui menu **Terminal > New Terminal**. Pastikan terminal berada di folder yang berisi `app`, `database`, dan `public`.
4. Periksa PHP dan ekstensi yang aktif:

```bash
php -v
php -m
```

Jika PHP atau MySQL tidak dikenali di terminal Windows, gunakan terminal Laragon atau tambahkan folder PHP dan MySQL ke PATH. Pada XAMPP, PHP biasanya berada di `C:\xampp\php` dan MySQL di `C:\xampp\mysql\bin`.

### 3.2 Buat file konfigurasi

File `.env` berisi pengaturan lokal. Salin `.env.example` menjadi `.env` menggunakan salah satu perintah berikut.

PowerShell:

```powershell
Copy-Item .env.example .env
```

Command Prompt:

```bat
copy .env.example .env
```

Linux, macOS, atau Git Bash:

```bash
cp .env.example .env
```

Buka `.env` dan sesuaikan pengaturannya:

```dotenv
APP_NAME="Fitrah Laundry Manager"
APP_DEBUG=false
APP_TIMEZONE=Asia/Makassar
DB_DRIVER=pdo
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=db_laundry
DB_USER=root
DB_PASS=
AMBANG_TRANSAKSI_BESAR=30000
```

| Pengaturan | Arti |
| --- | --- |
| `APP_NAME` | Nama yang ditampilkan aplikasi. |
| `APP_DEBUG` | Menampilkan detail kesalahan jika `true`; gunakan `false` pada penggunaan nyata. |
| `APP_TIMEZONE` | Zona waktu aplikasi (WITA). |
| `DB_DRIVER` | Pilih `pdo` atau `mysqli`. |
| `DB_HOST`, `DB_PORT` | Alamat dan port server database. |
| `DB_NAME` | Nama database; default `db_laundry`, sesuai skrip SQL. |
| `DB_USER`, `DB_PASS` | Username dan password MySQL, bukan password login laundry. |
| `AMBANG_TRANSAKSI_BESAR` | Batas transaksi besar untuk dashboard/laporan harian. |

Jika MySQL lokal tidak memiliki password, biarkan `DB_PASS=` kosong. Jika memiliki password, isi sesuai konfigurasi MySQL Anda.

### 3.3 Buat tabel database dan masukkan data awal

**Peringatan:** `schema.sql` menghapus tabel aplikasi yang sudah ada sebelum membuatnya kembali. Jalankan hanya pada instalasi baru atau database latihan. Untuk database yang sudah memiliki data, ikuti bagian [13](#13-memperbarui-database-lama).

**Pilihan A — phpMyAdmin (disarankan bagi pemula)**

1. Buka phpMyAdmin melalui Laragon/XAMPP, biasanya `http://localhost/phpmyadmin/` jika tersedia.
2. Buka tab **Import**, pilih `database/schema.sql`, lalu jalankan. Skrip membuat database `db_laundry` dan enam tabel.
3. Pilih database `db_laundry`, buka **Import** lagi, pilih `database/seed.sql`, lalu jalankan.
4. Akun latihan sudah tersedia setelah `seed.sql` berhasil diimpor. Tidak perlu menjalankan seed PHP.

**Pilihan B — terminal MySQL**

Buka Command Prompt, Git Bash, atau terminal Linux/macOS dari folder proyek. PowerShell tidak mendukung bentuk pengalihan `<` ini; gunakan Command Prompt atau pilihan A.

```bash
mysql -u root -p < database/schema.sql
mysql -u root -p < database/seed.sql
```

Jika MySQL meminta password, ketik password MySQL dan tekan Enter. Jika tidak ada password, cukup tekan Enter. Gunakan `-h`, `-P`, dan username yang sesuai jika koneksi bukan konfigurasi default.

### 3.4 Jalankan aplikasi

Cara paling sederhana (tidak memerlukan konfigurasi virtual host Apache):

```bash
php -S localhost:8000 -t public public/index.php
```

Buka `http://localhost:8000` di browser. Halaman pertama adalah landing page untuk pelanggan; petugas masuk lewat tombol **Masuk** atau langsung ke `/login`. Jangan tutup terminal selama server digunakan. Tekan Ctrl+C untuk menghentikan server. Server bawaan PHP hanya untuk pengembangan lokal.

Alternatif dengan Apache:

- Laragon: buat atau sesuaikan virtual host agar document root mengarah ke folder `LaundryApp/public`, lalu buka URL yang dikonfigurasi, misalnya `http://laundryapp.test`.
- XAMPP/Apache: jika `mod_rewrite` dan `AllowOverride` sudah aktif, konfigurasi `.htaccess` bawaan mendukung akses melalui `http://localhost/LaundryApp/`. Lebih disarankan mengarahkan document root virtual host langsung ke `public/`.

Folder `public` adalah pintu masuk aplikasi. Jangan mengekspos `.env`, `app`, `database`, atau `storage` sebagai file publik.

## 4. Login dan seed akun

Seed adalah data awal untuk latihan. Semua data awal, termasuk akun pengguna, berada di `database/seed.sql`.

### Akun latihan

| Username | Password | Peran |
| --- | --- | --- |
| `samsudin` | `fitrah123` | `pemilik` |
| `kasir01` | `kasir123` | `kasir` |

Kedua akun langsung tersedia setelah mengimpor `seed.sql`. Bagian SQL untuk akun latihan adalah:

```sql
INSERT INTO pengguna (username, password_hash, peran) VALUES
  ('samsudin', 'fitrah123', 'pemilik'),
  ('kasir01', 'kasir123', 'kasir');
```

### Bagaimana password bekerja?

Password seed ditulis sebagai teks biasa dan untuk sementara disimpan apa adanya di database. Ketika akun login pertama kali dengan password yang benar, aplikasi langsung menggantinya dengan hasil `password_hash()`. Login berikutnya memakai `password_verify()` seperti akun lain. Mekanisme ini berlaku untuk semua akun yang kolom `password_hash`-nya masih berisi teks biasa, jadi akun seed baru cukup ditulis polos di `seed.sql`. Aplikasi mengenali hash lewat `password_get_info()`: nilai yang sudah berupa hash tidak pernah dibandingkan sebagai teks biasa, sehingga hash yang bocor tidak bisa dipakai sebagai password. Password yang salah tidak mengubah database.

Hash adalah hasil pengolahan satu arah, seperti sidik jari password, bukan enkripsi yang bisa dibalik. Akun baru dan penggantian password, baik lewat menu **Pengguna**, halaman ganti password, maupun `buat_pengguna.php`, langsung menggunakan hash.

Seed ini hanya untuk latihan lokal. Sebelum aplikasi digunakan di server publik, jangan impor akun demo; buat akun dengan password unik menggunakan perintah di bawah. Jika akun demo terlanjur diimpor, ganti password sebelum membuka akses aplikasi. Git push tidak otomatis membuat hash atau mengganti password.

### Menambah kasir

Cara utama adalah lewat aplikasi:

1. Masuk sebagai pemilik, buka menu **Pengguna**, klik **+ Tambah Kasir**.
2. Isi username, pilih peran (bawaannya kasir), isi password awal dua kali, lalu simpan.
3. Berikan username dan password awal kepada kasir. Kasir sebaiknya langsung menggantinya lewat nama akun di kanan atas > **Ganti Password**.

Dari menu yang sama, pemilik bisa:

- **Ubah**: mengganti peran atau me-reset password kasir yang lupa password.
- **Nonaktifkan**: menutup akses kasir yang sudah berhenti. Akun tidak dihapus, jadi bisa diaktifkan lagi. Sesi yang sedang login langsung berakhir pada permintaan berikutnya.

Ada dua pengaman: pemilik tidak bisa menonaktifkan atau mengubah peran akunnya sendiri, dan pemilik aktif terakhir tidak bisa diturunkan atau dinonaktifkan. Dengan begitu, aplikasi tidak pernah kehilangan pemilik.

### Lewat terminal

Untuk instalasi awal, atau jika semua akun pemilik terkunci, jalankan dari terminal proyek:

```bash
php database/buat_pengguna.php kasir01 ContohPasswordKasir123 kasir
php database/buat_pengguna.php samsudin ContohPasswordBaru123 pemilik
```

Ganti contoh password dengan password Anda sendiri. Perintah membuat akun jika belum ada, atau memperbarui password dan peran jika username sudah ada. Username harus berisi huruf kecil, angka, titik, atau garis bawah (3–50 karakter). Password minimal 8 karakter. Karena password diberikan sebagai argumen CLI, hindari menyimpannya di riwayat terminal yang dibagikan.

## 5. Cara menggunakan aplikasi

Tangkapan layar setiap halaman ada di `public/assets/screenshot/`, diurutkan sesuai alur pemakaian:

| Folder | Isi |
|---|---|
| `01-publik` | Beranda (desktop dan ponsel), form ajukan jemput, validasi, halaman terkirim |
| `02-login` | Login, login gagal, dashboard pemilik |
| `03-antar-jemput` | Jemput dari permintaan website sampai order dibuat, jadwal antar sampai diterima, contoh batal, form petugas |
| `04-order` | Pembayaran DP, status Selesai, Diambil dan lunas, nota, daftar dan form order |
| `05-master-data` | Pelanggan dan layanan dari sisi pemilik |
| `06-laporan` | Laporan bulanan, harian, sisa tagihan, rincian nota |
| `07-pengguna` | Kelola pengguna: tambah kasir, ubah, nonaktifkan, ganti password |
| `08-kasir` | Tampilan kasir: menu tanpa Pengguna, layanan tanpa tombol kelola, 403, login akun nonaktif |

Gambar diambil dari aplikasi yang dijalankan dengan `schema.sql` dan `seed.sql`, lalu dipakai sesuai alur di atas. Nomor order, jemputan, dan tanggal di gambar mengikuti waktu pengambilan.

### 5.1 Dashboard

Setelah login, Anda masuk ke dashboard (`/dashboard`). Data awal mencakup 9 pelanggan, 27 layanan, 9 order pada **16 Oktober 2026**, dengan nilai order Rp282.000 dan satu pembayaran Rp44.000. Pilih tanggal 16 Oktober 2026 untuk melihat data tersebut. Setiap pelanggan seed sudah punya nomor HP dan lokasi fiktif di sekitar Km 15, dan ada lima contoh antar jemput yang mewakili tiap status (Menunggu, Dijadwalkan, Selesai, Batal). Tarif awal perlu diverifikasi kembali dengan pemilik sebelum penggunaan nyata.

### 5.2 Tambah pelanggan

1. Buka menu **Pelanggan > + Tambah**.
2. Isi nama pelanggan (wajib), nomor HP (opsional), dan lokasi/alamat (opsional).
3. Klik **Simpan**. Anda dapat mencari pelanggan berdasarkan nama, nomor HP, atau lokasi, serta mengubah atau melihat riwayat order pelanggan.

Contoh data fiktif: nama Budi, nomor HP 081234567890, lokasi `Kilo 15, dekat minimarket`. Lokasi adalah teks maksimal 255 karakter, bukan koordinat GPS. Pelanggan yang belum memiliki alamat tetap dapat dilayani.

### 5.3 Atur layanan

Masuk sebagai pemilik, buka menu **Layanan**, lalu tambah atau ubah layanan. Misalnya Cuci Lipat, varian Reguler, satuan kg, tarif Rp8.000. Harga lama pada order tidak berubah ketika tarif diperbarui.

### 5.4 Buat order

1. Klik **+ Order Baru**.
2. Pilih pelanggan yang sudah ada, atau buka bagian pelanggan baru lalu isi nama, nomor HP, dan lokasi. Jika nama pelanggan baru diisi, aplikasi memakai pelanggan baru.
3. Pilih layanan dan masukkan jumlah/berat. Tambahkan baris jika diperlukan.
4. Isi estimasi selesai jika diperlukan. Periksa total perkiraan, lalu simpan order.

Contoh: Cuci Lipat Express 3,7 kg × Rp12.000 menghasilkan Rp44.400, lalu dibulatkan ke bawah menjadi Rp44.000.

### 5.5 Catat pembayaran dan status

Buka detail order, pilih metode pembayaran, lalu isi nominal. Contoh tagihan Rp44.000: pembayaran Rp20.000 menjadikan status DP dengan sisa Rp24.000; pembayaran Rp24.000 berikutnya menjadikan status Lunas. Pembayaran di atas sisa tagihan ditolak.

Ubah status cucian dari Diterima ke Diproses, Selesai, atau Diambil. Status tidak dapat mundur; aplikasi mengizinkan melompati tahap ke status yang lebih maju. Waktu pengambilan diisi otomatis ketika status berubah menjadi Diambil. Status pembayaran dan status cucian merupakan dua hal terpisah.

### 5.6 Antar jemput

**Permintaan masuk** lewat dua jalur:

- **Pelanggan** membuka landing page, klik **Ajukan Antar Jemput**, lalu mengisi form (nama, nomor HP, alamat, jam). Jika nomor HP sudah terdaftar, permintaan masuk ke pelanggan itu; jika belum, pelanggan baru dibuat dengan alamat tersebut sebagai lokasi. Status awalnya **Menunggu** karena belum dikonfirmasi.
- **Petugas** membuat jadwal dari menu **Antar Jemput > + Jemput**, tombol **+ Jemput** di halaman pelanggan, atau **+ Jadwalkan antar** di detail order. Jadwal dari petugas langsung berstatus **Dijadwalkan**.

**Alur status**

```mermaid
stateDiagram-v2
    [*] --> Menunggu: form website
    [*] --> Dijadwalkan: dibuat petugas
    Menunggu --> Dijadwalkan: konfirmasi jadwal
    Dijadwalkan --> DalamPerjalanan: kurir berangkat
    DalamPerjalanan --> Dijadwalkan: jadwal ulang
    DalamPerjalanan --> Selesai: jemput, order dibuat
    DalamPerjalanan --> Selesai: antar, diterima pelanggan
    Menunggu --> Batal
    Dijadwalkan --> Batal
    DalamPerjalanan --> Batal
```

| Langkah | Siapa | Yang terjadi |
| --- | --- | --- |
| Konfirmasi | Kasir/pemilik | Hubungi pelanggan lewat tombol WhatsApp di halaman detail, sepakati jam, lalu simpan jadwal. Nama kurir boleh diisi sekarang atau nanti. |
| Berangkat | Kasir/pemilik | Nama kurir wajib diisi. Untuk **antar**, cucian harus sudah berstatus Selesai di order. |
| Jadwal ulang | Kasir/pemilik | Jika pelanggan tidak di tempat, jadwal bisa diubah; status kembali ke Dijadwalkan. |
| Jemput selesai | Kasir/pemilik | Saat cucian sampai di toko, klik **Timbang & Buat Order**. Setelah order tersimpan, jemputan otomatis terhubung ke order itu dan berstatus Selesai. Jemputan tidak bisa ditandai Selesai tanpa order. |
| Antar selesai | Kasir/pemilik | Klik **Sudah Diterima Pelanggan**. Order otomatis menjadi Diambil. Jika masih ada sisa tagihan, aplikasi mengingatkan untuk mencatat pembayarannya. |
| Batal | Kasir/pemilik | Wajib menulis alasan. Bisa dilakukan selama belum Selesai. |

Menu **Antar Jemput** punya tab **Aktif**, **Perlu konfirmasi** (dengan jumlah permintaan baru), **Selesai**, **Batal**, dan **Semua**. Dashboard juga menampilkan jumlah permintaan baru dan jadwal antar jemput sampai hari ini.
Data toko di landing page dan nota (nama, alamat, nomor WhatsApp, jam buka) diatur lewat `.env` dengan kunci `TOKO_NAMA`, `TOKO_ALAMAT`, `TOKO_WHATSAPP`, dan `TOKO_JAM_BUKA`. Nomor WhatsApp dan jam buka hanya tampil jika diisi.

### 5.7 Cetak nota dan lihat laporan

Buka detail order dan pilih nota untuk mencetak. Menu **Laporan** menyediakan rekap bulanan, harian, sisa tagihan, dan rincian nota. Gunakan filter tanggal atau tahun, lalu ekspor CSV jika ingin membukanya di Excel atau aplikasi spreadsheet lainnya.

## 6. Aturan bisnis

- Subtotal setiap layanan = jumlah × harga satuan, dibulatkan ke bawah ke kelipatan Rp1.000 oleh `OrderCucian::bulatkan()`. Total order adalah penjumlahan seluruh subtotal.
- Satu jenis layanan hanya dapat muncul sekali dalam satu order.
- Tarif disalin ke `detail_order.harga_satuan` pada saat membuat order agar riwayat harga terjaga.
- Order dan detail dibuat dalam transaksi database; pembayaran dan perubahan status pembayaran juga dilakukan dalam transaksi. Jika gagal, perubahan dibatalkan (rollback).
- Pembayaran harus positif dan tidak boleh melebihi sisa tagihan. Status dihitung menjadi Belum Bayar, DP, atau Lunas berdasarkan total pembayaran.
- Status cucian hanya maju; waktu ambil tidak boleh sebelum tanggal masuk.
- Pelanggan yang memiliki riwayat order tidak dapat dihapus karena foreign key `RESTRICT`.
- Dashboard menganggap order di atas ambang Rp30.000 sebagai transaksi besar secara default.
- Nama pelanggan wajib diisi (maksimal 100 karakter); nomor HP opsional (8–15 digit, tanda `+` di awal diperbolehkan); lokasi opsional (maksimal 255 karakter). Lokasi kosong disimpan sebagai `NULL`.
- Alamat antar jemput disimpan per jadwal, bukan hanya di data pelanggan, sehingga riwayat tetap benar walau pelanggan pindah alamat.
- Jadwal antar jemput tidak boleh sebelum hari ini; dari landing page, jam jemput harus setelah jam sekarang.
- Permintaan dari website wajib dikonfirmasi petugas dulu. Kurir wajib diisi sebelum berangkat, dan pembatalan wajib disertai alasan.
- Pengantaran wajib terhubung ke order yang belum Diambil, hanya bisa berangkat setelah cucian Selesai, dan satu order hanya boleh punya satu pengantaran yang belum selesai.
- Jemputan hanya selesai lewat pembuatan order untuk pelanggan yang sama, setelah kurir berangkat.
- Form jemput publik dilindungi CSRF, field jebakan untuk bot, dan jeda 2 menit per sesi antar-permintaan.

## 7. Struktur folder

```text
LaundryApp/
├── app/
│   ├── Controllers/        Penghubung permintaan dan aturan aplikasi
│   ├── Core/               Fondasi MVC, routing, session, CSRF, logging
│   ├── Database/           Koneksi PDO/MySQLi dan QueryBuilder
│   ├── Exceptions/         Jenis kesalahan aplikasi
│   ├── Laporan/            Interface dan implementasi laporan
│   ├── Models/             Entitas dan operasi database
│   ├── Validation/         Pemeriksaan input
│   ├── Views/              Tampilan HTML
│   └── helpers.php         Fungsi bantu URL, format rupiah, escaping, dll.
├── config/
│   ├── config.php          Membaca .env
│   └── routes.php          Daftar URL dan controller
├── database/
│   ├── migrations/
│   │   ├── 001_tambah_lokasi_pelanggan.sql
│   │   ├── 002_tambah_antar_jemput.sql
│   │   ├── 003_perbarui_alur_antar_jemput.sql
│   │   └── 004_status_aktif_pengguna.sql
│   ├── schema.sql          Definisi tabel
│   ├── seed.sql            Data awal bisnis dan akun demo
│   └── buat_pengguna.php   Pembuatan/perubahan akun
├── public/
│   ├── assets/
│   │   ├── css/            Gaya tampilan
│   │   ├── js/             Interaksi form order
│   │   ├── flowdiagram/    ERD, flowchart, state, dan sequence diagram
│   │   └── screenshot/     Tangkapan layar per alur
│   ├── .htaccess
│   └── index.php           Pintu masuk aplikasi
├── storage/logs/           Lokasi log kesalahan
├── tests/                  Pengujian CLI tanpa PHPUnit
├── .env.example            Contoh konfigurasi yang aman dibagikan
├── .gitignore
├── .htaccess
└── README.md
```

## 8. Arsitektur dan alur program

Aplikasi memakai MVC (Model–View–Controller). Analoginya seperti restoran: Controller adalah pelayan yang menerima pesanan, Model adalah dapur yang mengolah pesanan sesuai aturan, dan View adalah penyajian hasilnya kepada pelanggan. Database menyimpan catatan yang diperlukan.

```mermaid
flowchart TD
    A[Browser] --> B[public/index.php]
    B --> C[Router]
    C --> D[Controller]
    D --> E[Validator]
    E --> F[Model]
    F --> G[QueryBuilder]
    G --> H[DatabaseInterface]
    H --> I[PDO atau MySQLi]
    I --> J[(MySQL)]
    F --> D
    D --> K[View]
    K --> A
```

- **Model:** mengatur data dan aturan domain, misalnya `Pelanggan.php` dan `OrderCucian.php`.
- **View:** menampilkan formulir, daftar, atau informasi kepada pengguna.
- **Controller:** menerima input, menjalankan validasi, memanggil model, dan menentukan respons.
- **Router:** memilih controller berdasarkan metode HTTP dan URL.
- **QueryBuilder:** membangun SQL secara terstruktur menggunakan parameter.
- **DatabaseInterface:** kontrak metode agar PDO dan MySQLi bisa saling menggantikan.

### Contoh alur tambah pelanggan

1. Browser mengirim POST `/pelanggan/store`.
2. `public/index.php` memeriksa token CSRF dan membuat koneksi database.
3. `Router` memanggil `PelangganController::store()`.
4. `Validator` memeriksa nama, nomor HP, dan lokasi.
5. `Pelanggan::buat()` membuat objek pelanggan, lalu `simpan()` memasukkan data melalui QueryBuilder.
6. Controller mengarahkan pengguna ke halaman detail pelanggan jika berhasil atau kembali ke form jika input salah.

### Mengganti driver database

Ubah `DB_DRIVER=pdo` menjadi `DB_DRIVER=mysqli` di `.env` untuk menggunakan MySQLi. Tidak perlu mengubah controller atau model. `ConnectionFactory` membuat implementasi yang sesuai, sedangkan kode lain memakai kontrak `DatabaseInterface`.

### Diagram

Semua diagram ada di `public/assets/flowdiagram/` dan sudah mengikuti kode saat ini, termasuk antar jemput, status aktif pengguna, dan lokasi pelanggan.

| No | Berkas | Isi |
|---|---|---|
| 01 | `01_erd_fisik.png` | Tabel, tipe kolom, kunci, dan aturan hapus |
| 02 | `02_erd_konseptual.png` | ERD notasi Chen |
| 03 | `03_alur_sistem_request.png` | Perjalanan satu request: CSRF, router, login, akun aktif, hak akses |
| 04 | `04_user_flow_utama.png` | Navigasi pengunjung publik dan petugas |
| 05 | `05_flow_login.png` | Login, kunci 5 kali gagal, rehash password seed, logout |
| 06 | `06_flow_buat_order.png` | Simpan order, termasuk order dari jemputan |
| 07 | `07_flow_pembayaran.png` | Catat pembayaran dan hitung status bayar |
| 08 | `08_flow_status_cucian.png` | Ubah status cucian, termasuk Diambil otomatis dari antar |
| 09 | `09_state_diagram_status.png` | Status cucian dan status pembayaran |
| 10 | `10_flow_master_data.png` | Pelanggan dan layanan |
| 11 | `11_flow_laporan.png` | Empat laporan dan unduh CSV |
| 12 | `12_sequence_proses_bisnis.png` | Urutan dari pengajuan jemput sampai lunas |
| 13 | `13_flow_pengajuan_jemput_publik.png` | Form jemput di website |
| 14 | `14_flow_antar_jemput_petugas.png` | Jemput dan antar oleh petugas |
| 15 | `15_state_diagram_antar_jemput.png` | Status antar jemput |
| 16 | `16_flow_kelola_pengguna.png` | Kelola pengguna dan ganti password |

## 9. Struktur database

Database bernama `db_laundry`. Terdapat tujuh tabel. Primary key (PK) adalah identitas unik suatu baris; foreign key (FK) adalah penghubung ke tabel lain.

| Tabel | Kolom utama dan kegunaan |
| --- | --- |
| `pelanggan` | `id_pelanggan` (PK), `nama_pelanggan`, `no_hp`, `lokasi` — data pelanggan. |
| `layanan` | `id_layanan` (PK), `nama_layanan`, `varian`, `satuan`, `tarif` — katalog layanan. |
| `order_cucian` | `id_order` (PK), `id_pelanggan` (FK), tanggal masuk, estimasi selesai, waktu ambil, status cucian, status pembayaran, total harga. |
| `detail_order` | `id_order` dan `id_layanan` (PK gabungan sekaligus FK), jumlah, harga satuan, subtotal. |
| `pembayaran` | `id_pembayaran` (PK), `id_order` (FK), metode, jumlah bayar, waktu pembayaran. |
| `pengguna` | `id_pengguna` (PK), `username`, `password_hash`, `peran`, `aktif` — akun aplikasi. |
| `antar_jemput` | `id_antar_jemput` (PK), `id_pelanggan` (FK), `id_order` (FK, boleh kosong untuk jemput), jenis, sumber (Pelanggan/Petugas), alamat, jadwal, status, kurir, catatan, alasan batal, waktu dicatat, waktu selesai. |

```mermaid
erDiagram
    PELANGGAN ||--o{ ORDER_CUCIAN : memiliki
    ORDER_CUCIAN ||--o{ DETAIL_ORDER : berisi
    LAYANAN ||--o{ DETAIL_ORDER : digunakan
    ORDER_CUCIAN ||--o{ PEMBAYARAN : dibayar
    PELANGGAN ||--o{ ANTAR_JEMPUT : meminta
    ORDER_CUCIAN |o--o{ ANTAR_JEMPUT : terkait
    PELANGGAN {
        int id_pelanggan PK
        varchar nama_pelanggan
        varchar no_hp
        varchar lokasi
    }
    LAYANAN {
        int id_layanan PK
        varchar nama_layanan
        varchar varian
        varchar satuan
        decimal tarif
    }
    ORDER_CUCIAN {
        int id_order PK
        int id_pelanggan FK
        date tanggal_masuk
        datetime estimasi_selesai
        datetime waktu_ambil
        enum status_cucian
        enum status_pembayaran
        decimal total_harga
    }
    DETAIL_ORDER {
        int id_order PK, FK
        int id_layanan PK, FK
        decimal jumlah
        decimal harga_satuan
        decimal subtotal
    }
    PEMBAYARAN {
        int id_pembayaran PK
        int id_order FK
        enum metode_pembayaran
        decimal jumlah_bayar
        datetime waktu_pembayaran
    }
    PENGGUNA {
        int id_pengguna PK
        varchar username
        varchar password_hash
        enum peran
    }
```

Satu pelanggan dapat memiliki banyak order. Satu order dapat berisi beberapa layanan melalui tabel detail dan dapat memiliki beberapa pembayaran. Tabel pengguna berdiri sendiri pada rancangan sekarang; belum ada pencatatan petugas per transaksi.

### Atribut lokasi pelanggan

| Kolom | Tipe | Wajib | Keterangan |
| --- | --- | --- | --- |
| `id_pelanggan` | INT | Ya | ID otomatis, primary key. |
| `nama_pelanggan` | VARCHAR(100) | Ya | Nama pelanggan. |
| `no_hp` | VARCHAR(20) | Tidak | Nomor kontak, unik jika diisi. |
| `lokasi` | VARCHAR(255) | Tidak | Alamat, area, atau patokan pelanggan. |

Lokasi disimpan pada master pelanggan agar dapat digunakan kembali pada order berikutnya. Ini belum merupakan sistem pengantaran. Untuk antar jemput nyata, alamat pengambilan/pengantaran per order sebaiknya disimpan terpisah agar riwayat tetap benar ketika pelanggan pindah alamat.

## 10. Konsep pemrograman berorientasi objek

Kode tidak diberi komentar penjelasan; bagian ini menjadi panduan membaca kode. PBO mengelompokkan data dan perilaku ke dalam objek. Misalnya, pelanggan memiliki nama, nomor HP, dan lokasi sekaligus tindakan untuk memperbarui atau menyimpan data tersebut.

| Konsep | Penjelasan sederhana | Contoh dalam proyek |
| --- | --- | --- |
| Class dan object | Class adalah cetakan; object adalah hasil cetakannya. | `Pelanggan`, objek dari `Pelanggan::buat()` |
| Constructor | Metode yang dijalankan ketika objek dibentuk. | `Pelanggan::__construct()` |
| Static member | Dapat dipanggil melalui class tanpa objek terlebih dahulu. | `Pelanggan::buat()`, `OrderCucian::bulatkan()` |
| Constant | Nilai tetap sebagai sumber aturan. | `OrderCucian::KELIPATAN_PEMBULATAN` |
| Encapsulation | Menutup data internal dan mengontrol perubahan melalui metode. | Property private, `setNama()`, `setLokasi()`, `getLokasi()` |
| Inheritance | Class turunan mewarisi fondasi class induk. | `Pelanggan extends Model` |
| Abstraction | Menentukan fondasi umum tanpa merinci semua implementasi. | `abstract Model`, `abstract Controller` |
| Interface | Kontrak yang harus dipenuhi oleh implementasi. | `DatabaseInterface`, `Laporan` |
| Polymorphism | Implementasi berbeda dipakai dengan kontrak yang sama. | `PdoConnection` dan `MysqliConnection`; beberapa jenis laporan |
| Exception | Memberi sinyal bahwa operasi gagal atau input tidak benar. | `ValidationException`, `DatabaseException`, `NotFoundException` |
| Prepared statement | Memisahkan SQL dan input pengguna. | Kelas koneksi dan `QueryBuilder` |
| Method chaining | Memanggil beberapa metode secara berurutan. | `where()->orderBy()->get()` |
| Transaction | Menggabungkan operasi agar berhasil atau batal bersama. | `Model::transaksi()` |

Urutan membaca yang disarankan: `Pelanggan.php` → `PelangganController.php` → `app/Views/pelanggan/form.php` → `Model.php` → `QueryBuilder.php` → `DatabaseInterface.php` → implementasi koneksi → `OrderCucian.php` → kelas laporan. Coba jelaskan kembali bagaimana input lokasi bergerak dari form ke database dan kembali tampil di halaman detail.

## 11. Routing

Route adalah aturan yang memetakan URL ke fungsi controller. `GET` dipakai untuk melihat data; `POST` untuk tindakan yang mengubah data. `{id}` adalah ID sebenarnya, misalnya `/pelanggan/show/1`.

| Metode | URL | Fungsi |
| --- | --- | --- |
| GET | `/`, `/login`, `/dashboard` | Landing page, form login, dashboard |
| GET | `/jemput`, `/jemput/terkirim` | Form pengajuan antar jemput dan halaman konfirmasi (tanpa login) |
| POST | `/jemput` | Kirim permintaan jemput (tanpa login) |
| GET, POST | `/akun/password` | Ganti password sendiri |
| GET | `/pengguna`, `/pengguna/create`, `/pengguna/edit/{id}` | Daftar dan form akun (pemilik) |
| POST | `/pengguna/store`, `/pengguna/update/{id}`, `/pengguna/status/{id}` | Simpan, ubah, aktif/nonaktifkan akun (pemilik) |
| POST | `/login`, `/logout` | Masuk, keluar |
| GET | `/pelanggan`, `/pelanggan/create` | Daftar dan form tambah |
| GET | `/pelanggan/show/{id}`, `/pelanggan/edit/{id}` | Detail dan form edit |
| POST | `/pelanggan/store`, `/pelanggan/update/{id}`, `/pelanggan/delete/{id}` | Simpan, ubah, hapus |
| GET | `/layanan`, `/layanan/create`, `/layanan/edit/{id}` | Daftar dan form layanan |
| POST | `/layanan/store`, `/layanan/update/{id}`, `/layanan/delete/{id}` | Simpan, ubah, hapus layanan |
| GET | `/order`, `/order/create`, `/order/show/{id}`, `/order/nota/{id}` | Daftar, form, detail, nota |
| POST | `/order/store`, `/order/status/{id}` | Buat order, ubah status |
| POST | `/pembayaran/store/{id}` | Tambah pembayaran |
| GET | `/antar-jemput`, `/antar-jemput/create`, `/antar-jemput/show/{id}` | Daftar, form, detail antar jemput |
| POST | `/antar-jemput/store` | Simpan jadwal baru |
| POST | `/antar-jemput/jadwal/{id}`, `/antar-jemput/berangkat/{id}`, `/antar-jemput/selesai/{id}`, `/antar-jemput/batal/{id}` | Konfirmasi atau jadwal ulang, berangkat, selesai antar, batal |
| GET | `/laporan`, `/laporan/lihat/{jenis}`, `/laporan/csv/{jenis}` | Laporan dan ekspor |

Jenis laporan yang didukung: `bulanan`, `harian`, `sisa-tagihan`, `rincian`. Daftar route sebenarnya berada di `config/routes.php`.

## 12. Pengujian

Setelah database latihan diisi dan ekstensi PHP aktif, jalankan:

```bash
php tests/run.php
```

| File | Tujuan |
| --- | --- |
| `DomainTest.php` | Aturan domain, validasi lokasi, verifikasi password, total order, status. |
| `QueryBuilderTest.php` | Bentuk SQL, binding, dan validasi identifier/operator. |
| `DriverSwitchTest.php` | CRUD dan pencarian lokasi pelanggan memakai PDO serta MySQLi. |
| `IntegrationTest.php` | Alur controller–validator–model–database, order pelanggan baru beserta lokasi, pembayaran, laporan, render tampilan. |

Output: `.` lulus, `F` gagal, `S` dilewati. Tes database memakai data seed tanggal 16 Oktober 2026, serta transaksi rollback. Jalankan pada database latihan, bukan data operasional; beberapa tes bergantung pada ID dan nilai seed tertentu. Ekstensi yang belum terpasang dapat menyebabkan tes gagal; koneksi MySQL yang tidak tersedia dapat menyebabkan tes dilewati.

Pemeriksaan manual yang disarankan:

1. Login dengan akun demo pada instalasi lokal.
2. Tambahkan pelanggan dengan dan tanpa lokasi, cari lokasinya, lalu ubah atau kosongkan lagi.
3. Buat order untuk pelanggan baru dan isi lokasi di form order. Periksa detail pelanggan.
4. Bayar sebagian dan lunasi order, lalu ubah status dan cetak nota.
5. Periksa dashboard tanggal seed dan ekspor laporan CSV.
6. Ulangi CRUD dengan `DB_DRIVER=mysqli` dan `DB_DRIVER=pdo`.

## 13. Memperbarui database lama

Jika sudah memiliki database dari LaundryApp versi sebelumnya, jangan jalankan `schema.sql` lagi karena tabel dan data lama akan dihapus.

1. Buat cadangan database melalui fitur Export phpMyAdmin atau `mysqldump`.
2. Pastikan `.env` menunjuk ke database yang benar.
3. Jika belum ada kolom `lokasi`, impor file `database/migrations/001_tambah_lokasi_pelanggan.sql` menggunakan phpMyAdmin atau jalankan:

```bash
mysql -u root -p < database/migrations/001_tambah_lokasi_pelanggan.sql
```

Isi perubahan skema:

```sql
ALTER TABLE pelanggan ADD COLUMN lokasi VARCHAR(255) NULL AFTER no_hp;
```

4. Untuk fitur antar jemput, impor `database/migrations/002_tambah_antar_jemput.sql` dengan cara yang sama:

```bash
mysql -u root -p < database/migrations/002_tambah_antar_jemput.sql
```

Migration ini hanya menambah tabel `antar_jemput`; tidak ada data lama yang diubah.

5. Lanjutkan dengan `003_perbarui_alur_antar_jemput.sql` (status Dijadwalkan, kurir, sumber, alasan batal, waktu selesai) dan `004_status_aktif_pengguna.sql` (kolom `aktif` untuk menonaktifkan akun):

```bash
mysql -u root -p < database/migrations/003_perbarui_alur_antar_jemput.sql
mysql -u root -p < database/migrations/004_status_aktif_pengguna.sql
```

Jadwal antar jemput lama tetap ada dan dianggap dibuat petugas. Semua akun lama otomatis aktif.

Migration hanya dijalankan sekali pada database lama. Instalasi baru sudah memiliki kolom tersebut di `schema.sql`. Jika menggunakan nama database selain `db_laundry`, sesuaikan pernyataan `USE` pada skrip atau jalankan ALTER TABLE di database yang tepat.

Pelanggan lama otomatis memiliki lokasi `NULL`. Akun login lama tetap dapat digunakan karena kolom `password_hash` tetap sama dan hash lama masih didukung. Tidak perlu mengulang seed transaksi atau seed akun pada database lama.

## 14. Keamanan dan penggunaan Git

- Akun baru dan akun yang sudah di-hash menggunakan `password_hash()` dan `password_verify()`. Hanya akun seed yang sementara menyimpan password polos sampai login pertama berhasil atau password diganti.
- Seed demo hanya untuk latihan. Jangan menyimpan password sungguhan di source code, file SQL, atau `.env.example`.
- Prepared statement membantu mencegah SQL injection. QueryBuilder membatasi identifier SQL.
- Output tampilan memakai fungsi `e()` untuk escaping dan form POST memerlukan token CSRF.
- Session ID diganti setelah login; cookie memakai HttpOnly dan SameSite=Lax. Percobaan login gagal dibatasi per session.
- Log kesalahan ada di `storage/logs/app.log`; gunakan `APP_DEBUG=false` pada penggunaan nyata.
- Akses folder privat harus dibatasi; gunakan document root `public/`, HTTPS, akun database dengan hak minimum, dan backup rutin saat deployment.
- Nama pelanggan pada seed bisnis berasal dari data proyek awal; periksa izin atau anonimisasi data sebelum mengunggah ke repositori publik. Jangan memasukkan alamat/nomor HP asli ke seed publik.

File `.gitignore` mengabaikan `.env` dan file log. Sebelum push, jalankan `git status` dan pastikan tidak ada kredensial atau data pribadi. Contoh jika folder ini belum menjadi repositori Git:

```bash
git init
git add .
git status
git commit -m "Update dokumentasi, seed akun, dan lokasi pelanggan"
```

Jika repositori sudah ada, cukup salin perubahan ke working tree yang benar, periksa diff, commit, dan push ke remote yang Anda miliki. Git push tidak mengubah password secara otomatis. Seed SQL hanya berisi password demo yang diketahui umum; jangan memasukkan password asli ke repositori. Sebelum deployment, hapus INSERT akun demo dari salinan seed yang akan digunakan dan buat akun dengan password unik melalui `buat_pengguna.php`. Jika rahasia pernah terlanjur masuk riwayat Git, ganti rahasia tersebut; `.gitignore` saja tidak menghapus riwayat.

## 15. Pemecahan masalah

| Masalah | Solusi |
| --- | --- |
| `php` tidak dikenali | Buka terminal Laragon atau tambahkan folder PHP ke PATH. |
| `mysql` tidak dikenali | Gunakan phpMyAdmin atau tambahkan folder MySQL ke PATH. |
| `could not find driver` | Aktifkan `pdo_mysql` pada `php.ini` yang dipakai. |
| `undefined function mysqli_report()` | Aktifkan ekstensi `mysqli`. |
| `undefined function mb_strlen()` | Aktifkan ekstensi `mbstring`. |
| Access denied MySQL | Cek `DB_USER`, `DB_PASS`, dan hak akses database. |
| Unknown database | Pastikan schema diimpor dan `DB_NAME=db_laundry`. |
| Unknown column `lokasi` | Jalankan migration pada database lama. |
| Duplicate entry saat seed SQL | Seed untuk database baru; jangan jalankan dua kali. |
| Username/password salah | Pastikan `seed.sql` sudah diimpor, gunakan akun demo yang tercantum, atau reset dengan `buat_pengguna.php`. |
| Dashboard kosong | Pilih tanggal 16 Oktober 2026 untuk melihat data seed. |
| Halaman tidak ditemukan (404) | Gunakan server bawaan PHP atau periksa document root dan `mod_rewrite`. |
| Port 8000 dipakai | Jalankan PHP pada port lain, misalnya 8001, dan buka URL yang sesuai. |
| Error 500 | Periksa log `storage/logs/app.log`; pastikan folder dapat ditulis. |

Gunakan `php --ini` untuk melihat file konfigurasi PHP yang aktif di terminal. Setelah mengaktifkan ekstensi, restart Apache atau server PHP dan jalankan `php -m` kembali.

## 16. Rencana pengembangan

Antar jemput sekarang sudah mencakup jadwal, alamat per perjalanan, dan status. Yang belum ada: penugasan kurir, ongkos kirim (belum masuk ke total order), koordinat latitude/longitude, tarif berdasarkan jarak, serta pencatatan petugas pada setiap transaksi. Pertimbangkan privasi, izin akses, dan penghapusan data lokasi sebelum menyimpan informasi yang lebih rinci.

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
| Lokasi pelanggan | Menyimpan alamat, area, atau patokan opsional sebagai persiapan antar jemput. |
| Layanan | Mengelola jenis layanan, varian, satuan, dan tarif. |
| Order | Membuat order untuk pelanggan lama atau baru dengan satu atau lebih layanan. |
| Pembayaran | Mencatat DP atau pelunasan melalui Tunai, Transfer, QRIS, atau E-Wallet. |
| Status cucian | Memantau progres cucian hingga diambil. |
| Nota | Melihat dan mencetak nota order. |
| Laporan | Menampilkan rekap bulanan, harian, sisa tagihan, rincian nota, dan ekspor CSV. |

### Hak akses

| Aktivitas | Pemilik | Kasir |
| --- | --- | --- |
| Dashboard, order, pembayaran, nota, laporan | Ya | Ya |
| Tambah, lihat, cari, ubah pelanggan | Ya | Ya |
| Hapus pelanggan tanpa riwayat order | Ya | Tidak |
| Lihat layanan | Ya | Ya |
| Tambah, ubah, hapus layanan | Ya | Tidak |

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

Buka `http://localhost:8000` di browser. Jangan tutup terminal selama server digunakan. Tekan Ctrl+C untuk menghentikan server. Server bawaan PHP hanya untuk pengembangan lokal.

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

Akun langsung tersedia setelah mengimpor `seed.sql`. Bagian SQL untuk akun latihan adalah:

```sql
INSERT INTO pengguna (username, password_hash, peran) VALUES
  ('samsudin', 'fitrah123', 'pemilik');
```

### Bagaimana password bekerja?

Password demo ditulis sebagai teks biasa pada seed SQL dan untuk sementara disimpan apa adanya di database. Ketika login pertama dengan password yang benar, aplikasi menggantinya dengan hasil `password_hash()`. Login berikutnya memakai `password_verify()` seperti akun lain. Mekanisme transisi ini hanya berlaku pada akun demo `samsudin` dengan peran `pemilik` dan password seed `fitrah123`. Password yang salah tidak mengubah database.

Hash adalah hasil pengolahan satu arah, seperti sidik jari password, bukan enkripsi yang bisa dibalik. Akun baru dan penggantian password melalui `buat_pengguna.php` langsung menggunakan hash.

Seed ini hanya untuk latihan lokal. Sebelum aplikasi digunakan di server publik, jangan impor akun demo; buat akun dengan password unik menggunakan perintah di bawah. Jika akun demo terlanjur diimpor, ganti password sebelum membuka akses aplikasi. Git push tidak otomatis membuat hash atau mengganti password.

### Buat akun kasir atau ganti password

Jalankan dari terminal proyek:

```bash
php database/buat_pengguna.php kasir01 ContohPasswordKasir123 kasir
php database/buat_pengguna.php samsudin ContohPasswordBaru123 pemilik
```

Ganti contoh password dengan password Anda sendiri. Perintah membuat akun jika belum ada, atau memperbarui password dan peran jika username sudah ada. Username harus berisi huruf kecil, angka, titik, atau garis bawah (3–50 karakter). Password minimal 8 karakter. Karena password diberikan sebagai argumen CLI, hindari menyimpannya di riwayat terminal yang dibagikan.

## 5. Cara menggunakan aplikasi

### 5.1 Dashboard

Setelah login, Anda masuk ke dashboard. Data awal mencakup 9 pelanggan, 27 layanan, 9 order pada **16 Oktober 2026**, dengan nilai order Rp282.000 dan satu pembayaran Rp44.000. Pilih tanggal 16 Oktober 2026 untuk melihat data tersebut. Data lokasi dan nomor HP seed tidak diketahui sehingga tidak diisi. Tarif awal perlu diverifikasi kembali dengan pemilik sebelum penggunaan nyata.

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

### 5.6 Cetak nota dan lihat laporan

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
│   │   └── 001_tambah_lokasi_pelanggan.sql
│   ├── schema.sql          Definisi tabel
│   ├── seed.sql            Data awal bisnis dan akun demo
│   └── buat_pengguna.php   Pembuatan/perubahan akun
├── public/
│   ├── assets/
│   │   ├── css/            Gaya tampilan
│   │   ├── js/             Interaksi form order
│   │   └── flowdiagram/    Diagram rancangan awal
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

Diagram rancangan awal tersedia di `public/assets/flowdiagram/`, termasuk ERD, alur login, order, pembayaran, status, dan laporan. Gambar ERD lama merupakan arsip rancangan sebelum penambahan lokasi. Skema SQL dan ERD teks berikut adalah acuan revisi ini.

## 9. Struktur database

Database bernama `db_laundry`. Terdapat enam tabel. Primary key (PK) adalah identitas unik suatu baris; foreign key (FK) adalah penghubung ke tabel lain.

| Tabel | Kolom utama dan kegunaan |
| --- | --- |
| `pelanggan` | `id_pelanggan` (PK), `nama_pelanggan`, `no_hp`, `lokasi` — data pelanggan. |
| `layanan` | `id_layanan` (PK), `nama_layanan`, `varian`, `satuan`, `tarif` — katalog layanan. |
| `order_cucian` | `id_order` (PK), `id_pelanggan` (FK), tanggal masuk, estimasi selesai, waktu ambil, status cucian, status pembayaran, total harga. |
| `detail_order` | `id_order` dan `id_layanan` (PK gabungan sekaligus FK), jumlah, harga satuan, subtotal. |
| `pembayaran` | `id_pembayaran` (PK), `id_order` (FK), metode, jumlah bayar, waktu pembayaran. |
| `pengguna` | `id_pengguna` (PK), `username`, `password_hash`, `peran` — akun aplikasi. |

```mermaid
erDiagram
    PELANGGAN ||--o{ ORDER_CUCIAN : memiliki
    ORDER_CUCIAN ||--o{ DETAIL_ORDER : berisi
    LAYANAN ||--o{ DETAIL_ORDER : digunakan
    ORDER_CUCIAN ||--o{ PEMBAYARAN : dibayar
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
| GET | `/`, `/login` | Dashboard, form login |
| POST | `/login`, `/logout` | Masuk, keluar |
| GET | `/pelanggan`, `/pelanggan/create` | Daftar dan form tambah |
| GET | `/pelanggan/show/{id}`, `/pelanggan/edit/{id}` | Detail dan form edit |
| POST | `/pelanggan/store`, `/pelanggan/update/{id}`, `/pelanggan/delete/{id}` | Simpan, ubah, hapus |
| GET | `/layanan`, `/layanan/create`, `/layanan/edit/{id}` | Daftar dan form layanan |
| POST | `/layanan/store`, `/layanan/update/{id}`, `/layanan/delete/{id}` | Simpan, ubah, hapus layanan |
| GET | `/order`, `/order/create`, `/order/show/{id}`, `/order/nota/{id}` | Daftar, form, detail, nota |
| POST | `/order/store`, `/order/status/{id}` | Buat order, ubah status |
| POST | `/pembayaran/store/{id}` | Tambah pembayaran |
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

Migration hanya dijalankan sekali pada database lama. Instalasi baru sudah memiliki kolom tersebut di `schema.sql`. Jika menggunakan nama database selain `db_laundry`, sesuaikan pernyataan `USE` pada skrip atau jalankan ALTER TABLE di database yang tepat.

Pelanggan lama otomatis memiliki lokasi `NULL`. Akun login lama tetap dapat digunakan karena kolom `password_hash` tetap sama dan hash lama masih didukung. Tidak perlu mengulang seed transaksi atau seed akun pada database lama.

## 14. Keamanan dan penggunaan Git

- Akun baru dan akun yang sudah di-hash menggunakan `password_hash()` dan `password_verify()`. Hanya akun demo pada seed yang sementara menyimpan password polos sampai login pertama berhasil atau password diganti.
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

Penambahan lokasi merupakan fondasi awal, bukan fitur antar jemput yang selesai. Pengembangan berikutnya dapat mencakup alamat alternatif per pelanggan, koordinat latitude/longitude, alamat pengambilan dan pengantaran per order, jadwal dan status pengiriman, penugasan kurir, tarif berdasarkan jarak, serta pencatatan petugas pada setiap transaksi. Pertimbangkan privasi, izin akses, dan penghapusan data lokasi sebelum menyimpan informasi yang lebih rinci.

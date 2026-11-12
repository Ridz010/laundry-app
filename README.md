# Fitrah Laundry Manager

Aplikasi pencatatan untuk **Laundry Fitrah Express** (Kilo 15, Balikpapan): pelanggan, layanan dan tarif, order cucian, pembayaran bertahap, status cucian, dashboard, dan laporan.

Dibangun dengan **PHP 8.1+ native**, tanpa framework dan tanpa Composer. Arsitekturnya **MVC** dan **berorientasi objek**, sebagai studi kasus mata kuliah Pemrograman Lanjut. Skema basis data mengikuti laporan *Analisis, Perancangan, dan Implementasi Basis Data Transaksi Cucian pada Laundry Fitrah Express*.

---

## 1. Instalasi (Laragon)

1. Salin konfigurasi lalu isi password MySQL Anda:
   ```bash
   cp .env.example .env
   ```
   ```ini
   DB_DRIVER=pdo        # atau mysqli
   DB_USER=root
   DB_PASS=isi_password_mysql_anda
   ```
2. Buat database dan isi data awal:
   ```bash
   mysql -u root -p < database/schema.sql
   mysql -u root -p < database/seed.sql
   ```
   > `schema.sql` menghapus (DROP) tabel lama lebih dulu. Jangan jalankan di database yang sudah berisi data asli.
3. Buka aplikasi lewat salah satu cara berikut:
   - Laragon: **Menu → Reload Apache**, lalu buka `http://laundryapp.test` (Laragon otomatis memakai folder `public/`), atau
   - `http://localhost/LaundryApp/` (file `.htaccess` di root meneruskan ke `public/`), atau
   - server bawaan PHP: `php -S localhost:8000 -t public public/index.php`

### Akun awal

| Username   | Password    | Peran   |
|------------|-------------|---------|
| `samsudin` | `fitrah123` | pemilik |

**Ganti password ini segera setelah instalasi:**
```bash
php database/buat_pengguna.php samsudin PasswordBaruYangKuat pemilik
```
Akun untuk istri pemilik (peran kasir, tidak bisa mengubah tarif atau menghapus pelanggan):
```bash
php database/buat_pengguna.php nama_akun PasswordMinimal8 kasir
```

### Data awal (seed)

- 9 pelanggan, 9 order tanggal 16 Oktober 2026 dengan total **Rp282.000**, dan 1 pembayaran Tunai Rp44.000 untuk order 3. Semuanya sama dengan Laporan Bab 4.5 dan 5.2.
- 27 layanan dari papan harga toko (Lampiran C). **Tarif wajib dicek ulang ke Pak Samsudin**, karena sebagian angka dibaca dari foto tulisan tangan. Varian `Reguler` berarti selesai 1 hari dan `Express` berarti selesai 6 jam (sesuai id 1 dan 2 di laporan).
- Dashboard menampilkan data hari ini. Untuk melihat data seed, pilih tanggal **16 Oktober 2026** di dashboard.

---

## 2. Menjalankan tes

```bash
php tests/run.php
```

| File | Isi |
|---|---|
| `tests/DomainTest.php` | Objek domain dan invariant: pembulatan, status, validasi setter, total Rp282.000 |
| `tests/QueryBuilderTest.php` | SQL dan binding hasil QueryBuilder, penolakan identifier/operator berbahaya |
| `tests/DriverSwitchTest.php` | CRUD Pelanggan yang **sama** dijalankan di **MySQLi** dan **PDO** |
| `tests/IntegrationTest.php` | Alur Controller → Validator → Model → QueryBuilder → PDO, termasuk render View |

Tes basis data memakai `.env`, berjalan di dalam transaksi, lalu di-rollback, sehingga data tidak berubah. Bila MySQL tidak bisa diakses, tes tersebut ditandai `S` (dilewati).

---

## 3. Struktur folder

```
public/index.php          Front controller + satu titik penanganan exception
public/assets/            app.css, order-form.js
config/config.php         Membaca .env (tanpa kredensial di kelas)
config/routes.php         Peta URL bersih -> Controller@method
app/Core/                 Autoloader, Router, Request, Controller, Model, View, Session, Csrf, Url, Logger
app/Database/             DatabaseInterface, MysqliConnection, PdoConnection, ConnectionFactory, QueryBuilder
app/Exceptions/           AppException, DatabaseException, ValidationException, NotFoundException
app/Validation/           Validator
app/Models/               Pelanggan, Layanan, OrderCucian, DetailOrder, Pembayaran, Pengguna
app/Laporan/              Laporan (interface), LaporanHarian, LaporanBulanan, LaporanSisaTagihan, LaporanRincianNota
app/Controllers/          Auth, Dashboard, Pelanggan, Layanan, Order, Pembayaran, Laporan
app/Views/                Template HTML (hanya echo yang di-escape)
database/                 schema.sql, seed.sql, buat_pengguna.php
tests/                    Tes CLI tanpa PHPUnit
storage/logs/app.log      Log error teknis (tidak ditampilkan ke pengguna)
```

Alur satu request:

```
Browser → public/index.php → Router → XxxController::aksi()
                                          ├─ Validator (cek input)
                                          ├─ Model (objek domain + aturan) → QueryBuilder → DatabaseInterface → MySQL
                                          └─ View (HTML)
```

---

## 4. Peta materi PBO → kode

| Tahap | Konsep | Lihat di |
|---|---|---|
| A | Class, object, constructor, static member, class constant | `Pelanggan::buat()`, `OrderCucian::STATUS_*`, `OrderCucian::KELIPATAN_PEMBULATAN`, `OrderCucian::bulatkan()` |
| B | Encapsulation (property private, setter tervalidasi) | `Pelanggan::setNama()`, `Layanan::setTarif()`, `DetailOrder::setJumlah()`, `Pembayaran::setJumlahBayar()`, `OrderCucian::setWaktuAmbil()` |
| C | Inheritance dan abstraksi | `abstract Model` (`tableName()`, `rules()`), `abstract Controller` (template method `jalankan()`) |
| C | Interface dan polymorphism | `DatabaseInterface` ← `MysqliConnection` / `PdoConnection`; `Laporan` ← `LaporanHarian` / `LaporanBulanan` / … dipakai `LaporanController::lihat()` dan `csv()` |
| D | Exception handling | Hierarki di `app/Exceptions`, ditangkap di `public/index.php`, dicatat lewat `Logger` |
| E | MySQLi OOP | `MysqliConnection`: `mysqli_report`, `prepare` + `bind_param`, `get_result` + `fetch_assoc`, transaksi |
| F | PDO | `PdoConnection`: DSN utf8mb4, `ERRMODE_EXCEPTION`, `EMULATE_PREPARES=false`, `exec()`/`query()`, named binding; `ConnectionFactory` memilih driver |
| G | Query builder | `QueryBuilder` (method chaining, binding, whitelist identifier) + `tests/QueryBuilderTest.php` |
| H | Validasi dan integrasi | `Validator` di Controller, invariant di constructor/setter, `Model::transaksi()`, `tests/IntegrationTest.php` |

---

## 5. Aturan bisnis penting

- **Pembulatan:** subtotal = jumlah × harga_satuan, **dibulatkan ke bawah ke kelipatan Rp1.000**. Aturan ini hanya ada di `OrderCucian::bulatkan()`. Untuk mengubahnya, cukup ganti konstanta `KELIPATAN_PEMBULATAN`. Subtotal order lama tetap seperti yang tersimpan.
- **Harga terkunci:** tarif disalin ke `detail_order.harga_satuan` saat order dibuat, jadi mengubah tarif tidak memengaruhi order lama.
- **Satu transaksi:** order + detail + total disimpan bersama, dan pembayaran + status pembayaran juga disimpan bersama. Bila salah satu gagal, semuanya dibatalkan (rollback).
- **Pembayaran:** nominal yang melebihi sisa tagihan ditolak. Status pembayaran dihitung otomatis: 0 = Belum Bayar, kurang dari total = DP, lunas = Lunas.
- **Status cucian** hanya bisa maju: Diterima → Diproses → Selesai → Diambil. Saat status menjadi Diambil, `waktu_ambil` terisi otomatis.
- **Hapus pelanggan** yang sudah punya order ditolak oleh MySQL (FK RESTRICT). Aplikasi menampilkan pesan yang mudah dipahami.
- **Transaksi bernilai besar** di dashboard: total di atas `AMBANG_TRANSAKSI_BESAR` (bawaan Rp30.000, sesuai Query 1 di laporan).

## 6. Keamanan

- Semua query memakai prepared statement. Nama kolom dan tabel dicek dengan whitelist regex.
- Semua output di-escape lewat `e()`, dan setiap form POST wajib membawa token CSRF.
- Password disimpan dengan `password_hash`. Setelah login, session ID diganti. Cookie session memakai `HttpOnly` + `SameSite=Lax`. Login dibatasi 5 kali gagal per 60 detik.
- Error teknis hanya ditulis ke `storage/logs/app.log`. File `.env` tidak masuk repositori.

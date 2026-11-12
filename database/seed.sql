-- =====================================================================
-- Fitrah Laundry Manager - Data awal
-- Jalankan SETELAH schema.sql: mysql -u root -p laundry_fitrah < database/seed.sql
-- =====================================================================

USE db_laundry;

-- Pelanggan dari catatan buku 16 Oktober 2026 (Laporan 4.5). no_hp kosong.
INSERT INTO pelanggan (id_pelanggan, nama_pelanggan) VALUES
  (1, 'Alif'), (2, 'Nabila'), (3, 'Putri'), (4, 'Depi'), (5, 'Nanda'),
  (6, 'Cinta'), (7, 'Wildan'), (8, 'Gilang'), (9, 'Fikri');

-- ---------------------------------------------------------------------
-- Layanan dan tarif dari papan harga toko (Laporan Lampiran C).
-- TARIF HARUS DIVERIFIKASI KE PEMILIK (Pak Samsudin) sebelum dipakai:
-- sebagian angka dibaca dari foto papan yang ditulis tangan.
--
-- id 1 dan 2 sama persis dengan seed laporan, karena detail_order merujuknya:
--   'Reguler' = selesai 1 hari, 'Express' = selesai 6 jam.
-- ---------------------------------------------------------------------
INSERT INTO layanan (id_layanan, nama_layanan, varian, satuan, tarif) VALUES
  (1,  'Cuci Lipat',   'Reguler',         'kg',  8000),
  (2,  'Cuci Lipat',   'Express',         'kg',  12000),
  (3,  'Cuci Lipat',   'Reguler 2 Hari',  'kg',  7000),
  (4,  'Cuci Lipat',   'Reguler 3 Hari',  'kg',  6000),
  (5,  'Cuci Lipat',   'Express 4 Jam',   'kg',  14000),
  (6,  'Cuci Setrika', 'Reguler',         'kg',  9000),
  (7,  'Cuci Setrika', 'Reguler 2 Hari',  'kg',  8000),
  (8,  'Cuci Setrika', 'Express',         'kg',  14000),
  (9,  'Cuci Setrika', 'Express 4 Jam',   'kg',  15000),
  (10, 'Setrika',      'Reguler',         'kg',  6000),
  (11, 'Setrika',      'Reguler 2 Hari',  'kg',  5000),
  (12, 'Setrika',      'Express',         'kg',  10000),
  (13, 'Setrika',      'Express 4 Jam',   'kg',  12000),
  (14, 'Selimut',      'Kecil',           'pcs', 12000),
  (15, 'Selimut',      'Sedang',          'pcs', 17000),
  (16, 'Selimut',      'Besar',           'pcs', 22000),
  (17, 'Tas',          'Kecil',           'pcs', 10000),
  (18, 'Tas',          'Sedang',          'pcs', 15000),
  (19, 'Tas',          'Besar',           'pcs', 20000),
  (20, 'Boneka',       'Kecil',           'pcs', 10000),
  (21, 'Boneka',       'Sedang',          'pcs', 15000),
  (22, 'Boneka',       'Besar',           'pcs', 20000),
  (23, 'Sprei',        'Kecil',           'pcs', 10000),
  (24, 'Sprei',        'Sedang',          'pcs', 13000),
  (25, 'Sprei',        'Besar',           'pcs', 17000),
  (26, 'Jas',          NULL,              'pcs', 7000),
  (27, 'Bed Cover',    NULL,              'pcs', 25000);

-- Sembilan order 16 Oktober 2026 (Laporan 4.5). Total seluruhnya Rp282.000.
INSERT INTO order_cucian (id_order, id_pelanggan, tanggal_masuk, estimasi_selesai, total_harga) VALUES
  (1, 1, '2026-10-16', '2026-10-17 09:00:00', 20000),
  (2, 2, '2026-10-16', '2026-10-17 09:00:00', 48000),
  (3, 3, '2026-10-16', '2026-10-16 15:00:00', 44000),
  (4, 4, '2026-10-16', '2026-10-17 09:00:00', 36000),
  (5, 5, '2026-10-16', '2026-10-17 09:00:00', 22000),
  (6, 6, '2026-10-16', '2026-10-17 09:00:00', 12000),
  (7, 7, '2026-10-16', '2026-10-17 09:00:00', 40000),
  (8, 8, '2026-10-16', '2026-10-17 09:00:00', 32000),
  (9, 9, '2026-10-16', '2026-10-17 09:00:00', 28000);

-- subtotal = jumlah x harga_satuan, dibulatkan ke bawah ke kelipatan Rp1.000
-- (contoh: 3,7 kg x 12.000 = 44.400 -> 44.000).
INSERT INTO detail_order (id_order, id_layanan, jumlah, harga_satuan, subtotal) VALUES
  (1, 1, 2.5, 8000,  20000),
  (2, 1, 6,   8000,  48000),
  (3, 2, 3.7, 12000, 44000),
  (4, 1, 4.6, 8000,  36000),
  (5, 1, 2.8, 8000,  22000),
  (6, 1, 1.6, 8000,  12000),
  (7, 1, 5,   8000,  40000),
  (8, 1, 4,   8000,  32000),
  (9, 1, 3.5, 8000,  28000);

-- Skenario pembayaran laporan 5.2: Putri melunasi order 3 secara tunai dan mengambil cucian.
INSERT INTO pembayaran (id_pembayaran, id_order, metode_pembayaran, jumlah_bayar, waktu_pembayaran) VALUES
  (1, 3, 'Tunai', 44000, '2026-10-16 15:30:00');

UPDATE order_cucian
   SET status_cucian = 'Diambil', status_pembayaran = 'Lunas',
       waktu_ambil = '2026-10-16 15:30:00'
 WHERE id_order = 3;

-- Akun pemilik. Password awal: fitrah123  (WAJIB diganti setelah login pertama,
-- lihat README). Hash dibuat dengan password_hash('fitrah123', PASSWORD_DEFAULT).
INSERT INTO pengguna (username, password_hash, peran) VALUES
  ('samsudin', '$2y$10$e9cYMDVZj4BWsvQgETsJAesip3Zoa8xrsNvxamMvwaPOsttnsapRO', 'pemilik');

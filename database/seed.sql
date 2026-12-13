USE db_laundry;

INSERT INTO pengguna (username, password_hash, peran) VALUES
  ('samsudin', 'fitrah123', 'pemilik'),
  ('kasir01', 'kasir123', 'kasir');

INSERT INTO pelanggan (id_pelanggan, nama_pelanggan, no_hp, lokasi) VALUES
  (1, 'Alif',   '081100000001', 'Jl. Soekarno Hatta Km 15 RT 21, Karang Joang, depan masjid'),
  (2, 'Nabila', '081100000002', 'Perumahan Griya Km 14 Blok B3 No. 8'),
  (3, 'Putri',  '081100000003', 'Gg. Kenanga No. 12, Km 15, Karang Joang'),
  (4, 'Depi',   '081100000004', 'Jl. Poros Km 16 RT 05, dekat SD'),
  (5, 'Nanda',  '081100000005', 'Asrama Putri Km 15, kamar 204'),
  (6, 'Cinta',  '081100000006', 'Perum Bukit Damai Blok D No. 2, Km 13'),
  (7, 'Wildan', '081100000007', 'Jl. Soekarno Hatta Km 15 RT 18, ruko cat biru'),
  (8, 'Gilang', '081100000008', 'Kos Pak Darto, Gg. Mawar No. 4, Km 15'),
  (9, 'Fikri',  '081100000009', 'Perum Graha Km 17 Blok A No. 11');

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

INSERT INTO pembayaran (id_pembayaran, id_order, metode_pembayaran, jumlah_bayar, waktu_pembayaran) VALUES
  (1, 3, 'Tunai', 44000, '2026-10-16 15:30:00');

UPDATE order_cucian
   SET status_cucian = 'Diambil', status_pembayaran = 'Lunas',
       waktu_ambil = '2026-10-16 15:30:00'
 WHERE id_order = 3;

INSERT INTO antar_jemput
  (id_antar_jemput, id_pelanggan, id_order, jenis, sumber, alamat, jadwal, status, kurir, catatan, alasan_batal, dibuat_pada, waktu_selesai) VALUES
  (1, 2, 2,    'Jemput', 'Petugas',   'Perumahan Griya Km 14 Blok B3 No. 8',
      '2026-10-16 08:00:00', 'Selesai',     'Andi', NULL, NULL, '2026-10-15 19:00:00', '2026-10-16 08:40:00'),
  (2, 7, 7,    'Jemput', 'Pelanggan', 'Jl. Soekarno Hatta Km 15 RT 18, ruko cat biru',
      '2026-10-16 09:00:00', 'Selesai',     'Andi', 'Telepon dulu sebelum sampai', NULL, '2026-10-15 20:15:00', '2026-10-16 09:30:00'),
  (3, 2, 2,    'Antar',  'Petugas',   'Perumahan Griya Km 14 Blok B3 No. 8',
      '2026-10-17 10:00:00', 'Dijadwalkan', 'Andi', NULL, NULL, '2026-10-16 08:45:00', NULL),
  (4, 5, NULL, 'Jemput', 'Pelanggan', 'Asrama Putri Km 15, kamar 204',
      '2026-10-17 16:00:00', 'Menunggu',    NULL,   '2 bed cover', NULL, '2026-10-16 18:20:00', NULL),
  (5, 9, NULL, 'Jemput', 'Petugas',   'Perum Graha Km 17 Blok A No. 11',
      '2026-10-16 13:00:00', 'Batal',       'Andi', NULL, 'Pelanggan tidak di rumah, minta dijadwalkan ulang lewat WhatsApp',
      '2026-10-16 10:00:00', NULL);

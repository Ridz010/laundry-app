USE db_laundry;

ALTER TABLE antar_jemput
  ADD COLUMN sumber ENUM('Pelanggan','Petugas') NOT NULL DEFAULT 'Petugas' AFTER jenis,
  MODIFY COLUMN status ENUM('Menunggu','Dijadwalkan','Dalam Perjalanan','Selesai','Batal')
                NOT NULL DEFAULT 'Menunggu',
  ADD COLUMN kurir VARCHAR(100) NULL AFTER status,
  ADD COLUMN alasan_batal VARCHAR(255) NULL AFTER catatan,
  ADD COLUMN waktu_selesai DATETIME NULL AFTER dibuat_pada;

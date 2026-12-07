USE db_laundry;

ALTER TABLE pelanggan
  ADD COLUMN lokasi VARCHAR(255) NULL AFTER no_hp;

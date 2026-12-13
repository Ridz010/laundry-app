USE db_laundry;

ALTER TABLE pengguna
  ADD COLUMN aktif TINYINT(1) NOT NULL DEFAULT 1 AFTER peran;

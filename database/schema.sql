CREATE DATABASE IF NOT EXISTS db_laundry
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE db_laundry;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS antar_jemput;
DROP TABLE IF EXISTS pembayaran;
DROP TABLE IF EXISTS detail_order;
DROP TABLE IF EXISTS order_cucian;
DROP TABLE IF EXISTS layanan;
DROP TABLE IF EXISTS pelanggan;
DROP TABLE IF EXISTS pengguna;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE pelanggan (
  id_pelanggan   INT          NOT NULL AUTO_INCREMENT,
  nama_pelanggan VARCHAR(100) NOT NULL,
  no_hp          VARCHAR(20)  NULL,
  lokasi         VARCHAR(255) NULL,
  PRIMARY KEY (id_pelanggan),
  CONSTRAINT uq_pelanggan_no_hp UNIQUE (no_hp)
) ENGINE = InnoDB;

CREATE TABLE layanan (
  id_layanan   INT           NOT NULL AUTO_INCREMENT,
  nama_layanan VARCHAR(100)  NOT NULL,
  varian       VARCHAR(50)   NULL,
  satuan       VARCHAR(20)   NOT NULL,
  tarif        DECIMAL(12,2) NOT NULL,
  PRIMARY KEY (id_layanan),
  CONSTRAINT uq_layanan_nama_varian UNIQUE (nama_layanan, varian),
  CONSTRAINT chk_layanan_tarif CHECK (tarif >= 0)
) ENGINE = InnoDB;

CREATE TABLE order_cucian (
  id_order          INT           NOT NULL AUTO_INCREMENT,
  id_pelanggan      INT           NOT NULL,
  tanggal_masuk     DATE          NOT NULL DEFAULT (CURRENT_DATE),
  estimasi_selesai  DATETIME      NULL,
  waktu_ambil       DATETIME      NULL,
  status_cucian     ENUM('Diterima','Diproses','Selesai','Diambil')
                    NOT NULL DEFAULT 'Diterima',
  status_pembayaran ENUM('Belum Bayar','DP','Lunas')
                    NOT NULL DEFAULT 'Belum Bayar',
  total_harga       DECIMAL(12,2) NOT NULL DEFAULT 0,
  PRIMARY KEY (id_order),
  CONSTRAINT fk_order_pelanggan
    FOREIGN KEY (id_pelanggan) REFERENCES pelanggan (id_pelanggan)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT chk_order_total CHECK (total_harga >= 0)
) ENGINE = InnoDB;

CREATE TABLE detail_order (
  id_order     INT           NOT NULL,
  id_layanan   INT           NOT NULL,
  jumlah       DECIMAL(10,2) NOT NULL,
  harga_satuan DECIMAL(12,2) NOT NULL,
  subtotal     DECIMAL(14,2) NOT NULL,
  PRIMARY KEY (id_order, id_layanan),
  CONSTRAINT fk_detail_order
    FOREIGN KEY (id_order) REFERENCES order_cucian (id_order)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_detail_layanan
    FOREIGN KEY (id_layanan) REFERENCES layanan (id_layanan)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT chk_detail_jumlah   CHECK (jumlah > 0),
  CONSTRAINT chk_detail_harga    CHECK (harga_satuan >= 0),
  CONSTRAINT chk_detail_subtotal CHECK (subtotal >= 0)
) ENGINE = InnoDB;

CREATE TABLE pembayaran (
  id_pembayaran     INT           NOT NULL AUTO_INCREMENT,
  id_order          INT           NOT NULL,
  metode_pembayaran ENUM('Tunai','Transfer','QRIS','E-Wallet') NOT NULL,
  jumlah_bayar      DECIMAL(12,2) NOT NULL,
  waktu_pembayaran  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_pembayaran),
  CONSTRAINT fk_pembayaran_order
    FOREIGN KEY (id_order) REFERENCES order_cucian (id_order)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT chk_pembayaran_jumlah CHECK (jumlah_bayar > 0)
) ENGINE = InnoDB;

CREATE TABLE antar_jemput (
  id_antar_jemput INT          NOT NULL AUTO_INCREMENT,
  id_pelanggan    INT          NOT NULL,
  id_order        INT          NULL,
  jenis           ENUM('Jemput','Antar') NOT NULL,
  sumber          ENUM('Pelanggan','Petugas') NOT NULL DEFAULT 'Petugas',
  alamat          VARCHAR(255) NOT NULL,
  jadwal          DATETIME     NOT NULL,
  status          ENUM('Menunggu','Dijadwalkan','Dalam Perjalanan','Selesai','Batal')
                  NOT NULL DEFAULT 'Menunggu',
  kurir           VARCHAR(100) NULL,
  catatan         VARCHAR(255) NULL,
  alasan_batal    VARCHAR(255) NULL,
  dibuat_pada     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  waktu_selesai   DATETIME     NULL,
  PRIMARY KEY (id_antar_jemput),
  INDEX idx_antar_jemput_status_jadwal (status, jadwal),
  CONSTRAINT fk_antar_jemput_pelanggan
    FOREIGN KEY (id_pelanggan) REFERENCES pelanggan (id_pelanggan)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_antar_jemput_order
    FOREIGN KEY (id_order) REFERENCES order_cucian (id_order)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE = InnoDB;

ALTER TABLE order_cucian
  ADD CONSTRAINT chk_order_waktu_ambil
  CHECK (waktu_ambil IS NULL OR waktu_ambil >= tanggal_masuk);

CREATE TABLE pengguna (
  id_pengguna   INT          NOT NULL AUTO_INCREMENT,
  username      VARCHAR(50)  NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  peran         ENUM('pemilik','kasir') NOT NULL DEFAULT 'kasir',
  aktif         TINYINT(1)   NOT NULL DEFAULT 1,
  PRIMARY KEY (id_pengguna),
  CONSTRAINT uq_pengguna_username UNIQUE (username)
) ENGINE = InnoDB;

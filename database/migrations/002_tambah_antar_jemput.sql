USE db_laundry;

CREATE TABLE IF NOT EXISTS antar_jemput (
  id_antar_jemput INT          NOT NULL AUTO_INCREMENT,
  id_pelanggan    INT          NOT NULL,
  id_order        INT          NULL,
  jenis           ENUM('Jemput','Antar') NOT NULL,
  alamat          VARCHAR(255) NOT NULL,
  jadwal          DATETIME     NOT NULL,
  status          ENUM('Menunggu','Dalam Perjalanan','Selesai','Batal')
                  NOT NULL DEFAULT 'Menunggu',
  catatan         VARCHAR(255) NULL,
  dibuat_pada     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_antar_jemput),
  INDEX idx_antar_jemput_status_jadwal (status, jadwal),
  CONSTRAINT fk_antar_jemput_pelanggan
    FOREIGN KEY (id_pelanggan) REFERENCES pelanggan (id_pelanggan)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_antar_jemput_order
    FOREIGN KEY (id_order) REFERENCES order_cucian (id_order)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE = InnoDB;

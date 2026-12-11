CREATE DATABASE IF NOT EXISTS db_jasa_sewa CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_jasa_sewa;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  nama VARCHAR(100) NOT NULL,
  password VARCHAR(255) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE pelanggan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  telepon VARCHAR(20) NOT NULL,
  alamat TEXT NULL,
  no_identitas VARCHAR(30) NULL
) ENGINE=InnoDB;

CREATE TABLE barang_sewa (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kode VARCHAR(20) NOT NULL UNIQUE,
  nama VARCHAR(120) NOT NULL,
  kategori VARCHAR(50) NULL,
  harga_per_hari DECIMAL(12,0) NOT NULL DEFAULT 0,
  stok INT NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE sewa (
  id INT AUTO_INCREMENT PRIMARY KEY,
  no_trx VARCHAR(30) NOT NULL UNIQUE,
  tgl_sewa DATE NOT NULL,
  tgl_kembali_rencana DATE NOT NULL,
  tgl_kembali_aktual DATE NULL,
  pelanggan_id INT NOT NULL,
  total_sewa DECIMAL(14,0) NOT NULL,
  dp DECIMAL(14,0) NOT NULL DEFAULT 0,
  denda DECIMAL(14,0) NOT NULL DEFAULT 0,
  bayar_pelunasan DECIMAL(14,0) NOT NULL DEFAULT 0,
  status ENUM('berjalan','selesai') NOT NULL DEFAULT 'berjalan',
  catatan VARCHAR(255) NULL,
  user_id INT NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (pelanggan_id) REFERENCES pelanggan(id)
) ENGINE=InnoDB;

CREATE TABLE sewa_item (
  id INT AUTO_INCREMENT PRIMARY KEY,
  sewa_id INT NOT NULL,
  barang_id INT NOT NULL,
  nama VARCHAR(120) NOT NULL,
  harga DECIMAL(12,0) NOT NULL,
  qty INT NOT NULL,
  hari INT NOT NULL,
  subtotal DECIMAL(14,0) NOT NULL,
  FOREIGN KEY (sewa_id) REFERENCES sewa(id) ON DELETE CASCADE,
  FOREIGN KEY (barang_id) REFERENCES barang_sewa(id)
) ENGINE=InnoDB;

INSERT INTO users (username, nama, password) VALUES ('admin', 'Administrator', '$2y$12$K3fseJRORIbCmvkGsPugkeajWo2z97LnDRSee6jMM6/g7TYmyspba');
INSERT INTO barang_sewa (kode, nama, kategori, harga_per_hari, stok) VALUES
('TND-001', 'Tenda Sarnafil 3x3 m', 'Tenda', 250000, 20),
('TND-002', 'Tenda Sarnafil 5x5 m', 'Tenda', 500000, 10),
('KRS-001', 'Kursi Futura', 'Kursi', 3000, 500),
('MJA-001', 'Meja Panjang', 'Meja', 15000, 80),
('SND-001', 'Sound System Set', 'Sound', 750000, 4);
INSERT INTO pelanggan (nama, telepon, alamat, no_identitas) VALUES
('Bapak Hendra', '081300000001', 'Mustika Jaya, Bekasi', '3275010101900001'),
('Ibu Maya', '081300000002', 'Bekasi Timur', '3275010202920002');

-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 11, 2026 at 11:06 PM
-- Server version: 8.0.30
-- PHP Version: 8.1.10

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_jasa_sewa`
--

-- --------------------------------------------------------

--
-- Table structure for table `barang_sewa`
--

CREATE TABLE `barang_sewa` (
  `id` int NOT NULL,
  `kode` varchar(20) NOT NULL,
  `nama` varchar(120) NOT NULL,
  `kategori` varchar(50) DEFAULT NULL,
  `harga_per_hari` decimal(12,0) NOT NULL DEFAULT '0',
  `stok` int NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `barang_sewa`
--

INSERT INTO `barang_sewa` (`id`, `kode`, `nama`, `kategori`, `harga_per_hari`, `stok`) VALUES
(1, 'TND-001', 'Tenda Sarnafil 3x3 m', 'Tenda', 250000, 20),
(2, 'TND-002', 'Tenda Sarnafil 5x5 m', 'Tenda', 500000, 10),
(3, 'KRS-001', 'Kursi Futura', 'Kursi', 3000, 500),
(4, 'MJA-001', 'Meja Panjang', 'Meja', 15000, 80),
(5, 'SND-001', 'Sound System Set', 'Sound', 750000, 4);

-- --------------------------------------------------------

--
-- Table structure for table `pelanggan`
--

CREATE TABLE `pelanggan` (
  `id` int NOT NULL,
  `nama` varchar(100) NOT NULL,
  `telepon` varchar(20) NOT NULL,
  `alamat` text,
  `no_identitas` varchar(30) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `pelanggan`
--

INSERT INTO `pelanggan` (`id`, `nama`, `telepon`, `alamat`, `no_identitas`) VALUES
(1, 'Bapak Hendra', '081300000001', 'Mustika Jaya, Bekasi', '3275010101900001'),
(2, 'Ibu Maya', '081300000002', 'Bekasi Timur', '3275010202920002');

-- --------------------------------------------------------

--
-- Table structure for table `sewa`
--

CREATE TABLE `sewa` (
  `id` int NOT NULL,
  `no_trx` varchar(30) NOT NULL,
  `tgl_sewa` date NOT NULL,
  `tgl_kembali_rencana` date NOT NULL,
  `tgl_kembali_aktual` date DEFAULT NULL,
  `pelanggan_id` int NOT NULL,
  `total_sewa` decimal(14,0) NOT NULL,
  `dp` decimal(14,0) NOT NULL DEFAULT '0',
  `denda` decimal(14,0) NOT NULL DEFAULT '0',
  `bayar_pelunasan` decimal(14,0) NOT NULL DEFAULT '0',
  `status` enum('berjalan','selesai') NOT NULL DEFAULT 'berjalan',
  `catatan` varchar(255) DEFAULT NULL,
  `user_id` int NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `sewa_item`
--

CREATE TABLE `sewa_item` (
  `id` int NOT NULL,
  `sewa_id` int NOT NULL,
  `barang_id` int NOT NULL,
  `nama` varchar(120) NOT NULL,
  `harga` decimal(12,0) NOT NULL,
  `qty` int NOT NULL,
  `hari` int NOT NULL,
  `subtotal` decimal(14,0) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int NOT NULL,
  `username` varchar(50) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `nama`, `password`) VALUES
(1, 'admin', 'Administrator', '$2y$12$K3fseJRORIbCmvkGsPugkeajWo2z97LnDRSee6jMM6/g7TYmyspba');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `barang_sewa`
--
ALTER TABLE `barang_sewa`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kode` (`kode`);

--
-- Indexes for table `pelanggan`
--
ALTER TABLE `pelanggan`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `sewa`
--
ALTER TABLE `sewa`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `no_trx` (`no_trx`),
  ADD KEY `pelanggan_id` (`pelanggan_id`);

--
-- Indexes for table `sewa_item`
--
ALTER TABLE `sewa_item`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sewa_id` (`sewa_id`),
  ADD KEY `barang_id` (`barang_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `barang_sewa`
--
ALTER TABLE `barang_sewa`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `pelanggan`
--
ALTER TABLE `pelanggan`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `sewa`
--
ALTER TABLE `sewa`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `sewa_item`
--
ALTER TABLE `sewa_item`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `sewa`
--
ALTER TABLE `sewa`
  ADD CONSTRAINT `sewa_ibfk_1` FOREIGN KEY (`pelanggan_id`) REFERENCES `pelanggan` (`id`);

--
-- Constraints for table `sewa_item`
--
ALTER TABLE `sewa_item`
  ADD CONSTRAINT `sewa_item_ibfk_1` FOREIGN KEY (`sewa_id`) REFERENCES `sewa` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `sewa_item_ibfk_2` FOREIGN KEY (`barang_id`) REFERENCES `barang_sewa` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

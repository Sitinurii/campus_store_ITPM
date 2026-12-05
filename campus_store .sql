-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: localhost:8889
-- Generation Time: Dec 05, 2026 at 07:54 AM
-- Server version: 8.0.40
-- PHP Version: 8.3.14

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `campus_store`
--

-- --------------------------------------------------------

--
-- Table structure for table `detail_pesanan`
--

CREATE TABLE `detail_pesanan` (
  `id_detail` int NOT NULL,
  `id_pesanan` int NOT NULL,
  `id_produk` int NOT NULL,
  `jumlah` int NOT NULL,
  `harga` decimal(12,2) NOT NULL,
  `subtotal` decimal(12,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `detail_pesanan`
--

INSERT INTO `detail_pesanan` (`id_detail`, `id_pesanan`, `id_produk`, `jumlah`, `harga`, `subtotal`) VALUES
(1, 1, 7, 3, 19000.00, 57000.00),
(2, 2, 2, 1, 85000.00, 85000.00),
(3, 3, 6, 1, 30000.00, 30000.00),
(4, 4, 6, 4, 30000.00, 120000.00),
(5, 5, 1, 1, 150000.00, 150000.00),
(6, 6, 1, 1, 150000.00, 150000.00),
(7, 7, 1, 1, 150000.00, 150000.00),
(8, 8, 7, 3, 19000.00, 57000.00),
(9, 9, 6, 1, 30000.00, 30000.00),
(10, 10, 6, 1, 30000.00, 30000.00);

-- --------------------------------------------------------

--
-- Table structure for table `kategori`
--

CREATE TABLE `kategori` (
  `id_kategori` int NOT NULL,
  `nama_kategori` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `kategori`
--

INSERT INTO `kategori` (`id_kategori`, `nama_kategori`) VALUES
(1, 'Pakaian'),
(2, 'Aksesoris'),
(3, 'Perlengkapan'),
(4, 'Merchandise');

-- --------------------------------------------------------

--
-- Table structure for table `keranjang`
--

CREATE TABLE `keranjang` (
  `id_keranjang` int NOT NULL,
  `id_user` int NOT NULL,
  `id_produk` int NOT NULL,
  `jumlah` int DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `keranjang`
--

INSERT INTO `keranjang` (`id_keranjang`, `id_user`, `id_produk`, `jumlah`) VALUES
(5, 6, 6, 1);

-- --------------------------------------------------------

--
-- Table structure for table `pesanan`
--

CREATE TABLE `pesanan` (
  `id_pesanan` int NOT NULL,
  `id_user` int NOT NULL,
  `nama_penerima` varchar(100) NOT NULL,
  `no_hp` varchar(20) NOT NULL,
  `alamat` text NOT NULL,
  `subtotal` decimal(12,2) NOT NULL,
  `ongkir` decimal(12,2) DEFAULT '20000.00',
  `total_harga` decimal(12,2) NOT NULL,
  `metode_pembayaran` varchar(30) DEFAULT NULL,
  `detail_pembayaran` varchar(50) DEFAULT NULL,
  `status_pembayaran` enum('belum_dibayar','menunggu_verifikasi','dibayar','ditolak') NOT NULL DEFAULT 'belum_dibayar',
  `bukti_pembayaran` varchar(255) DEFAULT NULL,
  `tanggal_pembayaran` datetime DEFAULT NULL,
  `tanggal_pesanan` datetime DEFAULT CURRENT_TIMESTAMP,
  `status` enum('menunggu','diproses','dikirim','selesai','dibatalkan') DEFAULT 'menunggu'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `pesanan`
--

INSERT INTO `pesanan` (`id_pesanan`, `id_user`, `nama_penerima`, `no_hp`, `alamat`, `subtotal`, `ongkir`, `total_harga`, `metode_pembayaran`, `detail_pembayaran`, `status_pembayaran`, `bukti_pembayaran`, `tanggal_pembayaran`, `tanggal_pesanan`, `status`) VALUES
(1, 5, 'Riweiii', '08123456789', 'Mataram, NTB', 57000.00, 20000.00, 77000.00, 'COD', 'Bayar saat barang diterima', 'belum_dibayar', NULL, NULL, '2026-11-11 11:51:06', 'menunggu'),
(2, 5, 'Riweiii', '08123456789', 'Mataram, NTB', 85000.00, 20000.00, 105000.00, 'Transfer Bank', 'BRI', 'belum_dibayar', NULL, NULL, '2026-11-11 12:00:32', 'menunggu'),
(3, 8, 'user1', '90', 'tes', 30000.00, 20000.00, 50000.00, NULL, NULL, 'belum_dibayar', NULL, NULL, '2026-11-21 13:02:59', 'menunggu'),
(4, 8, 'user1', '90', 'res', 120000.00, 20000.00, 140000.00, 'E-Wallet', 'DANA', 'menunggu_verifikasi', 'bukti_4_53be01a492a157a2.png', '2026-11-21 05:06:16', '2026-11-21 13:03:35', 'menunggu'),
(5, 9, 'user2', '23', 'ed', 150000.00, 20000.00, 170000.00, 'COD', 'Bayar saat barang diterima', 'belum_dibayar', NULL, NULL, '2026-11-21 13:20:49', 'menunggu'),
(6, 9, 'user2', '23', 'g', 150000.00, 20000.00, 170000.00, 'E-Wallet', 'DANA', 'menunggu_verifikasi', 'bukti_6_1e00e86a74c085ca.png', '2026-11-21 05:22:38', '2026-11-21 13:22:25', 'menunggu'),
(7, 9, 'user2', '23', 'lengusik', 150000.00, 20000.00, 170000.00, 'E-Wallet', 'DANA', 'menunggu_verifikasi', 'bukti_7_fab9be08a28e6ffc.png', '2026-11-22 12:14:27', '2026-11-22 20:14:03', 'menunggu'),
(8, 9, 'user2', '23', 'tes', 57000.00, 20000.00, 77000.00, 'COD', 'Bayar saat barang diterima', 'belum_dibayar', NULL, NULL, '2026-12-03 22:40:22', 'menunggu'),
(9, 9, 'user2', '23', 'wanasaba', 30000.00, 20000.00, 50000.00, 'COD', 'Bayar saat barang diterima', 'belum_dibayar', NULL, NULL, '2026-12-05 15:40:19', 'menunggu'),
(10, 9, 'user2', '23', 'reeedfgdyc', 30000.00, 20000.00, 50000.00, 'COD', 'Bayar saat barang diterima', 'belum_dibayar', NULL, NULL, '2026-12-05 15:43:29', 'menunggu');

-- --------------------------------------------------------

--
-- Table structure for table `produk`
--

CREATE TABLE `produk` (
  `id_produk` int NOT NULL,
  `id_kategori` int NOT NULL,
  `nama_produk` varchar(150) NOT NULL,
  `deskripsi` text,
  `harga` decimal(12,2) NOT NULL,
  `stok` int DEFAULT '0',
  `ukuran` varchar(50) DEFAULT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `status` enum('tersedia','habis') DEFAULT 'tersedia'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `produk`
--

INSERT INTO `produk` (`id_produk`, `id_kategori`, `nama_produk`, `deskripsi`, `harga`, `stok`, `ukuran`, `foto`, `status`) VALUES
(1, 1, 'Jaket Almamater', 'jaket dengan kualitas tinggi', 150000.00, 17, 'S, M, L, XL', 'jaket.jpg', 'tersedia'),
(2, 1, 'Baju Kaos', 'Kaos eksklusif Campus Store dengan desain minimalis.', 85000.00, 29, 'S, M, L, XL', 'kaos.jpg', 'tersedia'),
(3, 2, 'Tote Bag Kampus', 'Tote bag praktis untuk membawa perlengkapan kuliah.', 45000.00, 15, 'All Size', 'totebag.jpg', 'tersedia'),
(4, 2, 'Topi Kampus', 'Topi casual dengan identitas Campus Store.', 50000.00, 10, 'All Size', 'topi.jpg', 'tersedia'),
(5, 3, 'Tumbler Campus', 'Tumbler untuk menemani aktivitas perkuliahan.', 65000.00, 12, '500 ml', 'tumbler.jpg', 'tersedia'),
(6, 4, 'Gantungan Kunci', 'Gantungan kunci merchandise Campus Store.', 30000.00, 13, 'L', 'gantungan kunci.jpg', 'tersedia'),
(7, 3, 'Buku Tulis', 'Buku tulis dengan kualitas tinggi', 19000.00, 31, 'A5', 'e9bd3c618caba684213cdb2dd480f79f.png', 'tersedia');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id_user` int NOT NULL,
  `nama` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `no_hp` varchar(20) DEFAULT NULL,
  `role` enum('user','admin') DEFAULT 'user',
  `alamat` text
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id_user`, `nama`, `email`, `password`, `no_hp`, `role`, `alamat`) VALUES
(1, 'afif', 'afif@mail.comn', '$2y$10$6AJhXpkVs4FBwErIw5A/VejhLr2S4bQeoBGslBqSsZUfsKRGP6IcO', '123', 'admin', NULL),
(2, 'afif', 'apek@gmail.com', '$2y$10$fQVNm1FqDDcfkFuZfpHmX.StmPV5rGZe6Hcy0YHvuhx13otAqykVC', '12345', 'user', NULL),
(3, 'Tihat', 'tihat@123', '$2y$10$M61FnQs5uHmxbq/SwCFWFuS6O0PVR5U.Qouh1EK8V8AjW60bT7P02', '1234456', 'user', NULL),
(4, 'nuri', 'nuri123@gmail', '$2y$10$s35Yt1QWuz8fBCZ4B2.yKObHtcy7M7v17qsynWuFM5jQEx0BeD33C', '12345', 'user', NULL),
(5, 'Riweiii', 'afif@gmail.com', '$2y$10$Xo0pjdNNPURhB4dceVP04.ZFLGDIfLK9Z4LuaoLfSxX.ZJmFm0Ygm', '08123456789', 'user', 'Mataram, NTB'),
(6, 'Admin Campus store', 'admin2@campusstore.com', '$2y$10$wnBPv2Bm8Zu5MKXTK2iZQu/fttjw8GS03J70JmzpUdA1K42VnviMG', '1234567890', 'admin', NULL),
(8, 'user1', 'user@gmail.com', '$2y$10$kLA4KzFIER.bADh8N205XOnv8hU8xlCjU2wV3lOS6cFFKxvRvDWPC', '90', 'user', NULL),
(9, 'user2', 'user2@gmail.com', '$2y$10$R0fiZg8bLjPSMohTTdAy4./V/LD7KaV5cRo7x/N43F41f7tFXN4ZC', '23', 'user', NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `detail_pesanan`
--
ALTER TABLE `detail_pesanan`
  ADD PRIMARY KEY (`id_detail`),
  ADD KEY `id_pesanan` (`id_pesanan`),
  ADD KEY `id_produk` (`id_produk`);

--
-- Indexes for table `kategori`
--
ALTER TABLE `kategori`
  ADD PRIMARY KEY (`id_kategori`);

--
-- Indexes for table `keranjang`
--
ALTER TABLE `keranjang`
  ADD PRIMARY KEY (`id_keranjang`),
  ADD KEY `id_user` (`id_user`),
  ADD KEY `id_produk` (`id_produk`);

--
-- Indexes for table `pesanan`
--
ALTER TABLE `pesanan`
  ADD PRIMARY KEY (`id_pesanan`),
  ADD KEY `id_user` (`id_user`);

--
-- Indexes for table `produk`
--
ALTER TABLE `produk`
  ADD PRIMARY KEY (`id_produk`),
  ADD KEY `id_kategori` (`id_kategori`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id_user`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `detail_pesanan`
--
ALTER TABLE `detail_pesanan`
  MODIFY `id_detail` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `kategori`
--
ALTER TABLE `kategori`
  MODIFY `id_kategori` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `keranjang`
--
ALTER TABLE `keranjang`
  MODIFY `id_keranjang` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `pesanan`
--
ALTER TABLE `pesanan`
  MODIFY `id_pesanan` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `produk`
--
ALTER TABLE `produk`
  MODIFY `id_produk` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id_user` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `detail_pesanan`
--
ALTER TABLE `detail_pesanan`
  ADD CONSTRAINT `detail_pesanan_ibfk_1` FOREIGN KEY (`id_pesanan`) REFERENCES `pesanan` (`id_pesanan`),
  ADD CONSTRAINT `detail_pesanan_ibfk_2` FOREIGN KEY (`id_produk`) REFERENCES `produk` (`id_produk`);

--
-- Constraints for table `keranjang`
--
ALTER TABLE `keranjang`
  ADD CONSTRAINT `keranjang_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`),
  ADD CONSTRAINT `keranjang_ibfk_2` FOREIGN KEY (`id_produk`) REFERENCES `produk` (`id_produk`);

--
-- Constraints for table `pesanan`
--
ALTER TABLE `pesanan`
  ADD CONSTRAINT `pesanan_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`);

--
-- Constraints for table `produk`
--
ALTER TABLE `produk`
  ADD CONSTRAINT `produk_ibfk_1` FOREIGN KEY (`id_kategori`) REFERENCES `kategori` (`id_kategori`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

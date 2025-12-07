-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 07, 2025 at 02:08 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `sistem_pengaduan_desa`
--

-- --------------------------------------------------------

--
-- Table structure for table `kategori`
--

CREATE TABLE `kategori` (
  `id` int(11) NOT NULL,
  `nama_kategori` varchar(100) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `icon` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `kategori`
--

INSERT INTO `kategori` (`id`, `nama_kategori`, `deskripsi`, `icon`, `created_at`) VALUES
(1, 'Infrastruktur', 'Jalan, jembatan, saluran air, dll', 'fa-road', '2025-12-06 16:07:01'),
(2, 'Kebersihan', 'Sampah, drainase, kebersihan lingkungan', 'fa-broom', '2025-12-06 16:07:01'),
(3, 'Keamanan', 'Keamanan dan ketertiban lingkungan', 'fa-shield-alt', '2025-12-06 16:07:01'),
(4, 'Pelayanan Publik', 'Administrasi, surat-menyurat, dll', 'fa-file-alt', '2025-12-06 16:07:01'),
(5, 'Kesehatan', 'Fasilitas kesehatan, sanitasi', 'fa-hospital', '2025-12-06 16:07:01'),
(6, 'Pendidikan', 'Fasilitas pendidikan', 'fa-school', '2025-12-06 16:07:01'),
(7, 'Sosial', 'Masalah sosial kemasyarakatan', 'fa-users', '2025-12-06 16:07:01'),
(8, 'Lainnya', 'Pengaduan lainnya', 'fa-ellipsis-h', '2025-12-06 16:07:01');

-- --------------------------------------------------------

--
-- Table structure for table `log_aktivitas`
--

CREATE TABLE `log_aktivitas` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `aktivitas` text NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `notifikasi`
--

CREATE TABLE `notifikasi` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `pengaduan_id` int(11) DEFAULT NULL,
  `judul` varchar(200) NOT NULL,
  `pesan` text NOT NULL,
  `dibaca` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pengaduan`
--

CREATE TABLE `pengaduan` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `kategori_id` int(11) NOT NULL,
  `judul` varchar(200) NOT NULL,
  `deskripsi` text NOT NULL,
  `lokasi` varchar(200) DEFAULT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `status` enum('menunggu','diproses','selesai','ditolak') DEFAULT 'menunggu',
  `prioritas` enum('rendah','sedang','tinggi') DEFAULT 'sedang',
  `tanggal_lapor` timestamp NOT NULL DEFAULT current_timestamp(),
  `tanggal_proses` timestamp NULL DEFAULT NULL,
  `tanggal_selesai` timestamp NULL DEFAULT NULL,
  `admin_id` int(11) DEFAULT NULL,
  `tanggapan` text DEFAULT NULL,
  `catatan_admin` text DEFAULT NULL,
  `rating` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pengaduan`
--

INSERT INTO `pengaduan` (`id`, `user_id`, `kategori_id`, `judul`, `deskripsi`, `lokasi`, `foto`, `status`, `prioritas`, `tanggal_lapor`, `tanggal_proses`, `tanggal_selesai`, `admin_id`, `tanggapan`, `catatan_admin`, `rating`) VALUES
(1, 1, 1, 'Jalan Rusak di RT 01', 'Jalan berlubang besar di depan rumah warga, sangat berbahaya terutama saat hujan', 'RT 01 RW 03, Jl. Merdeka', NULL, 'menunggu', 'tinggi', '2024-12-01 01:30:00', NULL, NULL, NULL, NULL, NULL, NULL),
(2, 1, 2, 'Sampah Menumpuk', 'Sampah tidak diangkut selama 3 hari di area TPS RT 02', 'RT 02 RW 05, Dekat Pasar', NULL, 'diproses', 'sedang', '2024-12-03 03:15:00', '2024-12-03 08:00:00', NULL, 2, 'Sedang dikoordinasikan dengan Dinas Kebersihan. Estimasi pengangkutan besok pagi.', NULL, NULL),
(3, 1, 3, 'Lampu Jalan Mati', 'Lampu jalan di gang utama sudah mati sejak seminggu yang lalu', 'RT 03 RW 01, Gang Melati', NULL, 'menunggu', 'sedang', '2024-12-04 07:20:00', NULL, NULL, NULL, NULL, NULL, NULL),
(4, 1, 4, 'Pelayanan Surat Lambat', 'Sudah 5 hari mengurus surat keterangan tapi belum selesai', 'Kantor Desa', NULL, 'selesai', 'rendah', '2024-11-28 02:00:00', '2024-11-29 03:00:00', '2024-12-02 07:00:00', 2, 'Surat telah selesai diproses dan dapat diambil di kantor desa.', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `nik` varchar(16) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('warga','admin','moderator') DEFAULT 'warga',
  `telp` varchar(15) DEFAULT NULL,
  `alamat` text DEFAULT NULL,
  `foto_profil` varchar(255) DEFAULT NULL,
  `status` enum('aktif','nonaktif') DEFAULT 'aktif',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `nik`, `nama`, `email`, `password`, `role`, `telp`, `alamat`, `foto_profil`, `status`, `created_at`, `updated_at`) VALUES
(1, '3201010101010001', 'Budi Santoso', 'warga@desa.id', 'password123', 'warga', '081234567890', 'RT 01 RW 03, Desa Nambo Udik', NULL, 'aktif', '2025-12-06 16:07:01', '2025-12-06 16:07:01'),
(2, '3201010101010002', 'Admin Desa', 'admin@desa.id', 'password123', 'admin', '081234567891', 'Kantor Desa', NULL, 'aktif', '2025-12-06 16:07:01', '2025-12-06 16:07:01'),
(3, '3201010101010003', 'Moderator Desa', 'moderator@desa.id', 'password123', 'moderator', '081234567892', 'Kantor Desa', NULL, 'aktif', '2025-12-06 16:07:01', '2025-12-06 16:07:01');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `kategori`
--
ALTER TABLE `kategori`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `log_aktivitas`
--
ALTER TABLE `log_aktivitas`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `notifikasi`
--
ALTER TABLE `notifikasi`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `pengaduan_id` (`pengaduan_id`);

--
-- Indexes for table `pengaduan`
--
ALTER TABLE `pengaduan`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `kategori_id` (`kategori_id`),
  ADD KEY `admin_id` (`admin_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nik` (`nik`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `kategori`
--
ALTER TABLE `kategori`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `log_aktivitas`
--
ALTER TABLE `log_aktivitas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `notifikasi`
--
ALTER TABLE `notifikasi`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pengaduan`
--
ALTER TABLE `pengaduan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `log_aktivitas`
--
ALTER TABLE `log_aktivitas`
  ADD CONSTRAINT `log_aktivitas_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `notifikasi`
--
ALTER TABLE `notifikasi`
  ADD CONSTRAINT `notifikasi_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `notifikasi_ibfk_2` FOREIGN KEY (`pengaduan_id`) REFERENCES `pengaduan` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `pengaduan`
--
ALTER TABLE `pengaduan`
  ADD CONSTRAINT `pengaduan_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `pengaduan_ibfk_2` FOREIGN KEY (`kategori_id`) REFERENCES `kategori` (`id`),
  ADD CONSTRAINT `pengaduan_ibfk_3` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

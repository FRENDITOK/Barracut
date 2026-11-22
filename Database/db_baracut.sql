-- --------------------------------------------------------
-- Host:                         127.0.0.1
-- Versi server:                 8.4.3 - MySQL Community Server - GPL
-- OS Server:                    Win64
-- HeidiSQL Versi:               12.8.0.6908
-- --------------------------------------------------------

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET NAMES utf8 */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;


-- Membuang struktur basisdata untuk db_barracut
CREATE DATABASE IF NOT EXISTS `db_barracut` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci */ /*!80016 DEFAULT ENCRYPTION='N' */;
USE `db_barracut`;

-- membuang struktur untuk table db_barracut.bagi_hasil
CREATE TABLE IF NOT EXISTS `bagi_hasil` (
  `id` int NOT NULL AUTO_INCREMENT,
  `periode_mulai` date NOT NULL,
  `periode_selesai` date NOT NULL,
  `omzet_periode` decimal(12,2) NOT NULL,
  `omzet_bulanan` decimal(12,2) NOT NULL,
  `total_biaya_operasional` decimal(12,2) NOT NULL,
  `laba_bersih` decimal(12,2) NOT NULL,
  `skema_bagi_hasil` varchar(20) NOT NULL,
  `bagian_pengelola` decimal(12,2) NOT NULL,
  `bagian_investor` decimal(12,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Membuang data untuk tabel db_barracut.bagi_hasil: ~0 rows (lebih kurang)

-- membuang struktur untuk table db_barracut.biaya_operasional
CREATE TABLE IF NOT EXISTS `biaya_operasional` (
  `id` int NOT NULL AUTO_INCREMENT,
  `tanggal_biaya` date NOT NULL,
  `nama_biaya` varchar(120) NOT NULL,
  `jumlah` decimal(12,2) NOT NULL,
  `keterangan` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Membuang data untuk tabel db_barracut.biaya_operasional: ~0 rows (lebih kurang)

-- membuang struktur untuk table db_barracut.pengajuan_alat
CREATE TABLE IF NOT EXISTS `pengajuan_alat` (
  `id` int NOT NULL AUTO_INCREMENT,
  `tanggal_pengajuan` date NOT NULL,
  `nama_alat` varchar(120) NOT NULL,
  `jenis_pengajuan` enum('Penambahan','Penggantian') NOT NULL,
  `estimasi_biaya` decimal(12,2) NOT NULL,
  `alasan` text,
  `status_persetujuan` enum('Menunggu','Disetujui','Ditolak') DEFAULT 'Menunggu',
  `catatan_investor` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Membuang data untuk tabel db_barracut.pengajuan_alat: ~0 rows (lebih kurang)

-- membuang struktur untuk table db_barracut.transaksi
CREATE TABLE IF NOT EXISTS `transaksi` (
  `id` int NOT NULL AUTO_INCREMENT,
  `tanggal_transaksi` date NOT NULL,
  `nama_layanan` varchar(100) NOT NULL,
  `harga` decimal(12,2) NOT NULL,
  `metode_pembayaran` enum('Tunai','QRIS','Transfer') NOT NULL,
  `keterangan` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Membuang data untuk tabel db_barracut.transaksi: ~0 rows (lebih kurang)

-- membuang struktur untuk table db_barracut.users
CREATE TABLE IF NOT EXISTS `users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nama` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('pengelola','investor') NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Membuang data untuk tabel db_barracut.users: ~2 rows (lebih kurang)
INSERT INTO `users` (`id`, `nama`, `username`, `password`, `role`) VALUES
	(1, 'Pengelola BarraCut', 'pengelola', '123456', 'pengelola'),
	(2, 'Investor BarraCut', 'investor', '123456', 'investor');

/*!40103 SET TIME_ZONE=IFNULL(@OLD_TIME_ZONE, 'system') */;
/*!40101 SET SQL_MODE=IFNULL(@OLD_SQL_MODE, '') */;
/*!40014 SET FOREIGN_KEY_CHECKS=IFNULL(@OLD_FOREIGN_KEY_CHECKS, 1) */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40111 SET SQL_NOTES=IFNULL(@OLD_SQL_NOTES, 1) */;

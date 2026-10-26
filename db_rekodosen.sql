-- --------------------------------------------------------
-- Host:                         127.0.0.1
-- Server version:               8.4.3 - MySQL Community Server - GPL
-- Server OS:                    Win64
-- HeidiSQL Version:             12.8.0.6908
-- --------------------------------------------------------

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET NAMES utf8 */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;


-- Dumping database structure for rekognisi_dosen
CREATE DATABASE IF NOT EXISTS `rekognisi_dosen` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci */ /*!80016 DEFAULT ENCRYPTION='N' */;
USE `rekognisi_dosen`;

-- Dumping structure for table rekognisi_dosen.admin
CREATE TABLE IF NOT EXISTS `admin` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `nama_lengkap` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `no_telepon` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `foto_profile` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `admin_user_id_foreign` (`user_id`),
  CONSTRAINT `admin_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table rekognisi_dosen.admin: ~1 rows (approximately)
INSERT INTO `admin` (`id`, `user_id`, `nama_lengkap`, `no_telepon`, `foto_profile`, `created_at`, `updated_at`) VALUES
	(1, 2, 'Admin Yarsi', '08123123172', 'storage/images/profiles/profile.jpeg', '2026-04-09 08:16:08', '2026-04-09 08:16:08');

-- Dumping structure for table rekognisi_dosen.cache
CREATE TABLE IF NOT EXISTS `cache` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table rekognisi_dosen.cache: ~0 rows (approximately)

-- Dumping structure for table rekognisi_dosen.cache_locks
CREATE TABLE IF NOT EXISTS `cache_locks` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table rekognisi_dosen.cache_locks: ~0 rows (approximately)

-- Dumping structure for table rekognisi_dosen.dosen
CREATE TABLE IF NOT EXISTS `dosen` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `nama_lengkap` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nip` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fakultas` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `prodi` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `no_telepon` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `foto_profile` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `dosen_nip_unique` (`nip`),
  KEY `dosen_user_id_foreign` (`user_id`),
  CONSTRAINT `dosen_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table rekognisi_dosen.dosen: ~8 rows (approximately)
INSERT INTO `dosen` (`id`, `user_id`, `nama_lengkap`, `nip`, `fakultas`, `prodi`, `no_telepon`, `foto_profile`, `created_at`, `updated_at`) VALUES
	(1, 3, 'Andreas Febrian, S.Kom., M.Kom., Ph.D.', '123123123123', 'Fakultas Teknologi Informasi', 'Prodi Teknik Informatika', '08123123123', 'storage/images/profiles/profile.jpeg', '2026-04-09 08:16:08', '2026-04-09 08:16:08'),
	(2, 4, 'Herika Hayurani, M.Kom.', '325232432423', 'Fakultas Teknologi Informasi', 'Prodi Teknik Informatika', '081231231232', 'storage/images/profiles/profile.jpeg', '2026-04-09 08:16:08', '2026-04-09 08:16:08'),
	(3, 5, 'Mubarik Ahmad, Dr., M.Kom.', '1523124131232', 'Fakultas Teknologi Informasi', 'Prodi Teknik Informatika', '081237812738712', 'storage/images/profiles/profile.jpeg', '2026-04-09 08:16:08', '2026-04-09 08:16:08'),
	(4, 6, 'Elan Suherlan, M.Si.', '0128391283', 'Fakultas Teknologi Informasi', 'Prodi Teknik Informatika', '081982398123', 'storage/images/profiles/profile.jpeg', '2026-04-09 08:16:08', '2026-04-09 08:16:08'),
	(5, 7, 'Chandra Prasetyo Utomo, M.S.', '012893912839', 'Fakultas Teknologi Informasi', 'Prodi Teknik Informatika', '081293829183', 'storage/images/profiles/profile.jpeg', '2026-04-09 08:16:08', '2026-04-09 08:16:08'),
	(6, 8, 'Dr. Ummi Azizah Rachmawati, S.Kom., M.Kom.', '0129319273', 'Fakultas Teknologi Informasi', 'Prodi Teknik Informatika', '01298312839', 'storage/images/profiles/profile.jpeg', '2026-04-09 08:16:08', '2026-04-09 08:16:08'),
	(7, 9, 'Ahmad Sabiq, M.Kom.', '9182730127', 'Fakultas Teknologi Informasi', 'Prodi Teknik Informatika', '08127381273212', 'storage/images/profiles/profile.jpeg', '2026-04-09 08:16:08', '2026-04-09 08:16:08'),
	(8, 10, 'Haikal Kamil', '1402020020', NULL, NULL, NULL, NULL, '2026-04-09 08:17:20', '2026-04-09 08:17:20');

-- Dumping structure for table rekognisi_dosen.failed_jobs
CREATE TABLE IF NOT EXISTS `failed_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table rekognisi_dosen.failed_jobs: ~0 rows (approximately)

-- Dumping structure for table rekognisi_dosen.file_hki
CREATE TABLE IF NOT EXISTS `file_hki` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `hki_id` bigint unsigned NOT NULL,
  `file_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_file` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tipe` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `size` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `file_hki_hki_id_foreign` (`hki_id`),
  CONSTRAINT `file_hki_hki_id_foreign` FOREIGN KEY (`hki_id`) REFERENCES `hki` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table rekognisi_dosen.file_hki: ~0 rows (approximately)

-- Dumping structure for table rekognisi_dosen.file_penelitian
CREATE TABLE IF NOT EXISTS `file_penelitian` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `penelitian_id` bigint unsigned NOT NULL,
  `file_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_file` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tipe` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `size` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `file_penelitian_penelitian_id_foreign` (`penelitian_id`),
  CONSTRAINT `file_penelitian_penelitian_id_foreign` FOREIGN KEY (`penelitian_id`) REFERENCES `penelitian` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table rekognisi_dosen.file_penelitian: ~0 rows (approximately)

-- Dumping structure for table rekognisi_dosen.file_pengabdian
CREATE TABLE IF NOT EXISTS `file_pengabdian` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `pengabdian_id` bigint unsigned NOT NULL,
  `file_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_file` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tipe` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `size` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `file_pengabdian_pengabdian_id_foreign` (`pengabdian_id`),
  CONSTRAINT `file_pengabdian_pengabdian_id_foreign` FOREIGN KEY (`pengabdian_id`) REFERENCES `pengabdian` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table rekognisi_dosen.file_pengabdian: ~0 rows (approximately)

-- Dumping structure for table rekognisi_dosen.file_publikasi
CREATE TABLE IF NOT EXISTS `file_publikasi` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `publikasi_id` bigint unsigned NOT NULL,
  `file_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_file` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tipe` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `size` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `file_publikasi_publikasi_id_foreign` (`publikasi_id`),
  CONSTRAINT `file_publikasi_publikasi_id_foreign` FOREIGN KEY (`publikasi_id`) REFERENCES `publikasi` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table rekognisi_dosen.file_publikasi: ~0 rows (approximately)

-- Dumping structure for table rekognisi_dosen.file_rekognisi
CREATE TABLE IF NOT EXISTS `file_rekognisi` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `rekognisi_id` bigint unsigned NOT NULL,
  `file_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_file` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tipe` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `size` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `file_rekognisi_rekognisi_id_foreign` (`rekognisi_id`),
  CONSTRAINT `file_rekognisi_rekognisi_id_foreign` FOREIGN KEY (`rekognisi_id`) REFERENCES `rekognisi` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table rekognisi_dosen.file_rekognisi: ~2 rows (approximately)
INSERT INTO `file_rekognisi` (`id`, `rekognisi_id`, `file_path`, `nama_file`, `tipe`, `size`, `created_at`, `updated_at`) VALUES
	(11, 18, 'storage/file/file-rekognisi/p-1775724313.pdf', 'p-1775724313.pdf', 'pdf', '2538', '2026-04-09 08:45:13', '2026-04-09 08:45:13'),
	(12, 19, 'storage/file/file-rekognisi/tes-1782361005.pdf', 'tes-1782361005.pdf', 'pdf', '391264', '2026-06-25 04:16:49', '2026-06-25 04:16:49');

-- Dumping structure for table rekognisi_dosen.hki
CREATE TABLE IF NOT EXISTS `hki` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `dosen_id` bigint unsigned NOT NULL,
  `nama_dosen` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `hak_cipta` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `judul` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `jenis` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tahun` int NOT NULL,
  `status` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `hki_dosen_id_foreign` (`dosen_id`),
  CONSTRAINT `hki_dosen_id_foreign` FOREIGN KEY (`dosen_id`) REFERENCES `dosen` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table rekognisi_dosen.hki: ~15 rows (approximately)
INSERT INTO `hki` (`id`, `dosen_id`, `nama_dosen`, `hak_cipta`, `judul`, `jenis`, `tahun`, `status`, `created_at`, `updated_at`) VALUES
	(1, 6, 'Dr. Ummi Azizah Rachmawati, S.Kom., M.Kom.', 'Dr. Ummi Azizah Rachmawati, S.Kom., M.Kom.', 'Judul 1 Hak Kekayaan Intelektual', 'Paten', 2024, 'Draft', '2026-04-09 08:16:08', '2026-04-09 08:16:08'),
	(2, 1, 'Andreas Febrian, S.Kom., M.Kom., Ph.D.', 'Andreas Febrian, S.Kom., M.Kom., Ph.D.', 'Judul 2 Hak Kekayaan Intelektual', 'Merek Dagang', 2022, 'Diverifikasi', '2026-04-09 08:16:08', '2026-04-09 08:16:08'),
	(3, 5, 'Chandra Prasetyo Utomo, M.S.', 'Chandra Prasetyo Utomo, M.S.', 'Judul 3 Hak Kekayaan Intelektual', 'Desain Industri', 2023, 'Diverifikasi', '2026-04-09 08:16:08', '2026-04-09 08:16:08'),
	(4, 5, 'Chandra Prasetyo Utomo, M.S.', 'Chandra Prasetyo Utomo, M.S.', 'Judul 4 Hak Kekayaan Intelektual', 'Merek Dagang', 2024, 'Diajukan', '2026-04-09 08:16:08', '2026-04-09 08:16:08'),
	(5, 2, 'Herika Hayurani, M.Kom.', 'Herika Hayurani, M.Kom.', 'Judul 5 Hak Kekayaan Intelektual', 'Desain Industri', 2025, 'Diajukan', '2026-04-09 08:16:08', '2026-04-09 08:16:08'),
	(6, 5, 'Chandra Prasetyo Utomo, M.S.', 'Chandra Prasetyo Utomo, M.S.', 'Judul 6 Hak Kekayaan Intelektual', 'Paten', 2024, 'Diverifikasi', '2026-04-09 08:16:08', '2026-04-09 08:16:08'),
	(7, 6, 'Dr. Ummi Azizah Rachmawati, S.Kom., M.Kom.', 'Dr. Ummi Azizah Rachmawati, S.Kom., M.Kom.', 'Judul 7 Hak Kekayaan Intelektual', 'Hak Cipta', 2025, 'Draft', '2026-04-09 08:16:08', '2026-04-09 08:16:08'),
	(8, 5, 'Chandra Prasetyo Utomo, M.S.', 'Chandra Prasetyo Utomo, M.S.', 'Judul 8 Hak Kekayaan Intelektual', 'Paten', 2022, 'Diajukan', '2026-04-09 08:16:08', '2026-04-09 08:16:08'),
	(9, 6, 'Dr. Ummi Azizah Rachmawati, S.Kom., M.Kom.', 'Dr. Ummi Azizah Rachmawati, S.Kom., M.Kom.', 'Judul 9 Hak Kekayaan Intelektual', 'Desain Industri', 2022, 'Draft', '2026-04-09 08:16:08', '2026-04-09 08:16:08'),
	(10, 1, 'Andreas Febrian, S.Kom., M.Kom., Ph.D.', 'Andreas Febrian, S.Kom., M.Kom., Ph.D.', 'Judul 10 Hak Kekayaan Intelektual', 'Merek Dagang', 2024, 'Diajukan', '2026-04-09 08:16:08', '2026-04-09 08:16:08'),
	(11, 4, 'Elan Suherlan, M.Si.', 'Elan Suherlan, M.Si.', 'Judul 11 Hak Kekayaan Intelektual', 'Hak Cipta', 2022, 'Draft', '2026-04-09 08:16:08', '2026-04-09 08:16:08'),
	(12, 5, 'Chandra Prasetyo Utomo, M.S.', 'Chandra Prasetyo Utomo, M.S.', 'Judul 12 Hak Kekayaan Intelektual', 'Desain Industri', 2024, 'Draft', '2026-04-09 08:16:08', '2026-04-09 08:16:08'),
	(13, 4, 'Elan Suherlan, M.Si.', 'Elan Suherlan, M.Si.', 'Judul 13 Hak Kekayaan Intelektual', 'Merek Dagang', 2024, 'Diverifikasi', '2026-04-09 08:16:08', '2026-04-09 08:16:08'),
	(14, 4, 'Elan Suherlan, M.Si.', 'Elan Suherlan, M.Si.', 'Judul 14 Hak Kekayaan Intelektual', 'Desain Industri', 2025, 'Diverifikasi', '2026-04-09 08:16:08', '2026-04-09 08:16:08'),
	(15, 4, 'Elan Suherlan, M.Si.', 'Elan Suherlan, M.Si.', 'Judul 15 Hak Kekayaan Intelektual', 'Hak Cipta', 2025, 'Draft', '2026-04-09 08:16:08', '2026-04-09 08:16:08');

-- Dumping structure for table rekognisi_dosen.jobs
CREATE TABLE IF NOT EXISTS `jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` tinyint unsigned NOT NULL,
  `reserved_at` int unsigned DEFAULT NULL,
  `available_at` int unsigned NOT NULL,
  `created_at` int unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table rekognisi_dosen.jobs: ~0 rows (approximately)

-- Dumping structure for table rekognisi_dosen.job_batches
CREATE TABLE IF NOT EXISTS `job_batches` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `options` mediumtext COLLATE utf8mb4_unicode_ci,
  `cancelled_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table rekognisi_dosen.job_batches: ~0 rows (approximately)

-- Dumping structure for table rekognisi_dosen.kolaborator_hki
CREATE TABLE IF NOT EXISTS `kolaborator_hki` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `hki_id` bigint unsigned NOT NULL,
  `dosen_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `kolaborator_hki_hki_id_foreign` (`hki_id`),
  KEY `kolaborator_hki_dosen_id_foreign` (`dosen_id`),
  CONSTRAINT `kolaborator_hki_dosen_id_foreign` FOREIGN KEY (`dosen_id`) REFERENCES `dosen` (`id`) ON DELETE CASCADE,
  CONSTRAINT `kolaborator_hki_hki_id_foreign` FOREIGN KEY (`hki_id`) REFERENCES `hki` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table rekognisi_dosen.kolaborator_hki: ~0 rows (approximately)

-- Dumping structure for table rekognisi_dosen.kolaborator_penelitian
CREATE TABLE IF NOT EXISTS `kolaborator_penelitian` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `penelitian_id` bigint unsigned NOT NULL,
  `dosen_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `kolaborator_penelitian_penelitian_id_foreign` (`penelitian_id`),
  KEY `kolaborator_penelitian_dosen_id_foreign` (`dosen_id`),
  CONSTRAINT `kolaborator_penelitian_dosen_id_foreign` FOREIGN KEY (`dosen_id`) REFERENCES `dosen` (`id`) ON DELETE CASCADE,
  CONSTRAINT `kolaborator_penelitian_penelitian_id_foreign` FOREIGN KEY (`penelitian_id`) REFERENCES `penelitian` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table rekognisi_dosen.kolaborator_penelitian: ~0 rows (approximately)

-- Dumping structure for table rekognisi_dosen.kolaborator_pengabdian
CREATE TABLE IF NOT EXISTS `kolaborator_pengabdian` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `pengabdian_id` bigint unsigned NOT NULL,
  `dosen_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `kolaborator_pengabdian_pengabdian_id_foreign` (`pengabdian_id`),
  KEY `kolaborator_pengabdian_dosen_id_foreign` (`dosen_id`),
  CONSTRAINT `kolaborator_pengabdian_dosen_id_foreign` FOREIGN KEY (`dosen_id`) REFERENCES `dosen` (`id`) ON DELETE CASCADE,
  CONSTRAINT `kolaborator_pengabdian_pengabdian_id_foreign` FOREIGN KEY (`pengabdian_id`) REFERENCES `pengabdian` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table rekognisi_dosen.kolaborator_pengabdian: ~0 rows (approximately)

-- Dumping structure for table rekognisi_dosen.kolaborator_publikasi
CREATE TABLE IF NOT EXISTS `kolaborator_publikasi` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `publikasi_id` bigint unsigned NOT NULL,
  `dosen_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `kolaborator_publikasi_publikasi_id_foreign` (`publikasi_id`),
  KEY `kolaborator_publikasi_dosen_id_foreign` (`dosen_id`),
  CONSTRAINT `kolaborator_publikasi_dosen_id_foreign` FOREIGN KEY (`dosen_id`) REFERENCES `dosen` (`id`) ON DELETE CASCADE,
  CONSTRAINT `kolaborator_publikasi_publikasi_id_foreign` FOREIGN KEY (`publikasi_id`) REFERENCES `publikasi` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table rekognisi_dosen.kolaborator_publikasi: ~0 rows (approximately)

-- Dumping structure for table rekognisi_dosen.kolaborator_rekognisi
CREATE TABLE IF NOT EXISTS `kolaborator_rekognisi` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `rekognisi_id` bigint unsigned NOT NULL,
  `dosen_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `kolaborator_rekognisi_rekognisi_id_foreign` (`rekognisi_id`),
  KEY `kolaborator_rekognisi_dosen_id_foreign` (`dosen_id`),
  CONSTRAINT `kolaborator_rekognisi_dosen_id_foreign` FOREIGN KEY (`dosen_id`) REFERENCES `dosen` (`id`) ON DELETE CASCADE,
  CONSTRAINT `kolaborator_rekognisi_rekognisi_id_foreign` FOREIGN KEY (`rekognisi_id`) REFERENCES `rekognisi` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table rekognisi_dosen.kolaborator_rekognisi: ~0 rows (approximately)

-- Dumping structure for table rekognisi_dosen.komentar_hki
CREATE TABLE IF NOT EXISTS `komentar_hki` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `hki_id` bigint unsigned NOT NULL,
  `komentar` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_lengkap` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `foto_profile` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `komentar_hki_hki_id_foreign` (`hki_id`),
  CONSTRAINT `komentar_hki_hki_id_foreign` FOREIGN KEY (`hki_id`) REFERENCES `hki` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table rekognisi_dosen.komentar_hki: ~0 rows (approximately)

-- Dumping structure for table rekognisi_dosen.komentar_penelitian
CREATE TABLE IF NOT EXISTS `komentar_penelitian` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `penelitian_id` bigint unsigned NOT NULL,
  `komentar` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_lengkap` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `foto_profile` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `komentar_penelitian_penelitian_id_foreign` (`penelitian_id`),
  CONSTRAINT `komentar_penelitian_penelitian_id_foreign` FOREIGN KEY (`penelitian_id`) REFERENCES `penelitian` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table rekognisi_dosen.komentar_penelitian: ~0 rows (approximately)

-- Dumping structure for table rekognisi_dosen.komentar_pengabdian
CREATE TABLE IF NOT EXISTS `komentar_pengabdian` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `pengabdian_id` bigint unsigned NOT NULL,
  `komentar` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_lengkap` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `foto_profile` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `komentar_pengabdian_pengabdian_id_foreign` (`pengabdian_id`),
  CONSTRAINT `komentar_pengabdian_pengabdian_id_foreign` FOREIGN KEY (`pengabdian_id`) REFERENCES `pengabdian` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table rekognisi_dosen.komentar_pengabdian: ~0 rows (approximately)

-- Dumping structure for table rekognisi_dosen.komentar_publikasi
CREATE TABLE IF NOT EXISTS `komentar_publikasi` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `publikasi_id` bigint unsigned NOT NULL,
  `komentar` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_lengkap` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `foto_profile` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `komentar_publikasi_publikasi_id_foreign` (`publikasi_id`),
  CONSTRAINT `komentar_publikasi_publikasi_id_foreign` FOREIGN KEY (`publikasi_id`) REFERENCES `publikasi` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table rekognisi_dosen.komentar_publikasi: ~0 rows (approximately)

-- Dumping structure for table rekognisi_dosen.komentar_rekognisi
CREATE TABLE IF NOT EXISTS `komentar_rekognisi` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `rekognisi_id` bigint unsigned NOT NULL,
  `komentar` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_lengkap` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `foto_profile` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `komentar_rekognisi_rekognisi_id_foreign` (`rekognisi_id`),
  CONSTRAINT `komentar_rekognisi_rekognisi_id_foreign` FOREIGN KEY (`rekognisi_id`) REFERENCES `rekognisi` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table rekognisi_dosen.komentar_rekognisi: ~0 rows (approximately)

-- Dumping structure for table rekognisi_dosen.migrations
CREATE TABLE IF NOT EXISTS `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=30 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table rekognisi_dosen.migrations: ~29 rows (approximately)
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
	(1, '0001_01_01_000000_create_users_table', 1),
	(2, '0001_01_01_000001_create_cache_table', 1),
	(3, '0001_01_01_000002_create_jobs_table', 1),
	(4, '2025_05_17_095453_create_dosens_table', 1),
	(5, '2025_05_17_095454_create_admins_table', 1),
	(6, '2025_05_17_095454_create_penelitians_table', 1),
	(7, '2025_05_17_095455_create_file_penelitians_table', 1),
	(8, '2025_05_17_095456_create_kolaborator_penelitians_table', 1),
	(9, '2025_05_17_095456_create_komentar_penelitians_table', 1),
	(10, '2025_05_17_095457_create_pengabdians_table', 1),
	(11, '2025_05_17_095458_create_kolaborator_pengabdians_table', 1),
	(12, '2025_05_17_095458_create_komentar_pengabdians_table', 1),
	(13, '2025_05_17_095459_create_publikasis_table', 1),
	(14, '2025_05_17_095500_create_komentar_publikasis_table', 1),
	(15, '2025_05_17_095501_create_hkis_table', 1),
	(16, '2025_05_17_095501_create_kolaborator_publikasis_table', 1),
	(17, '2025_05_17_095502_create_file_hkis_table', 1),
	(18, '2025_05_17_095502_create_komentar_hkis_table', 1),
	(19, '2025_05_17_095503_create_kolaborator_hkis_table', 1),
	(20, '2025_05_20_112318_create_notifikasi_table', 1),
	(21, '2025_05_21_192548_create_file_publikasis_table', 1),
	(22, '2025_05_21_192741_create_file_pengabdians_table', 1),
	(23, '2025_06_04_110501_create_rekognisis_table', 1),
	(24, '2025_06_04_110502_create_file_rekognisis_table', 1),
	(25, '2025_06_04_110502_create_kolaborator_rekognisis_table', 1),
	(26, '2025_06_04_110503_create_komentar_rekognisis_table', 1),
	(27, '2025_07_09_173554_create_sumber_daya_table', 1),
	(28, '2025_07_12_135855_create_visi_table', 1),
	(29, '2025_07_12_135900_create_misi_table', 1);

-- Dumping structure for table rekognisi_dosen.misi
CREATE TABLE IF NOT EXISTS `misi` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `deskripsi` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table rekognisi_dosen.misi: ~0 rows (approximately)

-- Dumping structure for table rekognisi_dosen.notifikasi
CREATE TABLE IF NOT EXISTS `notifikasi` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `nama_pengirim` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `profile_pengirim` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `komentar` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'unread',
  `url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `notifikasi_user_id_foreign` (`user_id`),
  CONSTRAINT `notifikasi_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table rekognisi_dosen.notifikasi: ~0 rows (approximately)

-- Dumping structure for table rekognisi_dosen.password_reset_tokens
CREATE TABLE IF NOT EXISTS `password_reset_tokens` (
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table rekognisi_dosen.password_reset_tokens: ~0 rows (approximately)

-- Dumping structure for table rekognisi_dosen.penelitian
CREATE TABLE IF NOT EXISTS `penelitian` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `dosen_id` bigint unsigned NOT NULL,
  `nama_dosen` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `jabatan` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `judul` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tahun` int NOT NULL,
  `besaran_dana` decimal(15,2) NOT NULL,
  `sumber_dana` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `penelitian_dosen_id_foreign` (`dosen_id`),
  CONSTRAINT `penelitian_dosen_id_foreign` FOREIGN KEY (`dosen_id`) REFERENCES `dosen` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table rekognisi_dosen.penelitian: ~15 rows (approximately)
INSERT INTO `penelitian` (`id`, `dosen_id`, `nama_dosen`, `jabatan`, `judul`, `tahun`, `besaran_dana`, `sumber_dana`, `status`, `created_at`, `updated_at`) VALUES
	(1, 1, 'Andreas Febrian, S.Kom., M.Kom., Ph.D.', 'Anggota', 'Pengembangan Sistem Informasi Akademik', 2025, 13000000.00, 'DRPM DIKTI', 'Diverifikasi', '2026-04-09 08:16:08', '2026-04-09 08:16:08'),
	(2, 3, 'Mubarik Ahmad, Dr., M.Kom.', 'Ketua', 'Analisis Data Mahasiswa Menggunakan AI', 2023, 90000000.00, 'DRPM DIKTI', 'Draft', '2026-04-09 08:16:08', '2026-04-09 08:16:08'),
	(3, 5, 'Chandra Prasetyo Utomo, M.S.', 'Ketua', 'Penerapan IoT untuk Monitoring Lingkungan', 2024, 30000000.00, 'DRPM DIKTI', 'Draft', '2026-04-09 08:16:08', '2026-04-09 08:16:08'),
	(4, 2, 'Herika Hayurani, M.Kom.', 'Ketua', 'Sistem Deteksi Penyakit Tanaman', 2021, 28000000.00, 'DRPM DIKTI', 'Diverifikasi', '2026-04-09 08:16:08', '2026-04-09 08:16:08'),
	(5, 4, 'Elan Suherlan, M.Si.', 'Ketua', 'Perancangan Aplikasi Mobile Edukasi', 2024, 77000000.00, 'DRPM DIKTI', 'Draft', '2026-04-09 08:16:08', '2026-04-09 08:16:08'),
	(6, 6, 'Dr. Ummi Azizah Rachmawati, S.Kom., M.Kom.', 'Anggota', 'Optimasi Jaringan Neural untuk Prediksi Cuaca', 2022, 67000000.00, 'DRPM DIKTI', 'Diajukan', '2026-04-09 08:16:08', '2026-04-09 08:16:08'),
	(7, 2, 'Herika Hayurani, M.Kom.', 'Anggota', 'Sistem Pendukung Keputusan Penentuan Beasiswa', 2025, 77000000.00, 'DRPM DIKTI', 'Draft', '2026-04-09 08:16:09', '2026-04-09 08:16:09'),
	(8, 1, 'Andreas Febrian, S.Kom., M.Kom., Ph.D.', 'Anggota', 'Analisis Sentimen Media Sosial dengan NLP', 2025, 79000000.00, 'DRPM DIKTI', 'Draft', '2026-04-09 08:16:09', '2026-04-09 08:16:09'),
	(9, 6, 'Dr. Ummi Azizah Rachmawati, S.Kom., M.Kom.', 'Anggota', 'Penggunaan Blockchain untuk Sertifikasi Digital', 2022, 94000000.00, 'DRPM DIKTI', 'Diajukan', '2026-04-09 08:16:09', '2026-04-09 08:16:09'),
	(10, 4, 'Elan Suherlan, M.Si.', 'Ketua', 'Sistem Rekomendasi Buku Perpustakaan', 2021, 32000000.00, 'DRPM DIKTI', 'Draft', '2026-04-09 08:16:09', '2026-04-09 08:16:09'),
	(11, 2, 'Herika Hayurani, M.Kom.', 'Anggota', 'Aplikasi Deteksi Hoax Berbasis Web', 2023, 17000000.00, 'DRPM DIKTI', 'Diajukan', '2026-04-09 08:16:09', '2026-04-09 08:16:09'),
	(12, 1, 'Andreas Febrian, S.Kom., M.Kom., Ph.D.', 'Ketua', 'Studi Komparatif Framework Backend Laravel dan ExpressJS', 2021, 73000000.00, 'DRPM DIKTI', 'Diverifikasi', '2026-04-09 08:16:09', '2026-04-09 08:16:09'),
	(13, 4, 'Elan Suherlan, M.Si.', 'Ketua', 'Desain UI/UX pada Aplikasi Kesehatan', 2022, 65000000.00, 'DRPM DIKTI', 'Diajukan', '2026-04-09 08:16:09', '2026-04-09 08:16:09'),
	(14, 4, 'Elan Suherlan, M.Si.', 'Ketua', 'Pengembangan LMS untuk Pembelajaran Jarak Jauh', 2025, 73000000.00, 'DRPM DIKTI', 'Diverifikasi', '2026-04-09 08:16:09', '2026-04-09 08:16:09'),
	(15, 3, 'Mubarik Ahmad, Dr., M.Kom.', 'Anggota', 'Pemetaan Persebaran Penyakit Menggunakan GIS', 2023, 53000000.00, 'DRPM DIKTI', 'Diverifikasi', '2026-04-09 08:16:09', '2026-04-09 08:16:09');

-- Dumping structure for table rekognisi_dosen.pengabdian
CREATE TABLE IF NOT EXISTS `pengabdian` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `dosen_id` bigint unsigned NOT NULL,
  `nama_dosen` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `jabatan` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tahun` int NOT NULL,
  `besaran_dana` decimal(15,2) NOT NULL,
  `sumber_dana` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pengabdian_dosen_id_foreign` (`dosen_id`),
  CONSTRAINT `pengabdian_dosen_id_foreign` FOREIGN KEY (`dosen_id`) REFERENCES `dosen` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table rekognisi_dosen.pengabdian: ~16 rows (approximately)
INSERT INTO `pengabdian` (`id`, `dosen_id`, `nama_dosen`, `jabatan`, `tahun`, `besaran_dana`, `sumber_dana`, `status`, `created_at`, `updated_at`) VALUES
	(1, 4, 'Elan Suherlan, M.Si.', 'Anggota', 2024, 11000000.00, 'DRPM DIKTI', 'Diverifikasi', '2026-04-09 08:16:08', '2026-04-09 08:16:08'),
	(2, 5, 'Chandra Prasetyo Utomo, M.S.', 'Ketua', 2021, 11000000.00, 'DRPM DIKTI', 'Diajukan', '2026-04-09 08:16:08', '2026-04-09 08:16:08'),
	(3, 1, 'Andreas Febrian, S.Kom., M.Kom., Ph.D.', 'Ketua', 2024, 13000000.00, 'DRPM DIKTI', 'Diajukan', '2026-04-09 08:16:08', '2026-04-09 08:16:08'),
	(4, 6, 'Dr. Ummi Azizah Rachmawati, S.Kom., M.Kom.', 'Anggota', 2024, 75000000.00, 'DRPM DIKTI', 'Diajukan', '2026-04-09 08:16:08', '2026-04-09 08:16:08'),
	(5, 2, 'Herika Hayurani, M.Kom.', 'Anggota', 2025, 20000000.00, 'DRPM DIKTI', 'Diajukan', '2026-04-09 08:16:08', '2026-04-09 08:16:08'),
	(6, 2, 'Herika Hayurani, M.Kom.', 'Anggota', 2021, 29000000.00, 'DRPM DIKTI', 'Diajukan', '2026-04-09 08:16:08', '2026-04-09 08:16:08'),
	(7, 7, 'Ahmad Sabiq, M.Kom.', 'Anggota', 2021, 14000000.00, 'DRPM DIKTI', 'Diajukan', '2026-04-09 08:16:08', '2026-04-09 08:16:08'),
	(8, 6, 'Dr. Ummi Azizah Rachmawati, S.Kom., M.Kom.', 'Anggota', 2024, 56000000.00, 'DRPM DIKTI', 'Diverifikasi', '2026-04-09 08:16:08', '2026-04-09 08:16:08'),
	(9, 1, 'Andreas Febrian, S.Kom., M.Kom., Ph.D.', 'Anggota', 2024, 75000000.00, 'DRPM DIKTI', 'Draft', '2026-04-09 08:16:08', '2026-04-09 08:16:08'),
	(10, 7, 'Ahmad Sabiq, M.Kom.', 'Ketua', 2021, 45000000.00, 'DRPM DIKTI', 'Diajukan', '2026-04-09 08:16:08', '2026-04-09 08:16:08'),
	(11, 4, 'Elan Suherlan, M.Si.', 'Ketua', 2021, 78000000.00, 'DRPM DIKTI', 'Diajukan', '2026-04-09 08:16:08', '2026-04-09 08:16:08'),
	(12, 3, 'Mubarik Ahmad, Dr., M.Kom.', 'Anggota', 2024, 96000000.00, 'DRPM DIKTI', 'Diajukan', '2026-04-09 08:16:08', '2026-04-09 08:16:08'),
	(13, 1, 'Andreas Febrian, S.Kom., M.Kom., Ph.D.', 'Anggota', 2025, 13000000.00, 'DRPM DIKTI', 'Draft', '2026-04-09 08:16:08', '2026-04-09 08:16:08'),
	(14, 7, 'Ahmad Sabiq, M.Kom.', 'Anggota', 2025, 71000000.00, 'DRPM DIKTI', 'Diajukan', '2026-04-09 08:16:08', '2026-04-09 08:16:08'),
	(15, 2, 'Herika Hayurani, M.Kom.', 'Ketua', 2022, 62000000.00, 'DRPM DIKTI', 'Draft', '2026-04-09 08:16:08', '2026-04-09 08:16:08'),
	(16, 8, 'Haikal Kamil', 'tes', 2025, 20000000.00, 'tes', 'Disetujui', '2026-06-25 04:40:57', '2026-06-25 04:40:57');

-- Dumping structure for table rekognisi_dosen.publikasi
CREATE TABLE IF NOT EXISTS `publikasi` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `dosen_id` bigint unsigned NOT NULL,
  `nama_dosen` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `kontributor` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `judul` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `jenis` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `penerbit` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tahun` int NOT NULL,
  `status` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `publikasi_dosen_id_foreign` (`dosen_id`),
  CONSTRAINT `publikasi_dosen_id_foreign` FOREIGN KEY (`dosen_id`) REFERENCES `dosen` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table rekognisi_dosen.publikasi: ~15 rows (approximately)
INSERT INTO `publikasi` (`id`, `dosen_id`, `nama_dosen`, `kontributor`, `judul`, `jenis`, `penerbit`, `tahun`, `status`, `created_at`, `updated_at`) VALUES
	(1, 4, 'Elan Suherlan, M.Si.', 'Penulis Bersama', 'Analisis Algoritma Sorting untuk Big Data', 'Konferensi Nasional', 'Elsevier', 2025, 'Diverifikasi', '2026-04-09 08:16:08', '2026-04-09 08:16:08'),
	(2, 1, 'Andreas Febrian, S.Kom., M.Kom., Ph.D.', 'Penulis Tunggal', 'Implementasi Machine Learning pada Sistem Diagnostik', 'Jurnal Internasional', 'ACM', 2024, 'Draft', '2026-04-09 08:16:08', '2026-04-09 08:16:08'),
	(3, 1, 'Andreas Febrian, S.Kom., M.Kom., Ph.D.', 'Penulis Bersama', 'Keamanan Siber di Era Digital', 'Jurnal Nasional', 'Springer', 2022, 'Diajukan', '2026-04-09 08:16:08', '2026-04-09 08:16:08'),
	(4, 4, 'Elan Suherlan, M.Si.', 'Penulis Tunggal', 'Blockchain untuk Transparansi Publik', 'Konferensi Internasional', 'Elsevier', 2022, 'Diverifikasi', '2026-04-09 08:16:08', '2026-04-09 08:16:08'),
	(5, 6, 'Dr. Ummi Azizah Rachmawati, S.Kom., M.Kom.', 'Penulis Kedua', 'Pengembangan Aplikasi Mobile Berbasis Flutter', 'Jurnal Nasional', 'Springer', 2021, 'Diajukan', '2026-04-09 08:16:08', '2026-04-09 08:16:08'),
	(6, 5, 'Chandra Prasetyo Utomo, M.S.', 'Penulis Kedua', 'Perbandingan Framework Web: Laravel vs CodeIgniter', 'Konferensi Internasional', 'IEEE', 2022, 'Diajukan', '2026-04-09 08:16:08', '2026-04-09 08:16:08'),
	(7, 6, 'Dr. Ummi Azizah Rachmawati, S.Kom., M.Kom.', 'Penulis Kedua', 'Internet of Things dalam Smart City', 'Jurnal Nasional', 'Elsevier', 2025, 'Draft', '2026-04-09 08:16:08', '2026-04-09 08:16:08'),
	(8, 1, 'Andreas Febrian, S.Kom., M.Kom., Ph.D.', 'Penulis Bersama', 'Kecerdasan Buatan untuk Deteksi Penyakit', 'Jurnal Internasional', 'ACM', 2023, 'Draft', '2026-04-09 08:16:08', '2026-04-09 08:16:08'),
	(9, 1, 'Andreas Febrian, S.Kom., M.Kom., Ph.D.', 'Penulis Kedua', 'Sistem Rekomendasi pada E-Commerce', 'Jurnal Internasional', 'IEEE', 2025, 'Diajukan', '2026-04-09 08:16:08', '2026-04-09 08:16:08'),
	(10, 3, 'Mubarik Ahmad, Dr., M.Kom.', 'Penulis Tunggal', 'Optimasi Query SQL pada Big Database', 'Konferensi Nasional', 'ACM', 2025, 'Draft', '2026-04-09 08:16:08', '2026-04-09 08:16:08'),
	(11, 6, 'Dr. Ummi Azizah Rachmawati, S.Kom., M.Kom.', 'Penulis Kedua', 'Deteksi Kecurangan Menggunakan Data Mining', 'Konferensi Internasional', 'IEEE', 2024, 'Draft', '2026-04-09 08:16:08', '2026-04-09 08:16:08'),
	(12, 2, 'Herika Hayurani, M.Kom.', 'Penulis Bersama', 'Cloud Computing untuk Pendidikan', 'Konferensi Nasional', 'Elsevier', 2025, 'Diajukan', '2026-04-09 08:16:08', '2026-04-09 08:16:08'),
	(13, 2, 'Herika Hayurani, M.Kom.', 'Penulis Kedua', 'Pemanfaatan Teknologi AR dalam Pembelajaran', 'Jurnal Nasional', 'Elsevier', 2024, 'Diajukan', '2026-04-09 08:16:08', '2026-04-09 08:16:08'),
	(14, 1, 'Andreas Febrian, S.Kom., M.Kom., Ph.D.', 'Penulis Bersama', 'Analisis Sentimen di Media Sosial', 'Jurnal Internasional', 'Elsevier', 2023, 'Diverifikasi', '2026-04-09 08:16:08', '2026-04-09 08:16:08'),
	(15, 6, 'Dr. Ummi Azizah Rachmawati, S.Kom., M.Kom.', 'Penulis Kedua', 'Studi Kasus UI/UX pada Aplikasi Kesehatan', 'Konferensi Nasional', 'IEEE', 2022, 'Diajukan', '2026-04-09 08:16:08', '2026-04-09 08:16:08');

-- Dumping structure for table rekognisi_dosen.rekognisi
CREATE TABLE IF NOT EXISTS `rekognisi` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `dosen_id` bigint unsigned NOT NULL,
  `nama_dosen` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `bentuk_rekognisi` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tahun` int NOT NULL,
  `penyelenggara` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tingkat` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `rekognisi_dosen_id_foreign` (`dosen_id`),
  CONSTRAINT `rekognisi_dosen_id_foreign` FOREIGN KEY (`dosen_id`) REFERENCES `dosen` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table rekognisi_dosen.rekognisi: ~18 rows (approximately)
INSERT INTO `rekognisi` (`id`, `dosen_id`, `nama_dosen`, `bentuk_rekognisi`, `tahun`, `penyelenggara`, `tingkat`, `status`, `created_at`, `updated_at`) VALUES
	(2, 3, 'Mubarik Ahmad, Dr., M.Kom.', 'Reviewer Jurnal', 2023, 'ACM', 'Wilayah', 'Diajukan', '2026-04-09 08:16:09', '2026-04-09 08:16:09'),
	(3, 4, 'Elan Suherlan, M.Si.', 'Anggota Tim Pengembang', 2023, 'ACM', 'Internasional', 'Diverifikasi', '2026-04-09 08:16:09', '2026-04-09 08:16:09'),
	(4, 1, 'Andreas Febrian, S.Kom., M.Kom., Ph.D.', 'Juri Kompetisi IT', 2024, 'Kemenristek', 'Wilayah', 'Diverifikasi', '2026-04-09 08:16:09', '2026-04-09 08:16:09'),
	(5, 3, 'Mubarik Ahmad, Dr., M.Kom.', 'Ketua Panitia Workshop', 2024, 'APTIKOM', 'Internasional', 'Draft', '2026-04-09 08:16:09', '2026-04-09 08:16:09'),
	(6, 4, 'Elan Suherlan, M.Si.', 'Juri Kompetisi IT', 2021, 'APTIKOM', 'Nasional', 'Draft', '2026-04-09 08:16:09', '2026-04-09 08:16:09'),
	(7, 7, 'Ahmad Sabiq, M.Kom.', 'Pemakalah Konferensi', 2022, 'Kemenristek', 'Wilayah', 'Diverifikasi', '2026-04-09 08:16:09', '2026-04-09 08:16:09'),
	(8, 7, 'Ahmad Sabiq, M.Kom.', 'Pembicara Seminar', 2023, 'Universitas Indonesia', 'Wilayah', 'Diajukan', '2026-04-09 08:16:09', '2026-04-09 08:16:09'),
	(9, 3, 'Mubarik Ahmad, Dr., M.Kom.', 'Anggota Tim Pengembang', 2022, 'Kemenristek', 'Nasional', 'Diajukan', '2026-04-09 08:16:09', '2026-04-09 08:16:09'),
	(10, 7, 'Ahmad Sabiq, M.Kom.', 'Pembicara Seminar', 2022, 'Kemenristek', 'Wilayah', 'Diajukan', '2026-04-09 08:16:09', '2026-04-09 08:16:09'),
	(11, 6, 'Dr. Ummi Azizah Rachmawati, S.Kom., M.Kom.', 'Pemakalah Konferensi', 2021, 'Kominfo', 'Nasional', 'Diverifikasi', '2026-04-09 08:16:09', '2026-04-09 08:16:09'),
	(12, 4, 'Elan Suherlan, M.Si.', 'Reviewer Jurnal', 2021, 'Universitas Indonesia', 'Wilayah', 'Draft', '2026-04-09 08:16:09', '2026-04-09 08:16:09'),
	(13, 1, 'Andreas Febrian, S.Kom., M.Kom., Ph.D.', 'Pemakalah Konferensi', 2022, 'ACM', 'Nasional', 'Draft', '2026-04-09 08:16:09', '2026-04-09 08:16:09'),
	(14, 3, 'Mubarik Ahmad, Dr., M.Kom.', 'Pembicara Seminar', 2022, 'Kominfo', 'Internasional', 'Diajukan', '2026-04-09 08:16:09', '2026-04-09 08:16:09'),
	(15, 6, 'Dr. Ummi Azizah Rachmawati, S.Kom., M.Kom.', 'Ketua Panitia Workshop', 2021, 'Kemenristek', 'Nasional', 'Diajukan', '2026-04-09 08:16:09', '2026-04-09 08:16:09'),
	(18, 8, 'Haikal Kamil', 'test', 2025, 'test', 'test', 'Draft', '2026-04-09 08:44:45', '2026-04-09 08:44:45'),
	(19, 4, 'Elan Suherlan, M.Si.', 'tes', 2026, 'tes', 'tes', 'Disetujui', '2026-06-25 04:13:45', '2026-06-25 04:13:45'),
	(20, 8, 'Haikal Kamil', 'test', 2026, 'test', 'test', 'Disetujui', '2026-06-25 04:38:45', '2026-06-25 04:38:45'),
	(21, 8, 'Haikal Kamil', 'test', 2026, 'test', 'test', 'Disetujui', '2026-06-25 04:38:54', '2026-06-25 04:38:54');

-- Dumping structure for table rekognisi_dosen.sessions
CREATE TABLE IF NOT EXISTS `sessions` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table rekognisi_dosen.sessions: ~1 rows (approximately)
INSERT INTO `sessions` (`id`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity`) VALUES
	('epkNw9jo5LKSY0GesBUVDAO1UXqk6MbSUDXxHMXz', 2, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36', 'YTo0OntzOjY6Il90b2tlbiI7czo0MDoidXZ6WTZIMTd4ZzJseUNid0F5NGlOa3RvN1hOZzF0SGNoV29lMmdiZSI7czo5OiJfcHJldmlvdXMiO2E6MTp7czozOiJ1cmwiO3M6MzQ6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9rZWxvbGEtZG9zZW4iO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX1zOjUwOiJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI7aToyO30=', 1782363142);

-- Dumping structure for table rekognisi_dosen.sumber_daya
CREATE TABLE IF NOT EXISTS `sumber_daya` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `file_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_file` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tipe` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `size` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table rekognisi_dosen.sumber_daya: ~0 rows (approximately)

-- Dumping structure for table rekognisi_dosen.users
CREATE TABLE IF NOT EXISTS `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('admin','dosen') COLLATE utf8mb4_unicode_ci NOT NULL,
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table rekognisi_dosen.users: ~9 rows (approximately)
INSERT INTO `users` (`id`, `email`, `password`, `role`, `remember_token`, `created_at`, `updated_at`) VALUES
	(2, 'admin@gmail.com', '$2y$12$UM1FFT0fOellCJEQLydD..mEWd2JG44tzSpKZLqmrKk.IJZiqXpNm', 'admin', NULL, '2026-04-09 08:16:05', '2026-04-09 08:16:05'),
	(3, 'andreas.febrian@yarsi.ac.id', '$2y$12$quHF38ffduPCteGS/Czdy.HhTN0HIm2Lfp6F5AmgCRd8X1Hxd.4/W', 'dosen', NULL, '2026-04-09 08:16:06', '2026-04-09 08:16:06'),
	(4, 'herika.hayurani@yarsi.ac.id', '$2y$12$Jzn/2ykxZHA6c2kEDIdo1OzrjNbgJjpaq0VKkMR36Ys5y8rpKqy3y', 'dosen', NULL, '2026-04-09 08:16:06', '2026-04-09 08:16:06'),
	(5, 'mubarik.ahmad@yarsi.ac.id', '$2y$12$qz6.yiRqHZyzvVhIKjL93e/8uOoYj6lzmkV3l77sMpNIyuwmPm59O', 'dosen', NULL, '2026-04-09 08:16:06', '2026-04-09 08:16:06'),
	(6, 'elan.suherlan@yarsi.ac.id', '$2y$12$/q6q0OHk3u.JYPdqPRz0QelmODVyWvUxaMbmiw.SLiZ04.oXpDLju', 'dosen', NULL, '2026-04-09 08:16:06', '2026-04-09 08:16:06'),
	(7, 'chandra.prasetyo@yarsi.ac.id', '$2y$12$e6ysEt482zpAuRp51Ev.1uOdOVRzjypK.cRJzqtqpPUQ7oKt7gLKe', 'dosen', NULL, '2026-04-09 08:16:07', '2026-04-09 08:16:07'),
	(8, 'ummi.azizah@yarsi.ac.id', '$2y$12$IZEx.V/zfPvKKmwHV8O4R.Y5ETtMUJC0dOhCWOIn6xgIOZKqRzBSy', 'dosen', NULL, '2026-04-09 08:16:07', '2026-04-09 08:16:07'),
	(9, 'ahmad.sabiq@yarsi.ac.id', '$2y$12$DuJIUb1mzE84sK7eX3jLE.Zd78x9HYurF2IuNz3mZVcWkHO/5fiw6', 'dosen', NULL, '2026-04-09 08:16:07', '2026-04-09 08:16:07'),
	(10, 'icangkamil28@gmail.com', '$2y$12$nHPtef47F.YwsVtm0CCUqeT1rvul3O6J7aczRCC36GZS43zs5Vsk.', 'dosen', NULL, '2026-04-09 08:17:20', '2026-04-09 08:17:20');

-- Dumping structure for table rekognisi_dosen.visi
CREATE TABLE IF NOT EXISTS `visi` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `deskripsi` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table rekognisi_dosen.visi: ~0 rows (approximately)

/*!40103 SET TIME_ZONE=IFNULL(@OLD_TIME_ZONE, 'system') */;
/*!40101 SET SQL_MODE=IFNULL(@OLD_SQL_MODE, '') */;
/*!40014 SET FOREIGN_KEY_CHECKS=IFNULL(@OLD_FOREIGN_KEY_CHECKS, 1) */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40111 SET SQL_NOTES=IFNULL(@OLD_SQL_NOTES, 1) */;

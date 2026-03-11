-- Edubook AI Database Schema + Initial Data
-- Platform pembelajaran berbasis AI untuk siswa SD kelas 1-6 di Indonesia

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+07:00";

CREATE DATABASE IF NOT EXISTS `edobook_ai` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `edobook_ai`;

-- --------------------------------------------------------
-- Tabel users
-- --------------------------------------------------------
DROP TABLE IF EXISTS `referral`;
DROP TABLE IF EXISTS `chat_log`;
DROP TABLE IF EXISTS `transactions`;
DROP TABLE IF EXISTS `device_log`;
DROP TABLE IF EXISTS `ai_cost_log`;
DROP TABLE IF EXISTS `promo`;
DROP TABLE IF EXISTS `settings`;
DROP TABLE IF EXISTS `users`;

CREATE TABLE `users` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `nama` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `no_wa` VARCHAR(20) DEFAULT NULL,
  `foto_profil` VARCHAR(255) DEFAULT NULL,
  `level_kelas` VARCHAR(20) DEFAULT NULL,
  `role` ENUM('siswa','admin') DEFAULT 'siswa',
  `saldo_komisi` DECIMAL(12,2) DEFAULT 0.00,
  `paket` ENUM('free','basic','premium','ultimate') DEFAULT 'free',
  `sisa_kuota` INT DEFAULT 50,
  `kuota_total` INT DEFAULT 50,
  `tanggal_reset` DATE DEFAULT NULL,
  `demo_active` TINYINT DEFAULT 1,
  `demo_expired_at` DATETIME DEFAULT NULL,
  `referral_code` VARCHAR(20) DEFAULT NULL,
  `referred_by` INT DEFAULT NULL,
  `status` ENUM('active','suspended','banned') DEFAULT 'active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `referral_code` (`referral_code`),
  KEY `referred_by` (`referred_by`),
  CONSTRAINT `fk_users_referred_by` FOREIGN KEY (`referred_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Tabel chat_log
-- --------------------------------------------------------
CREATE TABLE `chat_log` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `user_id` INT NOT NULL,
  `pertanyaan` TEXT NOT NULL,
  `jawaban` TEXT NOT NULL,
  `model_used` VARCHAR(50) DEFAULT 'retrieval',
  `token_used` INT DEFAULT 0,
  `tgl` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY `user_id` (`user_id`),
  CONSTRAINT `fk_chat_log_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Tabel transactions
-- --------------------------------------------------------
CREATE TABLE `transactions` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `user_id` INT NOT NULL,
  `paket` ENUM('basic','premium','ultimate') NOT NULL,
  `harga` DECIMAL(12,2) NOT NULL,
  `metode_pembayaran` ENUM('transfer','ewallet','komisi') DEFAULT 'transfer',
  `status` ENUM('pending','paid','failed','refunded') DEFAULT 'pending',
  `bukti_bayar` VARCHAR(255) DEFAULT NULL,
  `alasan_tolak` TEXT DEFAULT NULL,
  `batas_waktu` DATETIME DEFAULT NULL,
  `tgl_transaksi` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY `user_id` (`user_id`),
  CONSTRAINT `fk_transactions_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Tabel referral
-- --------------------------------------------------------
CREATE TABLE `referral` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `user_id` INT NOT NULL,
  `referral_code` VARCHAR(20) NOT NULL,
  `referred_user_id` INT NOT NULL,
  `komisi` DECIMAL(12,2) DEFAULT 0.00,
  `status` ENUM('pending','paid','cancelled') DEFAULT 'pending',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY `user_id` (`user_id`),
  KEY `referred_user_id` (`referred_user_id`),
  CONSTRAINT `fk_referral_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_referral_referred` FOREIGN KEY (`referred_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Tabel settings
-- --------------------------------------------------------
CREATE TABLE `settings` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `setting_key` VARCHAR(100) NOT NULL,
  `setting_value` TEXT NOT NULL,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `setting_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Tabel device_log
-- --------------------------------------------------------
CREATE TABLE `device_log` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `user_id` INT NOT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `browser` VARCHAR(255) DEFAULT NULL,
  `os` VARCHAR(100) DEFAULT NULL,
  `fingerprint` VARCHAR(255) DEFAULT NULL,
  `tgl_login` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY `user_id` (`user_id`),
  CONSTRAINT `fk_device_log_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Tabel promo
-- --------------------------------------------------------
CREATE TABLE `promo` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `nama_promo` VARCHAR(150) NOT NULL,
  `tipe_diskon` ENUM('persen','nominal','bonus_kuota') NOT NULL,
  `nilai_diskon` DECIMAL(12,2) DEFAULT 0.00,
  `bonus_kuota` INT DEFAULT 0,
  `paket` ENUM('all','basic','premium','ultimate') DEFAULT 'all',
  `tanggal_mulai` DATE NOT NULL,
  `tanggal_akhir` DATE NOT NULL,
  `is_active` TINYINT DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Tabel ai_cost_log
-- --------------------------------------------------------
CREATE TABLE `ai_cost_log` (
  `id` INT PRIMARY KEY AUTO_INCREMENT,
  `tanggal` DATE NOT NULL,
  `total_queries` INT DEFAULT 0,
  `total_tokens` INT DEFAULT 0,
  `estimated_cost` DECIMAL(12,4) DEFAULT 0.0000,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Data Awal: Settings
-- --------------------------------------------------------
INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
('kuota_basic', '1000'),
('kuota_premium', '2000'),
('kuota_ultimate', '3000'),
('harga_basic', '50000'),
('harga_premium', '100000'),
('harga_ultimate', '150000'),
('komisi_persen', '10'),
('demo_kuota', '50'),
('demo_durasi_hari', '3');

-- --------------------------------------------------------
-- Data Awal: Admin User
-- password: admin123 (hashed)
-- --------------------------------------------------------
INSERT INTO `users` (`nama`, `email`, `password`, `role`, `paket`, `sisa_kuota`, `kuota_total`, `referral_code`, `status`) VALUES
('Admin Edubook', 'admin@edubookai.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'ultimate', 99999, 99999, 'ADMIN001', 'active');

-- --------------------------------------------------------
-- Data Awal: Promo contoh
-- --------------------------------------------------------
INSERT INTO `promo` (`nama_promo`, `tipe_diskon`, `nilai_diskon`, `bonus_kuota`, `paket`, `tanggal_mulai`, `tanggal_akhir`, `is_active`) VALUES
('Promo Awal Semester', 'persen', 20.00, 0, 'all', '2026-01-01', '2026-06-30', 1),
('Bonus Kuota Premium', 'bonus_kuota', 0.00, 500, 'premium', '2026-01-01', '2026-12-31', 1);

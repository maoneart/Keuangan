-- ============================================================
-- DATABASE PENCATATAN KEUANGAN MOBILE MULTI-USER (PHP NATIVE)
-- Siap diimport langsung di phpMyAdmin
-- ============================================================

CREATE DATABASE IF NOT EXISTS `db_keuangan` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `db_keuangan`;

-- --------------------------------------------------------
-- Struktur Tabel `users`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `setoran_tabungan`;
DROP TABLE IF EXISTS `tabungan`;
DROP TABLE IF EXISTS `pembayaran_hutang`;
DROP TABLE IF EXISTS `hutang`;
DROP TABLE IF EXISTS `transaksi`;
DROP TABLE IF EXISTS `kategori`;
DROP TABLE IF EXISTS `users`;

CREATE TABLE `users` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `nama` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `foto_profil` VARCHAR(255) DEFAULT 'default.png',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- User Demo Default (email: user@demo.com, password: 123456)
INSERT INTO `users` (`id`, `nama`, `email`, `password`) VALUES
(1, 'Pengguna Demo', 'user@demo.com', '$2y$10$wT0lYl8fRkWg5P8kK0.Q5.qFj8z6sXg0N/wM0Vb0s5Z6Z6Z6Z6Z6Z');

-- --------------------------------------------------------
-- Struktur Tabel `kategori`
-- --------------------------------------------------------

CREATE TABLE `kategori` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `id_user` INT(11) DEFAULT NULL,
  `nama_kategori` VARCHAR(100) NOT NULL,
  `tipe` ENUM('pemasukan', 'pengeluaran') NOT NULL,
  `ikon` VARCHAR(50) DEFAULT 'bi-bookmark',
  `warna` VARCHAR(20) DEFAULT '#0047cc',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Data Seeder Default `kategori` (General / Global for all users)
INSERT INTO `kategori` (`id`, `id_user`, `nama_kategori`, `tipe`, `ikon`, `warna`) VALUES
(1, NULL, 'Gaji & Upah', 'pemasukan', 'bi-wallet2', '#059669'),
(2, NULL, 'Usaha & Sampingan', 'pemasukan', 'bi-briefcase', '#0d9488'),
(3, NULL, 'Investasi & Tabungan', 'pemasukan', 'bi-piggy-bank', '#2563eb'),
(4, NULL, 'Bonus & Hadiah', 'pemasukan', 'bi-gift', '#7c3aed'),
(5, NULL, 'Makanan & Minuman', 'pengeluaran', 'bi-cup-hot', '#e11d48'),
(6, NULL, 'Belanja Harian', 'pengeluaran', 'bi-cart3', '#d97706'),
(7, NULL, 'Transportasi', 'pengeluaran', 'bi-fuel-pump', '#eab308'),
(8, NULL, 'Tagihan & Listrik', 'pengeluaran', 'bi-lightning-charge', '#ec4899'),
(9, NULL, 'Hiburan & Liburan', 'pengeluaran', 'bi-controller', '#a855f7'),
(10, NULL, 'Kesehatan & Medis', 'pengeluaran', 'bi-heart-pulse', '#14b8a6'),
(11, NULL, 'Pendidikan', 'pengeluaran', 'bi-journal-bookmark', '#4f46e5'),
(12, NULL, 'Tabungan & Impian', 'pengeluaran', 'bi-piggy-bank-fill', '#059669'),
(13, NULL, 'Lain-lain', 'pengeluaran', 'bi-three-dots', '#475569');

-- --------------------------------------------------------
-- Struktur Tabel `transaksi`
-- --------------------------------------------------------

CREATE TABLE `transaksi` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `id_user` INT(11) NOT NULL,
  `tanggal` DATE NOT NULL,
  `tipe` ENUM('pemasukan', 'pengeluaran') NOT NULL,
  `id_kategori` INT(11) NOT NULL,
  `jumlah` DECIMAL(15,2) NOT NULL,
  `keterangan` TEXT DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_transaksi_user` (`id_user`),
  KEY `fk_transaksi_kategori` (`id_kategori`),
  CONSTRAINT `fk_transaksi_user` FOREIGN KEY (`id_user`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_transaksi_kategori` FOREIGN KEY (`id_kategori`) REFERENCES `kategori` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Struktur Tabel `hutang`
-- --------------------------------------------------------

CREATE TABLE `hutang` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `id_user` INT(11) NOT NULL,
  `nama_penghutang` VARCHAR(100) NOT NULL,
  `tipe` ENUM('hutang', 'piutang') NOT NULL DEFAULT 'hutang',
  `kategori_hutang` VARCHAR(50) DEFAULT 'Perorangan / Teman',
  `total_hutang` DECIMAL(15,2) NOT NULL,
  `sisa_hutang` DECIMAL(15,2) NOT NULL,
  `status` ENUM('belum_lunas', 'lunas') NOT NULL DEFAULT 'belum_lunas',
  `tanggal_pinjam` DATE NOT NULL,
  `tenggat_waktu` DATE DEFAULT NULL,
  `tenor_bulan` INT(11) DEFAULT 0,
  `jatuh_tempo_hari` INT(11) DEFAULT 0,
  `cicilan_per_bulan` DECIMAL(15,2) DEFAULT 0.00,
  `keterangan` TEXT DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_hutang_user` (`id_user`),
  CONSTRAINT `fk_hutang_user` FOREIGN KEY (`id_user`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Struktur Tabel `pembayaran_hutang`
-- --------------------------------------------------------

CREATE TABLE `pembayaran_hutang` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `id_hutang` INT(11) NOT NULL,
  `tanggal_bayar` DATE NOT NULL,
  `jumlah_bayar` DECIMAL(15,2) NOT NULL,
  `keterangan` TEXT DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_pembayaran_hutang` (`id_hutang`),
  CONSTRAINT `fk_pembayaran_hutang` FOREIGN KEY (`id_hutang`) REFERENCES `hutang` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Struktur Tabel `tabungan`
-- --------------------------------------------------------

CREATE TABLE `tabungan` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `id_user` INT(11) NOT NULL,
  `nama_tabungan` VARCHAR(100) NOT NULL,
  `target_jumlah` DECIMAL(15,2) NOT NULL,
  `saldo_terkumpul` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `tenggat_waktu` DATE DEFAULT NULL,
  `status` ENUM('berlangsung', 'tercapai') NOT NULL DEFAULT 'berlangsung',
  `keterangan` TEXT DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_tabungan_user` (`id_user`),
  CONSTRAINT `fk_tabungan_user` FOREIGN KEY (`id_user`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Struktur Tabel `setoran_tabungan`
-- --------------------------------------------------------

CREATE TABLE `setoran_tabungan` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `id_tabungan` INT(11) NOT NULL,
  `tanggal_setor` DATE NOT NULL,
  `jumlah_setor` DECIMAL(15,2) NOT NULL,
  `keterangan` TEXT DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_setoran_tabungan` (`id_tabungan`),
  CONSTRAINT `fk_setoran_tabungan` FOREIGN KEY (`id_tabungan`) REFERENCES `tabungan` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Struktur Tabel `app_settings` (Penyimpanan API Key & Konfigurasi Lokal)
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `app_settings` (
  `key_name` VARCHAR(50) NOT NULL PRIMARY KEY,
  `key_value` TEXT NOT NULL,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

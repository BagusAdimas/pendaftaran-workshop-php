-- ============================================
-- Database: db_pendaftaran
-- Studi kasus: Pendaftaran Workshop dengan
-- konfirmasi otomatis melalui email
-- ============================================

CREATE DATABASE IF NOT EXISTS db_pendaftaran;
USE db_pendaftaran;

CREATE TABLE IF NOT EXISTS pendaftar (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    nama_lengkap    VARCHAR(100) NOT NULL,
    email           VARCHAR(100) NOT NULL,
    no_hp           VARCHAR(20)  NOT NULL,
    asal_instansi   VARCHAR(100) DEFAULT NULL,
    status_email    ENUM('terkirim', 'gagal') DEFAULT 'gagal',
    tanggal_daftar  DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

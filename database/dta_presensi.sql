-- Database DTA Presensi
-- Import file ini melalui phpMyAdmin

-- Hapus database jika sudah ada
DROP DATABASE IF EXISTS dta_presensi;

-- Buat database
CREATE DATABASE IF NOT EXISTS dta_presensi;
USE dta_presensi;

-- ============================================
-- TABEL USERS (Guru/Petugas)
-- ============================================
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    nama VARCHAR(100) NOT NULL,
    role ENUM('admin', 'petugas') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================
-- TABEL SISWA
-- ============================================
CREATE TABLE siswa (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nis VARCHAR(20) NOT NULL UNIQUE,
    nama VARCHAR(100) NOT NULL,
    jenis_kelamin ENUM('Laki-laki', 'Perempuan') NOT NULL,
    tempat_lahir VARCHAR(100),
    tanggal_lahir DATE,
    kelas VARCHAR(10) NOT NULL,
    alamat TEXT,
    nama_orang_tua VARCHAR(100),
    no_hp_orang_tua VARCHAR(15),
    qr_code VARCHAR(100),
    status ENUM('aktif', 'nonaktif') DEFAULT 'aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================
-- TABEL PRESENSI
-- ============================================
CREATE TABLE presensi (
    id INT PRIMARY KEY AUTO_INCREMENT,
    siswa_id INT NOT NULL,
    tanggal DATE NOT NULL,
    jam_masuk TIME NOT NULL,
    sesi ENUM('Pagi', 'Sore', 'Malam') DEFAULT NULL,
    status ENUM('Hadir', 'Izin', 'Sakit', 'Alpa') DEFAULT 'Hadir',
    metode ENUM('QR Scan', 'Manual') DEFAULT 'QR Scan',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (siswa_id) REFERENCES siswa(id) ON DELETE CASCADE,
    UNIQUE KEY unique_siswa_tanggal (siswa_id, tanggal)
) ENGINE=InnoDB;

-- ============================================
-- PENGATURAN JADWAL PRESENSI
-- ============================================
CREATE TABLE pengaturan_presensi (
    id TINYINT PRIMARY KEY,
    pelacakan_waktu_aktif TINYINT(1) NOT NULL DEFAULT 0,
    toleransi_menit TINYINT UNSIGNED NOT NULL DEFAULT 5,
    jam_pagi TIME NOT NULL DEFAULT '07:00:00',
    jam_sore TIME NOT NULL DEFAULT '15:00:00',
    jam_malam TIME NOT NULL DEFAULT '18:30:00',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO pengaturan_presensi (id) VALUES (1);

-- ============================================
-- TABUNGAN QURBAN DAN AKUN VIEWER ORANG TUA
-- ============================================
CREATE TABLE akun_orang_tua (
    id INT PRIMARY KEY AUTO_INCREMENT,
    siswa_id INT NOT NULL UNIQUE,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    aktif TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (siswa_id) REFERENCES siswa(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE tabungan_qurban (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    siswa_id INT NOT NULL,
    tanggal DATE NOT NULL,
    nominal DECIMAL(12,2) NOT NULL,
    catatan VARCHAR(255) DEFAULT NULL,
    created_by INT DEFAULT NULL,
    updated_by INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_tabungan_tanggal (tanggal),
    INDEX idx_tabungan_siswa_tanggal (siswa_id, tanggal),
    FOREIGN KEY (siswa_id) REFERENCES siswa(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================
-- DATABASE KELOMPOK DAN AKUN ORANG TUA
-- ============================================
CREATE TABLE kelompok_kk (
    id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    status ENUM('aktif', 'pindah', 'sambung') NOT NULL DEFAULT 'aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE kelompok_orang_tua (
    id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    kk_id BIGINT UNSIGNED NOT NULL UNIQUE,
    nama VARCHAR(150) NOT NULL DEFAULT '',
    tanggal_lahir DATE DEFAULT NULL,
    alamat VARCHAR(1000) DEFAULT NULL,
    pekerjaan VARCHAR(150) DEFAULT NULL,
    no_wa VARCHAR(30) DEFAULT NULL,
    status ENUM('aktif', 'pindah', 'sambung') NOT NULL DEFAULT 'aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (kk_id) REFERENCES kelompok_kk(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE kelompok_anak (
    id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    kk_id BIGINT UNSIGNED NOT NULL,
    nama VARCHAR(150) NOT NULL,
    tanggal_lahir DATE NOT NULL,
    kelas_sekolah VARCHAR(100) NOT NULL,
    kelas_pengajian VARCHAR(50) NOT NULL,
    jenis_kelamin ENUM('Laki-laki', 'Perempuan') NOT NULL,
    status ENUM('aktif', 'pindah', 'sambung') NOT NULL DEFAULT 'aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_kelompok_anak_kk (kk_id),
    FOREIGN KEY (kk_id) REFERENCES kelompok_kk(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE akun_kelompok_orang_tua (
    id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    kk_id BIGINT UNSIGNED NOT NULL UNIQUE,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    aktif TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (kk_id) REFERENCES kelompok_kk(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================
-- INSERT DATA ADMIN DEFAULT
-- ============================================
-- PENTING: Jalankan setup.php untuk mengatur password admin
-- Buka browser: http://localhost/presensi/setup.php
-- Password default akan di-hash menggunakan password_hash() di setup.php
INSERT INTO users (username, password, nama, role) VALUES 
('admin', 'PLACEHOLDER_PASSWORD', 'Administrator', 'admin');

-- ============================================
-- INSERT DATA SISWA SAMPLE (5 siswa)
-- ============================================
INSERT INTO siswa (nis, nama, jenis_kelamin, tempat_lahir, tanggal_lahir, kelas, alamat, nama_orang_tua, no_hp_orang_tua, qr_code, status) VALUES 
('DTA-2026-0001', 'Ahmad Fauzan', 'Laki-laki', 'Jakarta', '2015-05-15', '1A', 'Jl. Merdeka No. 123', 'Haji Fauzan', '081234567890', 'DTA-2026-0001', 'aktif'),
('DTA-2026-0002', 'Aisyah Putri', 'Perempuan', 'Bandung', '2015-08-22', '1A', 'Jl. Sudirman No. 456', 'Ibu Putri', '081234567891', 'DTA-2026-0002', 'aktif'),
('DTA-2026-0003', 'Muhammad Rizky', 'Laki-laki', 'Jakarta', '2014-12-10', '2A', 'Jl. Ahmad Yani No. 789', 'Pak Rizky', '081234567892', 'DTA-2026-0003', 'aktif'),
('DTA-2026-0004', 'Siti Aulia', 'Perempuan', 'Tangerang', '2014-03-18', '2A', 'Jl. Gatot Subroto No. 321', 'Bu Aulia', '081234567893', 'DTA-2026-0004', 'aktif'),
('DTA-2026-0005', 'Abdul Rahman', 'Laki-laki', 'Depok', '2013-09-25', '3A', 'Jl. Diponegoro No. 654', 'Pak Rahman', '081234567894', 'DTA-2026-0005', 'aktif');

-- ============================================
-- VERIFIKASI TABEL
-- ============================================
-- Tampilkan struktur tabel
SHOW TABLES;

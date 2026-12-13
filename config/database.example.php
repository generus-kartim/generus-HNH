<?php
/**
 * File: config/database.php
 * Deskripsi: Koneksi database MySQL menggunakan PDO
 *
 * Cara penggunaan:
 * 1. Salin file ini menjadi config/database.php
 * 2. Sesuaikan nilai DB_HOST, DB_USER, DB_PASS, dan DB_NAME
 */

// Konfigurasi Database
define('DB_HOST', 'localhost');      // Hostname
define('DB_USER', 'root');           // Username MySQL
define('DB_PASS', '');               // Password MySQL
define('DB_NAME', 'dta_presensi');   // Nama database

try {
    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';

    $pdo = new PDO($dsn, DB_USER, DB_PASS);

    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die('Koneksi Database Gagal: ' . $e->getMessage());
}
?>

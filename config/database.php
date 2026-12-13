<?php
/**
 * File: config/database.php
 * Deskripsi: Koneksi database MySQL menggunakan PDO
 */

// Konfigurasi Database
define('DB_HOST', 'localhost');      // Hostname
define('DB_USER', 'root');           // Username MySQL (default XAMPP: root, Laragon: root)
define('DB_PASS', '');               // Password MySQL (default XAMPP/Laragon: kosong)
define('DB_NAME', 'dta_presensi');   // Nama database

try {
    // String koneksi (DSN)
    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    
    // Buat koneksi PDO
    $pdo = new PDO($dsn, DB_USER, DB_PASS);
    
    // Set error mode
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Set default fetch mode
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    // Jika koneksi gagal
    die('Koneksi Database Gagal: ' . $e->getMessage());
}
?>

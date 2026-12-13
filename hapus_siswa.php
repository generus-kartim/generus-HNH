<?php
/**
 * File: hapus_siswa.php
 * Deskripsi: Proses hapus siswa
 */

session_start();
require_once 'config/database.php';
require_once 'functions.php';

// Cek login
checkLogin();

// Ambil ID siswa
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    redirectWithMessage('siswa.php', 'danger', 'ID siswa tidak valid!');
}

try {
    // Cek apakah siswa ada
    $stmt = $pdo->prepare("SELECT nama FROM siswa WHERE id = :id");
    $stmt->execute([':id' => $id]);
    $siswa = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$siswa) {
        redirectWithMessage('siswa.php', 'danger', 'Siswa tidak ditemukan!');
    }

    // Hapus presensi siswa terlebih dahulu (jika ada)
    $stmt = $pdo->prepare("DELETE FROM presensi WHERE siswa_id = :id");
    $stmt->execute([':id' => $id]);

    // Hapus siswa
    $stmt = $pdo->prepare("DELETE FROM siswa WHERE id = :id");
    $stmt->execute([':id' => $id]);

    // Redirect dengan pesan sukses
    redirectWithMessage('siswa.php', 'success', 'Siswa "' . sanitize($siswa['nama']) . '" berhasil dihapus!');

} catch (PDOException $e) {
    redirectWithMessage('siswa.php', 'danger', 'Gagal menghapus siswa: ' . $e->getMessage());
}
?>

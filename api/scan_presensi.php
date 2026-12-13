<?php
/**
 * File: api/scan_presensi.php
 * Deskripsi: API untuk memproses hasil scan QR Code
 * Method: POST
 * Input JSON: { "qr_code": "DTA-2026-0001" }
 */

// Set header JSON
header('Content-Type: application/json');

session_start();
require_once '../config/database.php';
require_once '../functions.php';

// Cek login
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Tidak diizinkan. Silakan login terlebih dahulu.'
    ]);
    exit();
}

// Cek method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Method tidak diizinkan'
    ]);
    exit();
}

// Set timezone
date_default_timezone_set('Asia/Jakarta');

// Ambil data JSON
$input = file_get_contents('php://input');
$data = json_decode($input, true);

// Validasi input
if (!isset($data['qr_code']) || empty($data['qr_code'])) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'QR Code tidak ditemukan'
    ]);
    exit();
}

$qr_code = trim($data['qr_code']);
$sesi = isset($data['sesi']) ? trim($data['sesi']) : '';
if (!in_array($sesi, ['Pagi', 'Sore', 'Malam'], true)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Sesi presensi harus dipilih (Pagi, Sore, atau Malam).'
    ]);
    exit();
}

try {
    // Cari siswa berdasarkan QR Code
    $siswa = getSiswaByQR($pdo, $qr_code);

    if (!$siswa) {
        // Siswa tidak ditemukan
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Siswa tidak ditemukan',
            'qr_code' => $qr_code
        ]);
        exit();
    }

    // Cek apakah sudah presensi hari ini
    $existing_presensi = checkPresensiHariIni($pdo, $siswa['id']);

    if ($existing_presensi) {
        // Sudah presensi, return dengan flag duplicate
        http_response_code(200);
        echo json_encode([
            'success' => false,
            'duplicate' => true,
            'message' => 'Siswa sudah melakukan presensi hari ini',
            'siswa' => [
                'id' => $siswa['id'],
                'nama' => $siswa['nama'],
                'nis' => $siswa['nis'],
                'kelas' => $siswa['kelas']
            ],
            'presensi' => $existing_presensi
        ]);
        exit();
    }

    // Simpan presensi
    $result = simpanPresensi($pdo, $siswa['id'], 'Hadir', 'QR Scan', $sesi);

    if ($result['success']) {
        // Presensi berhasil disimpan
        http_response_code(200);
        echo json_encode([
            'success' => true,
            'message' => 'Presensi berhasil disimpan',
            'siswa' => [
                'id' => $siswa['id'],
                'nama' => $siswa['nama'],
                'nis' => $siswa['nis'],
                'kelas' => $siswa['kelas'],
                'jenis_kelamin' => $siswa['jenis_kelamin']
            ],
            'presensi' => $result['presensi']
        ]);
        exit();
    } else {
        // Error saat menyimpan
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => $result['message'] ?? 'Gagal menyimpan presensi'
        ]);
        exit();
    }

} catch (Exception $e) {
    // Error handling
    http_response_code(500);
    error_log('API Error: ' . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Terjadi kesalahan server'
    ]);
    exit();
}

?>

<?php
/**
 * File: functions.php
 * Deskripsi: Fungsi-fungsi helper untuk sistem presensi
 */

// ============================================
// FUNGSI KEAMANAN
// ============================================

/**
 * Cek apakah user sudah login
 */
function checkLogin() {
    if (!isset($_SESSION['user_id'])) {
        header('Location: login.php');
        exit();
    }
}

/**
 * Cek role user
 */
function checkRole($required_role) {
    if ($_SESSION['role'] !== $required_role && $_SESSION['role'] !== 'admin') {
        header('Location: dashboard.php');
        exit();
    }
}

/**
 * Sanitasi output untuk mencegah XSS
 */
function sanitize($data) {
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
}

/**
 * Validasi input
 */
function validateInput($data) {
    return trim(stripslashes($data));
}

// ============================================
// FUNGSI TANGGAL DAN WAKTU
// ============================================

/**
 * Format tanggal ke bahasa Indonesia
 */
function formatDateID($date) {
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];

    $hari = [
        'Sunday' => 'Minggu',
        'Monday' => 'Senin',
        'Tuesday' => 'Selasa',
        'Wednesday' => 'Rabu',
        'Thursday' => 'Kamis',
        'Friday' => 'Jumat',
        'Saturday' => 'Sabtu'
    ];

    $d = strtotime($date);
    $day = $hari[date('l', $d)];
    $tgl = date('d', $d);
    $bln = $bulan[date('n', $d)];
    $thn = date('Y', $d);

    return "$day, $tgl $bln $thn";
}

/**
 * Format tanggal untuk display
 */
function displayDate($date) {
    return date('d-m-Y', strtotime($date));
}

/**
 * Format waktu untuk display
 */
function displayTime($time) {
    return date('H:i:s', strtotime($time));
}

/**
 * Dapatkan tanggal hari ini dalam timezone Asia/Jakarta
 */
function getTodayDate() {
    date_default_timezone_set('Asia/Jakarta');
    return date('Y-m-d');
}

/**
 * Dapatkan waktu sekarang dalam timezone Asia/Jakarta
 */
function getCurrentTime() {
    date_default_timezone_set('Asia/Jakarta');
    return date('H:i:s');
}

/**
 * Dapatkan tanggal dan waktu sekarang
 */
function getCurrentDateTime() {
    date_default_timezone_set('Asia/Jakarta');
    return date('Y-m-d H:i:s');
}

/**
 * Ambil pengaturan jadwal dan pelacakan ketepatan presensi
 */
function getPengaturanPresensi($pdo) {
    $stmt = $pdo->query("
        SELECT pelacakan_waktu_aktif, toleransi_menit, jam_pagi, jam_sore, jam_malam
        FROM pengaturan_presensi
        WHERE id = 1
    ");
    $settings = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$settings) {
        throw new RuntimeException('Pengaturan presensi belum tersedia.');
    }

    return $settings;
}

// ============================================
// FUNGSI DATABASE
// ============================================

/**
 * Ambil data siswa berdasarkan QR code
 */
function getSiswaByQR($pdo, $qr_code) {
    try {
        $stmt = $pdo->prepare("
            SELECT id, nis, nama, jenis_kelamin, tempat_lahir, 
                   tanggal_lahir, kelas, alamat, nama_orang_tua, 
                   no_hp_orang_tua, qr_code, status
            FROM siswa 
            WHERE qr_code = :qr_code AND status = 'aktif'
            LIMIT 1
        ");
        $stmt->execute([':qr_code' => $qr_code]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        return null;
    }
}

/**
 * Ambil data siswa berdasarkan ID
 */
function getSiswaByID($pdo, $siswa_id) {
    try {
        $stmt = $pdo->prepare("
            SELECT id, nis, nama, jenis_kelamin, kelas, status
            FROM siswa 
            WHERE id = :id
            LIMIT 1
        ");
        $stmt->execute([':id' => $siswa_id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        return null;
    }
}

/**
 * Ambil data siswa berdasarkan NIS
 */
function getSiswaByNIS($pdo, $nis) {
    try {
        $stmt = $pdo->prepare("
            SELECT id, nis, nama, kelas, status
            FROM siswa 
            WHERE nis = :nis
            LIMIT 1
        ");
        $stmt->execute([':nis' => $nis]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        return null;
    }
}

/**
 * Cek apakah siswa sudah presensi hari ini
 */
function checkPresensiHariIni($pdo, $siswa_id, $tanggal = null) {
    if ($tanggal === null) {
        $tanggal = getTodayDate();
    }

    try {
        $stmt = $pdo->prepare("
            SELECT id, status, jam_masuk, sesi
            FROM presensi
            WHERE siswa_id = :siswa_id AND tanggal = :tanggal
            LIMIT 1
        ");
        $stmt->execute([
            ':siswa_id' => $siswa_id,
            ':tanggal' => $tanggal
        ]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        return null;
    }
}

/**
 * Simpan presensi
 */
function simpanPresensi($pdo, $siswa_id, $status = 'Hadir', $metode = 'QR Scan', $sesi = null) {
    try {
        $tanggal = getTodayDate();
        $jam_masuk = getCurrentTime();

        // Cek apakah sudah presensi
        $existing = checkPresensiHariIni($pdo, $siswa_id, $tanggal);
        if ($existing) {
            return [
                'success' => false,
                'message' => 'Siswa sudah melakukan presensi hari ini',
                'presensi' => $existing
            ];
        }

        // Insert presensi
        $stmt = $pdo->prepare("
            INSERT INTO presensi (siswa_id, tanggal, jam_masuk, sesi, status, metode)
            VALUES (:siswa_id, :tanggal, :jam_masuk, :sesi, :status, :metode)
        ");

        $stmt->execute([
            ':siswa_id' => $siswa_id,
            ':tanggal' => $tanggal,
            ':jam_masuk' => $jam_masuk,
            ':sesi' => $sesi,
            ':status' => $status,
            ':metode' => $metode
        ]);

        return [
            'success' => true,
            'message' => 'Presensi berhasil disimpan',
            'presensi' => [
                'tanggal' => $tanggal,
                'jam_masuk' => $jam_masuk,
                'sesi' => $sesi,
                'status' => $status
            ]
        ];
    } catch (PDOException $e) {
        return [
            'success' => false,
            'message' => 'Error: ' . $e->getMessage()
        ];
    }
}

// ============================================
// FUNGSI STATISTIK
// ============================================

/**
 * Hitung total siswa aktif
 */
function getTotalSiswa($pdo) {
    try {
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM siswa WHERE status = 'aktif'");
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['total'] ?? 0;
    } catch (PDOException $e) {
        return 0;
    }
}

/**
 * Hitung siswa hadir hari ini
 */
function getHadirHariIni($pdo, $tanggal = null) {
    if ($tanggal === null) {
        $tanggal = getTodayDate();
    }

    try {
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as total 
            FROM presensi 
            WHERE tanggal = :tanggal AND status = 'Hadir'
        ");
        $stmt->execute([':tanggal' => $tanggal]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['total'] ?? 0;
    } catch (PDOException $e) {
        return 0;
    }
}

/**
 * Hitung siswa belum hadir hari ini
 */
function getBelumHadirHariIni($pdo, $tanggal = null) {
    if ($tanggal === null) {
        $tanggal = getTodayDate();
    }

    try {
        $total_siswa = getTotalSiswa($pdo);
        $hadir = getHadirHariIni($pdo, $tanggal);
        
        // Siswa yang sudah presensi (semua status)
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as total 
            FROM presensi 
            WHERE tanggal = :tanggal
        ");
        $stmt->execute([':tanggal' => $tanggal]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $sudah_presensi = $result['total'] ?? 0;

        return $total_siswa - $sudah_presensi;
    } catch (PDOException $e) {
        return 0;
    }
}

/**
 * Hitung persentase kehadiran
 */
function getPersentaseKehadiran($pdo, $tanggal = null) {
    if ($tanggal === null) {
        $tanggal = getTodayDate();
    }

    $total = getTotalSiswa($pdo);
    if ($total == 0) return 0;

    $hadir = getHadirHariIni($pdo, $tanggal);
    return round(($hadir / $total) * 100, 2);
}

// ============================================
// FUNGSI UMUM
// ============================================

/**
 * Generate response JSON
 */
function jsonResponse($success, $message, $data = []) {
    return json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data
    ]);
}

/**
 * Redirect dengan session message
 */
function redirectWithMessage($url, $type, $message) {
    $_SESSION['alert_type'] = $type;
    $_SESSION['alert_message'] = $message;
    header("Location: $url");
    exit();
}

/**
 * Ambil dan hapus session message
 */
function getAndClearMessage() {
    $message = [];
    if (isset($_SESSION['alert_message']) && isset($_SESSION['alert_type'])) {
        $message = [
            'type' => $_SESSION['alert_type'],
            'text' => $_SESSION['alert_message']
        ];
        unset($_SESSION['alert_message']);
        unset($_SESSION['alert_type']);
    }
    return $message;
}

?>

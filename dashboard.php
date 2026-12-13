<?php
/**
 * File: dashboard.php
 * Deskripsi: Dashboard utama sistem presensi
 */

session_start();
require_once 'config/database.php';
require_once 'functions.php';

// Cek login
checkLogin();

// Set timezone
date_default_timezone_set('Asia/Jakarta');

// Ambil data statistik
$total_siswa = getTotalSiswa($pdo);
$hadir_hari_ini = getHadirHariIni($pdo);
$belum_hadir = getBelumHadirHariIni($pdo);
$persentase = getPersentaseKehadiran($pdo);

// Ambil presensi terbaru
try {
    $stmt = $pdo->prepare("
        SELECT p.id, p.jam_masuk, p.status, s.nama, s.kelas
        FROM presensi p
        JOIN siswa s ON p.siswa_id = s.id
        WHERE p.tanggal = :tanggal
        ORDER BY p.jam_masuk DESC
        LIMIT 10
    ");
    $stmt->execute([':tanggal' => getTodayDate()]);
    $presensi_terbaru = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $presensi_terbaru = [];
}

// Ambil alert message jika ada
$alert = getAndClearMessage();

$base_url = '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Sistem Presensi DTA</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
    
    <style>
        .dashboard-header {
            background: linear-gradient(135deg, #2d7a4a, #1e5233);
            color: white;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .dashboard-header h2 {
            margin: 0;
            font-weight: bold;
            font-size: 24px;
        }

        .dashboard-header p {
            margin: 0;
            font-size: 14px;
            opacity: 0.9;
        }

        .welcome-text {
            font-size: 14px;
            opacity: 0.95;
        }

        .stat-row {
            margin-bottom: 20px;
        }

        .scan-button-container {
            margin: 20px 0;
        }

        .btn-scan-large {
            background: linear-gradient(135deg, #2d7a4a, #1e5233);
            color: white;
            border: none;
            padding: 20px 40px;
            font-size: 18px;
            font-weight: bold;
            border-radius: 8px;
            width: 100%;
            transition: all 0.3s ease;
            box-shadow: 0 4px 12px rgba(45, 122, 74, 0.3);
        }

        .btn-scan-large:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 16px rgba(45, 122, 74, 0.4);
            color: white;
        }

        .btn-scan-large:active {
            transform: translateY(-1px);
        }

        .btn-scan-large i {
            margin-right: 10px;
        }

        .recent-attendance {
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }

        .recent-attendance-header {
            background: linear-gradient(135deg, #2d7a4a, #1e5233);
            color: white;
            padding: 15px;
            font-weight: bold;
        }

        .attendance-list {
            max-height: 400px;
            overflow-y: auto;
        }

        .attendance-item {
            padding: 12px 15px;
            border-bottom: 1px solid #eee;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .attendance-item:last-child {
            border-bottom: none;
        }

        .attendance-item:hover {
            background-color: #f9f9f9;
        }

        .attendance-name {
            flex: 1;
        }

        .attendance-name strong {
            display: block;
            color: #333;
            margin-bottom: 3px;
        }

        .attendance-class {
            display: block;
            font-size: 12px;
            color: #999;
        }

        .attendance-time {
            text-align: right;
            font-size: 13px;
            color: #666;
            margin-left: 10px;
        }

        .attendance-status {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: bold;
            margin-left: 10px;
        }

        .status-hadir {
            background-color: #d4edda;
            color: #155724;
        }

        .status-izin {
            background-color: #fff3cd;
            color: #856404;
        }

        .status-sakit {
            background-color: #d1ecf1;
            color: #0c5460;
        }

        .status-alpa {
            background-color: #f8d7da;
            color: #721c24;
        }

        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #999;
        }

        .empty-state i {
            font-size: 48px;
            margin-bottom: 15px;
            opacity: 0.5;
        }

        .empty-state p {
            margin: 0;
        }
    </style>
</head>
<body>
    <div class="container-main">
        <?php include 'includes/sidebar.php'; ?>

        <div class="main-content">
            <?php include 'includes/navbar.php'; ?>

            <div class="content">
                <!-- Dashboard Header -->
                <div class="dashboard-header">
                    <h2><i class="fas fa-home"></i> Dashboard Presensi DTA</h2>
                    <p class="welcome-text">
                        Selamat datang kembali, <strong><?php echo sanitize($_SESSION['nama']); ?></strong> | 
                        <?php echo formatDateID(date('Y-m-d')); ?>
                    </p>
                </div>

                <!-- Alert Message -->
                <?php if (!empty($alert)): ?>
                    <div class="alert alert-<?php echo $alert['type']; ?> alert-dismissible fade show" role="alert">
                        <?php echo $alert['text']; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Statistik -->
                <div class="row stat-row">
                    <!-- Total Siswa -->
                    <div class="col-md-6 col-lg-3">
                        <div class="stat-card">
                            <h5>Total Siswa</h5>
                            <div class="stat-number"><?php echo $total_siswa; ?></div>
                            <small class="text-muted">Siswa Aktif</small>
                        </div>
                    </div>

                    <!-- Hadir Hari Ini -->
                    <div class="col-md-6 col-lg-3">
                        <div class="stat-card success">
                            <h5>Hadir Hari Ini</h5>
                            <div class="stat-number"><?php echo $hadir_hari_ini; ?></div>
                            <small class="text-muted">Sudah Presensi</small>
                        </div>
                    </div>

                    <!-- Belum Hadir -->
                    <div class="col-md-6 col-lg-3">
                        <div class="stat-card danger">
                            <h5>Belum Hadir</h5>
                            <div class="stat-number"><?php echo $belum_hadir; ?></div>
                            <small class="text-muted">Menunggu Presensi</small>
                        </div>
                    </div>

                    <!-- Persentase Kehadiran -->
                    <div class="col-md-6 col-lg-3">
                        <div class="stat-card info">
                            <h5>Kehadiran Hari Ini</h5>
                            <div class="stat-number"><?php echo $persentase; ?>%</div>
                            <small class="text-muted">Persentase</small>
                        </div>
                    </div>
                </div>

                <!-- Tombol Scan Presensi -->
                <div class="scan-button-container">
                    <a href="scan.php" class="btn btn-scan-large">
                        <i class="fas fa-camera"></i> SCAN PRESENSI
                    </a>
                </div>

                <!-- Presensi Terbaru -->
                <div class="row">
                    <div class="col-lg-8">
                        <div class="recent-attendance">
                            <div class="recent-attendance-header">
                                <i class="fas fa-clock"></i> Presensi Terbaru (Hari Ini)
                            </div>
                            <div class="attendance-list">
                                <?php if (!empty($presensi_terbaru)): ?>
                                    <?php foreach ($presensi_terbaru as $p): ?>
                                        <div class="attendance-item">
                                            <div class="attendance-name">
                                                <strong><?php echo sanitize($p['nama']); ?></strong>
                                                <span class="attendance-class">Kelas <?php echo sanitize($p['kelas']); ?></span>
                                            </div>
                                            <div class="attendance-time">
                                                <?php echo displayTime($p['jam_masuk']); ?>
                                            </div>
                                            <span class="attendance-status status-<?php echo strtolower(str_replace(' ', '', $p['status'])); ?>">
                                                <?php echo sanitize($p['status']); ?>
                                            </span>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="empty-state">
                                        <i class="fas fa-inbox"></i>
                                        <p>Belum ada presensi hari ini</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-4">
                        <!-- Menu Cepat -->
                        <div class="card">
                            <div class="card-header">
                                <i class="fas fa-bars"></i> Menu Cepat
                            </div>
                            <div class="card-body">
                                <a href="scan.php" class="btn btn-primary w-100 mb-2">
                                    <i class="fas fa-camera"></i> Scan QR Code
                                </a>
                                <a href="siswa.php" class="btn btn-primary w-100 mb-2">
                                    <i class="fas fa-users"></i> Data Siswa
                                </a>
                                <a href="laporan.php" class="btn btn-primary w-100 mb-2">
                                    <i class="fas fa-file-alt"></i> Laporan
                                </a>
                                <?php if ($_SESSION['role'] === 'admin'): ?>
                                    <a href="users.php" class="btn btn-primary w-100">
                                        <i class="fas fa-cog"></i> Kelola User
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Info Sistem -->
                        <div class="card mt-3">
                            <div class="card-header">
                                <i class="fas fa-info-circle"></i> Informasi Sistem
                            </div>
                            <div class="card-body" style="font-size: 13px;">
                                <p class="mb-2">
                                    <strong>Versi:</strong> 1.0<br>
                                    <strong>Role:</strong> <?php echo ucfirst($_SESSION['role']); ?><br>
                                    <strong>Timezone:</strong> Asia/Jakarta (WIB)
                                </p>
                                <hr>
                                <p class="mb-0 text-muted">
                                    Sistem Presensi DTA menggunakan teknologi QR Code untuk memudahkan pencatatan kehadiran siswa.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <?php include 'includes/footer.php'; ?>
        </div>
    </div>
</body>
</html>

<?php
/**
 * File: cetak_qr.php
 * Deskripsi: Halaman cetak QR Code semua siswa
 */

session_start();
require_once 'config/database.php';
require_once 'functions.php';

// Cek login
checkLogin();

date_default_timezone_set('Asia/Jakarta');

// Ambil filter
$filter_kelas = isset($_GET['kelas']) ? validateInput($_GET['kelas']) : '';

// Ambil data siswa
try {
    $where = "WHERE status = 'aktif'";
    if (!empty($filter_kelas)) {
        $where .= " AND kelas = :kelas";
    }

    $stmt = $pdo->prepare("
        SELECT id, nis, nama, kelas, qr_code 
        FROM siswa 
        $where
        ORDER BY kelas, nama
    ");

    if (!empty($filter_kelas)) {
        $stmt->execute([':kelas' => $filter_kelas]);
    } else {
        $stmt->execute();
    }

    $siswa_list = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get kelas list
    $stmt = $pdo->query("SELECT DISTINCT kelas FROM siswa WHERE status = 'aktif' ORDER BY kelas");
    $kelas_list = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $siswa_list = [];
    $kelas_list = [];
}

$base_url = '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak QR Code - Sistem Presensi DTA</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    
    <style>
        .page-header {
            background: linear-gradient(135deg, #2d7a4a, #1e5233);
            color: white;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .page-header h2 {
            margin: 0;
            font-weight: bold;
        }

        .filter-section {
            background: white;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .filter-row {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            align-items: flex-end;
        }

        .filter-group {
            flex: 1;
            min-width: 200px;
        }

        .filter-group label {
            font-weight: 600;
            color: #333;
            margin-bottom: 5px;
            font-size: 13px;
        }

        .filter-group select {
            border-radius: 6px;
            border: 1px solid #ddd;
            padding: 8px 12px;
            font-size: 13px;
            width: 100%;
        }

        .btn-filter, .btn-reset, .btn-back {
            padding: 8px 15px;
            font-size: 13px;
            border-radius: 6px;
            border: none;
            font-weight: 600;
            cursor: pointer;
        }

        .btn-filter {
            background: #2d7a4a;
            color: white;
        }

        .btn-filter:hover {
            background: #1e5233;
            color: white;
        }

        .btn-reset {
            background: #ddd;
            color: #333;
        }

        .btn-reset:hover {
            background: #ccc;
        }

        .btn-back {
            background: #ddd;
            color: #333;
            margin-bottom: 20px;
        }

        .btn-back:hover {
            background: #ccc;
            color: #333;
        }

        .btn-print {
            background: #2d7a4a;
            color: white;
            padding: 8px 15px;
            border-radius: 6px;
            border: none;
            font-weight: 600;
        }

        .btn-print:hover {
            background: #1e5233;
            color: white;
        }

        /* QR Code Grid */
        .qr-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }

        .qr-card {
            background: white;
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            page-break-inside: avoid;
        }

        .qr-card-header {
            background: linear-gradient(135deg, #2d7a4a, #1e5233);
            color: white;
            padding: 10px;
            margin: -20px -20px 15px -20px;
            border-radius: 8px 8px 0 0;
        }

        .qr-code-img {
            max-width: 100%;
            height: auto;
            margin: 15px 0;
            border: 1px solid #ddd;
            padding: 5px;
            background: white;
        }

        .qr-card-info {
            text-align: center;
            font-size: 13px;
        }

        .qr-card-info strong {
            display: block;
            margin-bottom: 5px;
            color: #333;
        }

        .qr-card-info .kelas {
            color: #2d7a4a;
            font-weight: bold;
            font-size: 12px;
        }

        .qr-card-info .qr-text {
            font-size: 11px;
            color: #999;
            margin-top: 8px;
        }

        .empty-state {
            text-align: center;
            padding: 40px;
            color: #999;
        }

        .empty-state i {
            font-size: 48px;
            margin-bottom: 15px;
            opacity: 0.5;
        }

        .print-info {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            color: #856404;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 20px;
            font-size: 13px;
        }

        @media print {
            .navbar, .sidebar, .filter-section, .page-header, .print-info, .btn-back, .no-print {
                display: none !important;
            }

            .qr-grid {
                gap: 30px;
            }

            .qr-card {
                box-shadow: none;
                border: 1px solid #000;
                page-break-inside: avoid;
            }

            body {
                background: white;
            }

            .content {
                padding: 0;
            }
        }

        @media (max-width: 768px) {
            .qr-grid {
                grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
                gap: 15px;
            }

            .qr-card {
                padding: 15px;
            }

            .filter-row {
                flex-direction: column;
            }

            .filter-group {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="container-main">
        <?php include 'includes/sidebar.php'; ?>

        <div class="main-content">
            <?php include 'includes/navbar.php'; ?>

            <div class="content">
                <a href="siswa.php" class="btn btn-back no-print">
                    <i class="fas fa-chevron-left"></i> Kembali
                </a>

                <!-- Page Header -->
                <div class="page-header">
                    <h2>
                        <i class="fas fa-print"></i> Cetak QR Code Siswa
                    </h2>
                </div>

                <!-- Print Info -->
                <div class="print-info no-print">
                    <i class="fas fa-info-circle"></i> 
                    <strong>Tips:</strong> Gunakan ukuran kertas A4 dengan margin 0.5cm untuk hasil optimal. 
                    Klik tombol "Cetak" atau gunakan Ctrl+P.
                </div>

                <!-- Filter Section -->
                <div class="filter-section no-print">
                    <form method="GET" action="cetak_qr.php">
                        <div class="filter-row">
                            <div class="filter-group">
                                <label for="kelas">Filter Kelas</label>
                                <select id="kelas" name="kelas">
                                    <option value="">-- Semua Kelas --</option>
                                    <?php foreach ($kelas_list as $k): ?>
                                        <option value="<?php echo sanitize($k['kelas']); ?>" 
                                            <?php echo $filter_kelas === $k['kelas'] ? 'selected' : ''; ?>>
                                            <?php echo sanitize($k['kelas']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div style="display: flex; gap: 10px;">
                                <button type="submit" class="btn-filter">
                                    <i class="fas fa-search"></i> Filter
                                </button>
                                <a href="cetak_qr.php" class="btn-reset">
                                    <i class="fas fa-redo"></i> Reset
                                </a>
                                <button type="button" class="btn-print" onclick="window.print()">
                                    <i class="fas fa-print"></i> Cetak
                                </button>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- QR Code Grid -->
                <?php if (!empty($siswa_list)): ?>
                    <div class="qr-grid">
                        <?php foreach ($siswa_list as $s): 
                            $qr_url = 'https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=' . urlencode($s['qr_code']);
                        ?>
                            <div class="qr-card">
                                <div class="qr-card-header">
                                    <i class="fas fa-school"></i> DTA AL-AWALIYAH
                                </div>
                                <img src="<?php echo htmlspecialchars($qr_url); ?>" 
                                     alt="QR Code <?php echo sanitize($s['qr_code']); ?>"
                                     class="qr-code-img">
                                <div class="qr-card-info">
                                    <strong><?php echo sanitize($s['nama']); ?></strong>
                                    <div class="kelas">Kelas <?php echo sanitize($s['kelas']); ?></div>
                                    <div class="qr-text">
                                        NIS: <?php echo sanitize($s['nis']); ?><br>
                                        QR: <?php echo sanitize($s['qr_code']); ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="print-info no-print" style="margin-top: 20px;">
                        <i class="fas fa-check-circle"></i> 
                        Total <strong><?php echo count($siswa_list); ?></strong> siswa siap dicetak
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-inbox"></i>
                        <p>Tidak ada siswa untuk dicetak</p>
                        <?php if (!empty($filter_kelas)): ?>
                            <small class="text-muted">
                                Coba ubah filter atau <a href="cetak_qr.php">lihat semua</a>
                            </small>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <?php include 'includes/footer.php'; ?>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

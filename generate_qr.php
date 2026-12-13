<?php
/**
 * File: generate_qr.php
 * Deskripsi: Halaman tampil dan cetak QR Code siswa individual
 */

session_start();
require_once 'config/database.php';
require_once 'functions.php';

// Cek login
checkLogin();

date_default_timezone_set('Asia/Jakarta');

// Ambil ID siswa
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    redirectWithMessage('siswa.php', 'danger', 'ID siswa tidak valid!');
}

// Ambil data siswa
try {
    $stmt = $pdo->prepare("SELECT id, nis, nama, kelas, qr_code FROM siswa WHERE id = :id");
    $stmt->execute([':id' => $id]);
    $siswa = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$siswa) {
        redirectWithMessage('siswa.php', 'danger', 'Siswa tidak ditemukan!');
    }
} catch (PDOException $e) {
    redirectWithMessage('siswa.php', 'danger', 'Gagal mengambil data siswa!');
}

// Generate QR Code URL menggunakan API (qrserver)
$qr_url = 'https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=' . urlencode($siswa['qr_code']);

$base_url = '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QR Code Siswa - Sistem Presensi DTA</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    
    <style>
        .qr-container {
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            max-width: 500px;
            margin: 0 auto;
        }

        .qr-header {
            background: linear-gradient(135deg, #2d7a4a, #1e5233);
            color: white;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 30px;
            text-align: center;
        }

        .qr-header h2 {
            margin: 0;
            font-weight: bold;
            font-size: 22px;
        }

        .qr-header p {
            margin: 5px 0 0 0;
            font-size: 13px;
            opacity: 0.9;
        }

        .qr-display {
            text-align: center;
            padding: 30px;
            background: #f9f9f9;
            border-radius: 8px;
            border: 2px dashed #ddd;
            margin-bottom: 30px;
        }

        .qr-display img {
            max-width: 100%;
            height: auto;
            border: 2px solid white;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }

        .student-info {
            background: white;
            padding: 20px;
            border-radius: 8px;
            border-left: 4px solid #2d7a4a;
            margin-bottom: 30px;
        }

        .info-row {
            display: flex;
            padding: 10px 0;
            border-bottom: 1px solid #eee;
        }

        .info-row:last-child {
            border-bottom: none;
        }

        .info-label {
            font-weight: 600;
            color: #2d7a4a;
            width: 100px;
        }

        .info-value {
            color: #333;
        }

        .action-buttons {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }

        .btn {
            flex: 1;
            padding: 12px 20px;
            font-weight: 600;
            border-radius: 6px;
            border: none;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .btn-print {
            background: #2d7a4a;
            color: white;
        }

        .btn-print:hover {
            background: #1e5233;
            color: white;
        }

        .btn-back {
            background: #ddd;
            color: #333;
        }

        .btn-back:hover {
            background: #ccc;
            color: #333;
        }

        .btn i {
            margin-right: 8px;
        }

        .info-note {
            background: #d1ecf1;
            border: 1px solid #bee5eb;
            color: #0c5460;
            padding: 12px;
            border-radius: 6px;
            font-size: 13px;
            margin-top: 20px;
        }

        @media print {
            .navbar, .sidebar, .action-buttons, .info-note, .btn-back, .page-back {
                display: none !important;
            }

            .qr-container {
                max-width: 100%;
                padding: 0;
                box-shadow: none;
            }

            .qr-display {
                border: 1px solid #000;
                padding: 20px;
                page-break-inside: avoid;
            }

            .student-info {
                page-break-inside: avoid;
                border: 1px solid #000;
            }
        }

        @media (max-width: 768px) {
            .qr-container {
                padding: 20px;
            }

            .info-row {
                flex-direction: column;
            }

            .info-label {
                width: 100%;
                margin-bottom: 5px;
            }

            .action-buttons {
                flex-direction: column;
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
                <a href="siswa.php" class="btn btn-back mb-3 page-back">
                    <i class="fas fa-chevron-left"></i> Kembali
                </a>

                <div class="qr-container">
                    <!-- Header -->
                    <div class="qr-header">
                        <h2>QR Code Siswa</h2>
                        <p>Gunakan QR Code ini untuk presensi</p>
                    </div>

                    <!-- Action Buttons -->
                    <div class="action-buttons">
                        <button type="button" class="btn btn-print" onclick="window.print()">
                            <i class="fas fa-print"></i> Cetak QR Code
                        </button>
                    </div>

                    <!-- QR Display -->
                    <div class="qr-display">
                        <img src="<?php echo htmlspecialchars($qr_url); ?>" 
                             alt="QR Code <?php echo sanitize($siswa['qr_code']); ?>"
                             title="QR Code untuk <?php echo sanitize($siswa['nama']); ?>">
                    </div>

                    <!-- Student Info -->
                    <div class="student-info">
                        <div class="info-row">
                            <div class="info-label">Nama</div>
                            <div class="info-value">
                                <strong><?php echo sanitize($siswa['nama']); ?></strong>
                            </div>
                        </div>

                        <div class="info-row">
                            <div class="info-label">NIS</div>
                            <div class="info-value">
                                <?php echo sanitize($siswa['nis']); ?>
                            </div>
                        </div>

                        <div class="info-row">
                            <div class="info-label">Kelas</div>
                            <div class="info-value">
                                <?php echo sanitize($siswa['kelas']); ?>
                            </div>
                        </div>

                        <div class="info-row">
                            <div class="info-label">QR Code</div>
                            <div class="info-value">
                                <code><?php echo sanitize($siswa['qr_code']); ?></code>
                            </div>
                        </div>
                    </div>

                    <!-- Note -->
                    <div class="info-note">
                        <strong><i class="fas fa-info-circle"></i> Informasi:</strong><br>
                        QR Code ini berisi kode unik siswa dan digunakan untuk proses presensi. 
                        Setiap siswa memiliki QR Code yang berbeda.
                    </div>
                </div>
            </div>

            <?php include 'includes/footer.php'; ?>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

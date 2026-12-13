<?php
/**
 * File: input_izin_sakit_massal.php
 * Deskripsi: Halaman untuk input izin/sakit siswa secara massal
 */

session_start();
require_once 'config/database.php';
require_once 'functions.php';

// Cek login
checkLogin();

// Set timezone
date_default_timezone_set('Asia/Jakarta');
$session_schedule = getPengaturanPresensi($pdo);

$success_message = '';
$error_message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $tanggal = validateInput($_POST['tanggal'] ?? '');
        $kelas = validateInput($_POST['kelas'] ?? '');
        $status = validateInput($_POST['status'] ?? '');
        $sesi = validateInput($_POST['sesi'] ?? '');

        if (empty($tanggal) || empty($kelas) || empty($status) || !in_array($sesi, ['Pagi', 'Sore', 'Malam'], true)) {
            throw new Exception('Tanggal, kelas, status, dan sesi harus diisi');
        }

        if (!in_array($status, ['Izin', 'Sakit'])) {
            throw new Exception('Status tidak valid');
        }

        // Ambil siswa dari kelas yang dipilih
        $stmt = $pdo->prepare("SELECT id FROM siswa WHERE kelas = ? AND status = 'aktif'");
        $stmt->execute([$kelas]);
        $siswa_list = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($siswa_list)) {
            throw new Exception('Tidak ada siswa aktif di kelas ini');
        }

        $berhasil = 0;
        $gagal = 0;
        $duplikasi = 0;

        foreach ($siswa_list as $siswa) {
            // Cek duplikasi
            $check_stmt = $pdo->prepare("SELECT id FROM presensi WHERE siswa_id = ? AND tanggal = ?");
            $check_stmt->execute([$siswa['id'], $tanggal]);
            
            if ($check_stmt->fetch()) {
                $duplikasi++;
                continue;
            }

            try {
                // Insert presensi
                $insert_stmt = $pdo->prepare("
                    INSERT INTO presensi (siswa_id, tanggal, jam_masuk, sesi, status, metode) 
                    VALUES (?, ?, ?, ?, ?, 'Manual')
                ");
                $insert_stmt->execute([$siswa['id'], $tanggal, date('H:i:s'), $sesi, $status]);
                $berhasil++;
            } catch (Exception $e) {
                $gagal++;
            }
        }

        $message_parts = [];
        if ($berhasil > 0) {
            $message_parts[] = "✓ $berhasil siswa berhasil ditambahkan";
        }
        if ($duplikasi > 0) {
            $message_parts[] = "⚠️ $duplikasi siswa sudah ada";
        }
        if ($gagal > 0) {
            $message_parts[] = "✗ $gagal siswa gagal ditambahkan";
        }

        $success_message = implode(" | ", $message_parts);

    } catch (Exception $e) {
        $error_message = "✗ Error: " . $e->getMessage();
    }
}

// Ambil list kelas
try {
    $stmt = $pdo->query("SELECT DISTINCT kelas FROM siswa WHERE status = 'aktif' ORDER BY kelas");
    $kelas_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $kelas_list = [];
}

$base_url = '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Input Izin/Sakit Massal - Sistem Presensi DTA</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    
    <style>
        .page-header {
            background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
            color: white;
            padding: 30px;
            border-radius: 8px;
            margin-bottom: 30px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }

        .page-header h1 {
            margin: 0;
            font-weight: bold;
            font-size: 28px;
        }

        .page-header p {
            margin: 8px 0 0 0;
            opacity: 0.9;
            font-size: 14px;
        }

        .card {
            border: none;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
        }

        .card-header {
            background: #f8f9fa;
            border-bottom: 2px solid #fa709a;
            padding: 15px;
        }

        .card-header h5 {
            margin: 0;
            color: #333;
            font-weight: 600;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            font-weight: 600;
            color: #333;
            margin-bottom: 8px;
        }

        .form-control, .form-select {
            border-radius: 6px;
            border: 1px solid #ddd;
            padding: 10px 12px;
            font-size: 14px;
            transition: all 0.3s ease;
        }

        .form-control:focus, .form-select:focus {
            border-color: #fa709a;
            box-shadow: 0 0 0 0.2rem rgba(250, 112, 154, 0.25);
        }

        .btn-submit {
            background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
            border: none;
            color: white;
            padding: 12px 30px;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            width: 100%;
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(250, 112, 154, 0.4);
        }

        .btn-submit:active {
            transform: translateY(0);
        }

        .alert {
            border-radius: 6px;
            border: none;
            margin-bottom: 20px;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border-left: 4px solid #28a745;
        }

        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            border-left: 4px solid #dc3545;
        }

        .form-info {
            background: #e7f3ff;
            border-left: 4px solid #2196F3;
            padding: 12px;
            border-radius: 4px;
            font-size: 13px;
            color: #0c5460;
            margin-bottom: 20px;
        }

        .form-info i {
            margin-right: 8px;
        }

        .preview-box {
            background: #f0f0f0;
            padding: 15px;
            border-radius: 6px;
            margin-top: 15px;
            border-left: 4px solid #fa709a;
        }

        .preview-box h6 {
            margin: 0 0 10px 0;
            font-weight: 600;
            color: #333;
        }

        .preview-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .preview-list li {
            padding: 5px 0;
            font-size: 13px;
            color: #666;
        }

        .preview-list i {
            margin-right: 5px;
            color: #fa709a;
        }
    </style>
</head>
<body>
    <?php include 'includes/navbar.php'; ?>
    
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-2">
                <?php include 'includes/sidebar.php'; ?>
            </div>
            
            <!-- Main Content -->
            <div class="col-md-10">
                <div class="page-header">
                    <h1><i class="fas fa-list-check"></i> Input Izin/Sakit Massal</h1>
                    <p>Input status izin atau sakit untuk seluruh siswa dalam satu kelas</p>
                </div>

                <!-- Alert Messages -->
                <?php if (!empty($success_message)): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?php echo $success_message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if (!empty($error_message)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?php echo $error_message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Form Card -->
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-form"></i> Input Izin/Sakit Massal</h5>
                    </div>
                    <div class="card-body">
                        <div class="form-info">
                            <i class="fas fa-info-circle"></i>
                            <strong>Petunjuk:</strong> Pilih kelas, tanggal, sesi, dan status. Semua siswa aktif di kelas tersebut akan ditambahkan dengan status yang dipilih. Siswa yang sudah memiliki presensi pada tanggal tersebut akan dilewati.
                        </div>

                        <form method="POST" action="" id="formMassal">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="form-label" for="tanggal">
                                            <i class="fas fa-calendar-alt"></i> Tanggal <span class="text-danger">*</span>
                                        </label>
                                        <input type="date" class="form-control" id="tanggal" name="tanggal" 
                                               value="<?php echo getTodayDate(); ?>" required>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="form-label" for="kelas">
                                            <i class="fas fa-chalkboard-user"></i> Pilih Kelas <span class="text-danger">*</span>
                                        </label>
                                        <select class="form-select" id="kelas" name="kelas" required onchange="updatePreview()">
                                            <option value="">-- Pilih Kelas --</option>
                                            <?php foreach ($kelas_list as $k): ?>
                                                <option value="<?php echo htmlspecialchars($k['kelas']); ?>">
                                                    Kelas <?php echo htmlspecialchars($k['kelas']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="sesi">Sesi Presensi <span class="text-danger">*</span></label>
                                <select class="form-select" id="sesi" name="sesi" required onchange="updatePreview()">
                                    <option value="">-- Pilih Sesi --</option>
                                    <option value="Pagi">Pagi (<?php echo htmlspecialchars(substr($session_schedule['jam_pagi'], 0, 5), ENT_QUOTES, 'UTF-8'); ?>)</option>
                                    <option value="Sore">Sore (<?php echo htmlspecialchars(substr($session_schedule['jam_sore'], 0, 5), ENT_QUOTES, 'UTF-8'); ?>)</option>
                                    <option value="Malam">Malam (<?php echo htmlspecialchars(substr($session_schedule['jam_malam'], 0, 5), ENT_QUOTES, 'UTF-8'); ?>)</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="status">
                                    <i class="fas fa-badge-check"></i> Status <span class="text-danger">*</span>
                                </label>
                                <select class="form-select" id="status" name="status" required onchange="updatePreview()">
                                    <option value="">-- Pilih Status --</option>
                                    <option value="Izin">🔵 Izin</option>
                                    <option value="Sakit">🟡 Sakit</option>
                                </select>
                            </div>

                            <!-- Preview Box -->
                            <div class="preview-box" id="previewBox" style="display: none;">
                                <h6>📋 Ringkasan Aksi</h6>
                                <ul class="preview-list" id="previewList">
                                </ul>
                            </div>

                            <button type="submit" class="btn-submit">
                                <i class="fas fa-save"></i> Simpan Izin/Sakit Massal
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Info Cards -->
                <div class="row">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="mb-3"><i class="fas fa-lightbulb"></i> Keuntungan Input Massal</h5>
                                <ul style="font-size: 14px; margin: 0; padding-left: 20px;">
                                    <li>✓ Hemat waktu untuk input banyak siswa</li>
                                    <li>✓ Menghindari kesalahan input manual</li>
                                    <li>✓ Dapat digunakan untuk input izin kelas</li>
                                    <li>✓ Automatic skip untuk yang sudah ada</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="mb-3"><i class="fas fa-info-circle"></i> Catatan Penting</h5>
                                <ul style="font-size: 14px; margin: 0; padding-left: 20px;">
                                    <li>⚠️ Hanya siswa aktif yang diproses</li>
                                    <li>⚠️ Duplikasi presensi tidak akan ditambahkan</li>
                                    <li>⚠️ Waktu masuk otomatis (waktu saat ini)</li>
                                    <li>⚠️ Metode tercatat sebagai "Manual"</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/script.js"></script>
    <script>
        function updatePreview() {
            const tanggal = document.getElementById('tanggal').value;
            const kelas = document.getElementById('kelas').value;
            const status = document.getElementById('status').value;
            const sesi = document.getElementById('sesi').value;
            const previewBox = document.getElementById('previewBox');
            const previewList = document.getElementById('previewList');

            previewList.innerHTML = '';

            if (tanggal && kelas && status && sesi) {
                previewBox.style.display = 'block';

                const tanggalFormat = new Date(tanggal).toLocaleDateString('id-ID', {
                    weekday: 'long',
                    year: 'numeric',
                    month: 'long',
                    day: 'numeric'
                });

                previewList.innerHTML = `
                    <li><i class="fas fa-calendar"></i> <strong>Tanggal:</strong> ${tanggalFormat}</li>
                    <li><i class="fas fa-chalkboard-user"></i> <strong>Kelas:</strong> ${kelas}</li>
                    <li><i class="fas fa-clock"></i> <strong>Sesi:</strong> ${sesi}</li>
                    <li><i class="fas fa-badge-check"></i> <strong>Status:</strong> ${status}</li>
                    <li style="color: #999; margin-top: 10px; padding-top: 10px; border-top: 1px solid #ddd;">
                        <i class="fas fa-info-circle"></i> Sistem akan memproses semua siswa aktif di kelas ini
                    </li>
                `;
            } else {
                previewBox.style.display = 'none';
            }
        }

        // Auto-dismiss alert after 5 seconds
        document.addEventListener('DOMContentLoaded', function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                setTimeout(() => {
                    const bsAlert = new bootstrap.Alert(alert);
                    bsAlert.close();
                }, 5000);
            });
        });
    </script>
</body>
</html>

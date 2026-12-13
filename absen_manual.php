<?php
/**
 * File: absen_manual.php
 * Deskripsi: Halaman untuk input presensi manual
 */

session_start();
require_once 'config/database.php';
require_once 'functions.php';

// Cek login
checkLogin();

// Set timezone
date_default_timezone_set('Asia/Jakarta');
$session_schedule = getPengaturanPresensi($pdo);

// Variable untuk message
$success_message = '';
$error_message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $siswa_id = validateInput($_POST['siswa_id'] ?? '');
        $tanggal = validateInput($_POST['tanggal'] ?? '');
        $jam_masuk = validateInput($_POST['jam_masuk'] ?? '');
        $status = validateInput($_POST['status'] ?? 'Hadir');
        $sesi = validateInput($_POST['sesi'] ?? '');

        // Validasi input
        if (empty($siswa_id) || empty($tanggal) || !in_array($sesi, ['Pagi', 'Sore', 'Malam'], true)) {
            throw new Exception('Siswa, tanggal, dan sesi harus dipilih');
        }

        // Cek apakah siswa ada dan aktif
        $stmt = $pdo->prepare("SELECT id, nama, nis FROM siswa WHERE id = ? AND status = 'aktif'");
        $stmt->execute([$siswa_id]);
        $siswa = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$siswa) {
            throw new Exception('Siswa tidak ditemukan atau tidak aktif');
        }

        // Cek duplikasi
        $stmt = $pdo->prepare("SELECT id FROM presensi WHERE siswa_id = ? AND tanggal = ?");
        $stmt->execute([$siswa_id, $tanggal]);
        $existing = $stmt->fetch();

        if ($existing) {
            throw new Exception('Presensi untuk siswa ini pada tanggal tersebut sudah ada');
        }

        // Set default jam_masuk jika kosong
        if (empty($jam_masuk)) {
            $jam_masuk = date('H:i:s');
        }

        // Insert presensi
        $stmt = $pdo->prepare("
            INSERT INTO presensi (siswa_id, tanggal, jam_masuk, sesi, status, metode) 
            VALUES (?, ?, ?, ?, ?, 'Manual')
        ");
        $stmt->execute([$siswa_id, $tanggal, $jam_masuk, $sesi, $status]);

        $success_message = "✓ Presensi {$siswa['nama']} ({$siswa['nis']}) berhasil ditambahkan dengan status: <strong>$status</strong>";

    } catch (Exception $e) {
        $error_message = "✗ Error: " . $e->getMessage();
    }
}

// Ambil data siswa aktif
try {
    $stmt = $pdo->query("SELECT id, nis, nama, kelas FROM siswa WHERE status = 'aktif' ORDER BY kelas, nama");
    $siswa_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $siswa_list = [];
}

$base_url = '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Absen Manual - Sistem Presensi DTA</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    
    <style>
        .page-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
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
            border-bottom: 2px solid #667eea;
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
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }

        .btn-submit {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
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
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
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

        .status-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            margin-right: 5px;
        }

        .status-hadir {
            background: #d4edda;
            color: #155724;
        }

        .status-izin {
            background: #cce5ff;
            color: #004085;
        }

        .status-sakit {
            background: #fff3cd;
            color: #856404;
        }

        .status-alpa {
            background: #f8d7da;
            color: #721c24;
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
                    <h1><i class="fas fa-pen-fancy"></i> Absen Manual</h1>
                    <p>Input presensi siswa secara manual dengan berbagai status</p>
                </div>

                <!-- Alert Messages -->
                <?php if (!empty($success_message)): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle"></i> <?php echo $success_message; ?>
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
                        <h5><i class="fas fa-form"></i> Input Presensi Manual</h5>
                    </div>
                    <div class="card-body">
                        <div class="form-info">
                            <i class="fas fa-info-circle"></i>
                            <strong>Petunjuk:</strong> Isi semua field yang diperlukan untuk menambahkan presensi manual. Satu siswa hanya dapat memiliki satu presensi per hari.
                        </div>

                        <form method="POST" action="">
                            <div class="form-group">
                                <label class="form-label" for="siswa_id">
                                    <i class="fas fa-user-check"></i> Pilih Siswa <span class="text-danger">*</span>
                                </label>
                                <select class="form-select" id="siswa_id" name="siswa_id" required>
                                    <option value="">-- Pilih Siswa --</option>
                                    <?php 
                                    $current_class = '';
                                    foreach ($siswa_list as $s): 
                                        if ($current_class !== $s['kelas']):
                                            if ($current_class !== ''):
                                                echo '</optgroup>';
                                            endif;
                                            echo '<optgroup label="Kelas ' . htmlspecialchars($s['kelas']) . '">';
                                            $current_class = $s['kelas'];
                                        endif;
                                    ?>
                                        <option value="<?php echo $s['id']; ?>">
                                            <?php echo htmlspecialchars($s['nama'] . ' (' . $s['nis'] . ')'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                    <?php if ($current_class !== ''): ?>
                                        </optgroup>
                                    <?php endif; ?>
                                </select>
                            </div>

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
                                        <label class="form-label" for="jam_masuk">
                                            <i class="fas fa-clock"></i> Jam Masuk
                                        </label>
                                        <input type="time" class="form-control" id="jam_masuk" name="jam_masuk" 
                                               value="<?php echo date('H:i'); ?>">
                                        <small class="text-muted">Kosongkan untuk menggunakan waktu saat ini</small>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="sesi"><i class="fas fa-clock"></i> Sesi Presensi <span class="text-danger">*</span></label>
                                <select class="form-select" id="sesi" name="sesi" required>
                                    <option value="">-- Pilih Sesi --</option>
                                    <option value="Pagi">Pagi (<?php echo htmlspecialchars(substr($session_schedule['jam_pagi'], 0, 5), ENT_QUOTES, 'UTF-8'); ?>)</option>
                                    <option value="Sore">Sore (<?php echo htmlspecialchars(substr($session_schedule['jam_sore'], 0, 5), ENT_QUOTES, 'UTF-8'); ?>)</option>
                                    <option value="Malam">Malam (<?php echo htmlspecialchars(substr($session_schedule['jam_malam'], 0, 5), ENT_QUOTES, 'UTF-8'); ?>)</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="status">
                                    <i class="fas fa-badge-check"></i> Status Presensi <span class="text-danger">*</span>
                                </label>
                                <select class="form-select" id="status" name="status" required>
                                    <option value="Hadir" selected>
                                        <span class="status-badge status-hadir">Hadir</span> Hadir
                                    </option>
                                    <option value="Izin">
                                        <span class="status-badge status-izin">Izin</span> Izin
                                    </option>
                                    <option value="Sakit">
                                        <span class="status-badge status-sakit">Sakit</span> Sakit
                                    </option>
                                    <option value="Alpa">
                                        <span class="status-badge status-alpa">Alpa</span> Alpa
                                    </option>
                                </select>
                            </div>

                            <button type="submit" class="btn-submit">
                                <i class="fas fa-save"></i> Simpan Presensi
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Info Box -->
                <div class="row">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="mb-3"><i class="fas fa-lightbulb"></i> Informasi Status Presensi</h5>
                                <div class="row">
                                    <div class="col-md-3">
                                        <p><span class="status-badge status-hadir">Hadir</span></p>
                                        <small>Siswa hadir di sekolah</small>
                                    </div>
                                    <div class="col-md-3">
                                        <p><span class="status-badge status-izin">Izin</span></p>
                                        <small>Siswa tidak hadir karena izin</small>
                                    </div>
                                    <div class="col-md-3">
                                        <p><span class="status-badge status-sakit">Sakit</span></p>
                                        <small>Siswa tidak hadir karena sakit</small>
                                    </div>
                                    <div class="col-md-3">
                                        <p><span class="status-badge status-alpa">Alpa</span></p>
                                        <small>Siswa tidak hadir tanpa keterangan</small>
                                    </div>
                                </div>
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

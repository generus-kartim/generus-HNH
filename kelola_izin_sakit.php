<?php
/**
 * File: kelola_izin_sakit.php
 * Deskripsi: Halaman untuk mengelola presensi siswa semua status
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

// Handle update status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    try {
        $action = validateInput($_POST['action']);
        $presensi_id = (int)($_POST['presensi_id'] ?? 0);

        if ($presensi_id <= 0) {
            throw new Exception('ID Presensi tidak valid');
        }

        if ($action === 'ubah_status') {
            $status_baru = validateInput($_POST['status_baru'] ?? '');
            $sesi_baru = validateInput($_POST['sesi_baru'] ?? '');
            
            if (!in_array($status_baru, ['Hadir', 'Izin', 'Sakit', 'Alpa'], true)) {
                throw new Exception('Status tidak valid');
            }
            if ($sesi_baru !== '' && !in_array($sesi_baru, ['Pagi', 'Sore', 'Malam'], true)) {
                throw new Exception('Sesi presensi tidak valid');
            }

            // Ambil data presensi
            $stmt = $pdo->prepare("
                SELECT p.*, s.nama, s.nis FROM presensi p 
                JOIN siswa s ON p.siswa_id = s.id 
                WHERE p.id = ?
            ");
            $stmt->execute([$presensi_id]);
            $presensi = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$presensi) {
                throw new Exception('Presensi tidak ditemukan');
            }

            // Update status
            $stmt = $pdo->prepare("UPDATE presensi SET status = ?, sesi = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$status_baru, $sesi_baru === '' ? null : $sesi_baru, $presensi_id]);

            $success_message = '✓ Status presensi ' . htmlspecialchars($presensi['nama'], ENT_QUOTES, 'UTF-8')
                . ' berhasil diubah menjadi <strong>' . htmlspecialchars($status_baru, ENT_QUOTES, 'UTF-8') . '</strong>';

        } elseif ($action === 'hapus') {
            // Ambil data presensi sebelum dihapus
            $stmt = $pdo->prepare("
                SELECT p.*, s.nama, s.nis FROM presensi p 
                JOIN siswa s ON p.siswa_id = s.id 
                WHERE p.id = ?
            ");
            $stmt->execute([$presensi_id]);
            $presensi = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$presensi) {
                throw new Exception('Presensi tidak ditemukan');
            }

            if (!in_array($presensi['status'], ['Izin', 'Sakit'], true)) {
                throw new Exception('Hanya presensi Izin atau Sakit yang dapat dihapus dari halaman ini');
            }

            // Hapus presensi
            $stmt = $pdo->prepare("DELETE FROM presensi WHERE id = ?");
            $stmt->execute([$presensi_id]);

            $success_message = '✓ Presensi ' . htmlspecialchars($presensi['nama'], ENT_QUOTES, 'UTF-8')
                . ' tanggal ' . htmlspecialchars($presensi['tanggal'], ENT_QUOTES, 'UTF-8') . ' berhasil dihapus';
        }
    } catch (Exception $e) {
        $error_message = "✗ Error: " . $e->getMessage();
    }
}

// Ambil parameter filter
$filter_tanggal = isset($_GET['tanggal']) ? validateInput($_GET['tanggal']) : '';
$filter_kelas = isset($_GET['kelas']) ? validateInput($_GET['kelas']) : '';
$filter_status = isset($_GET['status']) ? validateInput($_GET['status']) : '';
$filter_siswa = isset($_GET['siswa']) ? validateInput($_GET['siswa']) : '';

// Build where clause
$where_clause = "WHERE 1 = 1";
$params = [];

if (!empty($filter_tanggal)) {
    $where_clause .= " AND p.tanggal = :tanggal";
    $params[':tanggal'] = $filter_tanggal;
}

if (!empty($filter_kelas)) {
    $where_clause .= " AND s.kelas = :kelas";
    $params[':kelas'] = $filter_kelas;
}

if (!empty($filter_status)) {
    $where_clause .= " AND p.status = :status";
    $params[':status'] = $filter_status;
}

if (!empty($filter_siswa)) {
    $where_clause .= " AND (s.nama LIKE :siswa OR s.nis LIKE :siswa)";
    $params[':siswa'] = "%$filter_siswa%";
}

try {
    // Ambil semua data presensi agar setiap status dapat dikelola
    $stmt = $pdo->prepare("
        SELECT p.id, p.siswa_id, p.tanggal, p.jam_masuk, p.sesi, p.status, p.metode, p.created_at,
               s.nis, s.nama, s.kelas, s.jenis_kelamin, s.no_hp_orang_tua
        FROM presensi p
        JOIN siswa s ON p.siswa_id = s.id
        $where_clause
        ORDER BY p.tanggal DESC, p.jam_masuk DESC
    ");
    
    $stmt->execute($params);
    $data_presensi = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Ambil list kelas
    $stmt = $pdo->query("SELECT DISTINCT kelas FROM siswa WHERE status = 'aktif' ORDER BY kelas");
    $kelas_list = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $data_presensi = [];
    $kelas_list = [];
    $error_message = 'Gagal memuat data presensi. Silakan coba lagi.';
}

// Hitung statistik
$total_hadir = 0;
$total_izin = 0;
$total_sakit = 0;
$total_alpa = 0;
foreach ($data_presensi as $p) {
    if ($p['status'] === 'Hadir') $total_hadir++;
    if ($p['status'] === 'Izin') $total_izin++;
    if ($p['status'] === 'Sakit') $total_sakit++;
    if ($p['status'] === 'Alpa') $total_alpa++;
}

$base_url = '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Presensi - Sistem Presensi DTA</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    
    <style>
        .page-header {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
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

        .stat-box {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            text-align: center;
            margin-bottom: 20px;
        }

        .stat-number {
            font-size: 32px;
            font-weight: bold;
            margin: 10px 0;
        }

        .stat-label {
            font-size: 14px;
            color: #666;
        }

        .card {
            border: none;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }

        .card-header {
            background: #f8f9fa;
            border-bottom: 2px solid #f5576c;
            padding: 15px;
        }

        .card-header h5 {
            margin: 0;
            color: #333;
            font-weight: 600;
        }

        .filter-section {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
        }

        .form-control, .form-select {
            border-radius: 6px;
            border: 1px solid #ddd;
            padding: 8px 12px;
            font-size: 14px;
        }

        .table-responsive {
            border-radius: 8px;
            overflow: hidden;
        }

        .table {
            margin-bottom: 0;
        }

        .table thead {
            background: #f8f9fa;
        }

        .table th {
            border-bottom: 2px solid #dee2e6;
            font-weight: 600;
            color: #333;
            padding: 12px;
        }

        .table td {
            padding: 12px;
            vertical-align: middle;
        }

        .table tbody tr {
            border-bottom: 1px solid #dee2e6;
            transition: background-color 0.3s ease;
        }

        .table tbody tr:hover {
            background-color: #f8f9fa;
        }

        .badge-izin {
            background: #cce5ff;
            color: #004085;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .badge-sakit {
            background: #fff3cd;
            color: #856404;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .action-buttons {
            display: flex;
            gap: 5px;
            flex-wrap: wrap;
        }

        .btn-sm {
            padding: 5px 10px;
            font-size: 12px;
            border-radius: 4px;
        }

        .btn-ubah {
            background: #3498db;
            color: white;
            border: none;
            cursor: pointer;
        }

        .btn-ubah:hover {
            background: #2980b9;
        }

        .btn-hapus {
            background: #e74c3c;
            color: white;
            border: none;
            cursor: pointer;
        }

        .btn-hapus:hover {
            background: #c0392b;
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

        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #999;
        }

        .empty-state i {
            font-size: 48px;
            margin-bottom: 20px;
            opacity: 0.5;
        }

        .modal-header {
            background: #f8f9fa;
            border-bottom: 1px solid #dee2e6;
        }

        .modal-body {
            padding: 20px;
        }

        .form-select-modal {
            border-radius: 6px;
            border: 1px solid #ddd;
            padding: 8px 12px;
        }

        .btn-update {
            background: #27ae60;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
        }

        .btn-update:hover {
            background: #229954;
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
                    <h1><i class="fas fa-clipboard-check"></i> Kelola Presensi</h1>
                    <p>Lihat dan ubah status presensi siswa yang sudah tersimpan</p>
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

                <!-- Statistics -->
                <div class="row mb-4">
                    <div class="col-6 col-xl">
                        <div class="stat-box">
                            <i class="fas fa-file-alt" style="font-size: 24px; color: #f5576c;"></i>
                            <div class="stat-label">Total Presensi</div>
                            <div class="stat-number"><?php echo count($data_presensi); ?></div>
                        </div>
                    </div>
                    <div class="col-6 col-xl">
                        <div class="stat-box">
                            <i class="fas fa-check-circle" style="font-size: 24px; color: #27ae60;"></i>
                            <div class="stat-label">Status Hadir</div>
                            <div class="stat-number"><?php echo $total_hadir; ?></div>
                        </div>
                    </div>
                    <div class="col-6 col-xl">
                        <div class="stat-box">
                            <i class="fas fa-clipboard" style="font-size: 24px; color: #3498db;"></i>
                            <div class="stat-label">Status Izin</div>
                            <div class="stat-number"><?php echo $total_izin; ?></div>
                        </div>
                    </div>
                    <div class="col-6 col-xl">
                        <div class="stat-box">
                            <i class="fas fa-heartbeat" style="font-size: 24px; color: #e74c3c;"></i>
                            <div class="stat-label">Status Sakit</div>
                            <div class="stat-number"><?php echo $total_sakit; ?></div>
                        </div>
                    </div>
                    <div class="col-6 col-xl">
                        <div class="stat-box">
                            <i class="fas fa-times-circle" style="font-size: 24px; color: #c0392b;"></i>
                            <div class="stat-label">Status Alpa</div>
                            <div class="stat-number"><?php echo $total_alpa; ?></div>
                        </div>
                    </div>
                </div>

                <!-- Filter Section -->
                <div class="filter-section">
                    <h5 class="mb-3"><i class="fas fa-filter"></i> Filter Data</h5>
                    <form method="GET" action="">
                        <div class="row">
                            <div class="col-md-3">
                                <label class="form-label">Tanggal</label>
                                <input type="date" class="form-control" name="tanggal" value="<?php echo htmlspecialchars($filter_tanggal); ?>">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Kelas</label>
                                <select class="form-select" name="kelas">
                                    <option value="">-- Semua Kelas --</option>
                                    <?php foreach ($kelas_list as $k): ?>
                                        <option value="<?php echo htmlspecialchars($k['kelas']); ?>" 
                                            <?php echo $filter_kelas === $k['kelas'] ? 'selected' : ''; ?>>
                                            Kelas <?php echo htmlspecialchars($k['kelas']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Status</label>
                                <select class="form-select" name="status">
                                    <option value="">-- Semua Status --</option>
                                    <option value="Hadir" <?php echo $filter_status === 'Hadir' ? 'selected' : ''; ?>>Hadir</option>
                                    <option value="Izin" <?php echo $filter_status === 'Izin' ? 'selected' : ''; ?>>Izin</option>
                                    <option value="Sakit" <?php echo $filter_status === 'Sakit' ? 'selected' : ''; ?>>Sakit</option>
                                    <option value="Alpa" <?php echo $filter_status === 'Alpa' ? 'selected' : ''; ?>>Alpa</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Cari Siswa</label>
                                <input type="text" class="form-control" name="siswa" placeholder="Nama atau NIS..." value="<?php echo htmlspecialchars($filter_siswa); ?>">
                            </div>
                        </div>
                        <div class="row mt-3">
                            <div class="col-md-12">
                                <button type="submit" class="btn btn-primary" style="border-radius: 6px;">
                                    <i class="fas fa-search"></i> Cari
                                </button>
                                <a href="kelola_izin_sakit.php" class="btn btn-secondary" style="border-radius: 6px;">
                                    <i class="fas fa-redo"></i> Reset
                                </a>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Data Table -->
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-table"></i> Daftar Presensi</h5>
                    </div>
                    <div class="card-body">
                        <?php if (count($data_presensi) > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>No</th>
                                            <th>NIS</th>
                                            <th>Nama</th>
                                            <th>Kelas</th>
                                            <th>Tanggal</th>
                                            <th>Jam Masuk</th>
                                            <th>Sesi</th>
                                            <th>Status</th>
                                            <th>Metode</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($data_presensi as $index => $p): ?>
                                            <tr>
                                                <td><?php echo $index + 1; ?></td>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($p['nis']); ?></strong>
                                                </td>
                                                <td>
                                                    <?php echo htmlspecialchars($p['nama']); ?>
                                                    <?php if (!empty($p['no_hp_orang_tua'])): ?>
                                                        <br><small class="text-muted">📱 <?php echo htmlspecialchars($p['no_hp_orang_tua']); ?></small>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo htmlspecialchars($p['kelas']); ?></td>
                                                <td><?php echo formatDateID($p['tanggal']); ?></td>
                                                <td><?php echo substr($p['jam_masuk'], 0, 5); ?></td>
                                                <td><?php echo htmlspecialchars($p['sesi'] ?? 'Belum diatur', ENT_QUOTES, 'UTF-8'); ?></td>
                                                <td>
                                                    <?php if ($p['status'] === 'Hadir'): ?>
                                                        <span class="badge bg-success">✓ Hadir</span>
                                                    <?php elseif ($p['status'] === 'Izin'): ?>
                                                        <span class="badge-izin">🔵 Izin</span>
                                                    <?php elseif ($p['status'] === 'Sakit'): ?>
                                                        <span class="badge-sakit">🟡 Sakit</span>
                                                    <?php elseif ($p['status'] === 'Alpa'): ?>
                                                        <span class="badge bg-danger">✗ Alpa</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <small class="text-muted"><?php echo htmlspecialchars($p['metode']); ?></small>
                                                </td>
                                                <td>
                                                    <div class="action-buttons">
                                                        <button type="button" class="btn-sm btn-ubah" data-bs-toggle="modal"
                                                                data-bs-target="#modalUbahStatus"
                                                                data-presensi-id="<?php echo (int)$p['id']; ?>"
                                                                data-nama="<?php echo htmlspecialchars($p['nama'], ENT_QUOTES, 'UTF-8'); ?>"
                                                                data-status="<?php echo htmlspecialchars($p['status'], ENT_QUOTES, 'UTF-8'); ?>"
                                                                data-sesi="<?php echo htmlspecialchars($p['sesi'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                                                            <i class="fas fa-edit"></i> Ubah
                                                        </button>
                                                        <?php if (in_array($p['status'], ['Izin', 'Sakit'], true)): ?>
                                                            <form method="POST" action="" style="display: inline-block;">
                                                                <input type="hidden" name="action" value="hapus">
                                                                <input type="hidden" name="presensi_id" value="<?php echo (int)$p['id']; ?>">
                                                                <button type="submit" class="btn-sm btn-hapus" onclick="return confirm('Yakin ingin menghapus presensi ini?')">
                                                                    <i class="fas fa-trash"></i> Hapus
                                                                </button>
                                                            </form>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="empty-state">
                                <i class="fas fa-inbox"></i>
                                <h5>Tidak Ada Data</h5>
                                <p>Tidak ada data presensi yang sesuai dengan filter.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Ubah Status -->
    <div class="modal fade" id="modalUbahStatus" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-edit"></i> Ubah Status Presensi</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="ubah_status">
                        <input type="hidden" name="presensi_id" id="presensi_id" value="">
                        
                        <p class="mb-3">
                            <strong>Siswa:</strong> <span id="nama_siswa"></span>
                        </p>

                        <label class="form-label">Status Baru</label>
                        <select class="form-select form-select-modal" name="status_baru" id="status_baru" required>
                            <option value="Hadir">✓ Hadir</option>
                            <option value="Izin">🔵 Izin</option>
                            <option value="Sakit">🟡 Sakit</option>
                            <option value="Alpa">✗ Alpa</option>
                        </select>
                        <label class="form-label mt-3" for="sesi_baru">Sesi <small class="text-muted">(pilih untuk rekap tepat waktu/terlambat)</small></label>
                        <select class="form-select form-select-modal" name="sesi_baru" id="sesi_baru">
                            <option value="">Belum diatur</option>
                            <option value="Pagi">Pagi (<?php echo htmlspecialchars(substr($session_schedule['jam_pagi'], 0, 5), ENT_QUOTES, 'UTF-8'); ?>)</option>
                            <option value="Sore">Sore (<?php echo htmlspecialchars(substr($session_schedule['jam_sore'], 0, 5), ENT_QUOTES, 'UTF-8'); ?>)</option>
                            <option value="Malam">Malam (<?php echo htmlspecialchars(substr($session_schedule['jam_malam'], 0, 5), ENT_QUOTES, 'UTF-8'); ?>)</option>
                        </select>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn-update">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/script.js"></script>
    <script>
        document.getElementById('modalUbahStatus').addEventListener('show.bs.modal', function(event) {
            const button = event.relatedTarget;
            document.getElementById('presensi_id').value = button.dataset.presensiId;
            document.getElementById('nama_siswa').textContent = button.dataset.nama;
            document.getElementById('status_baru').value = button.dataset.status;
            document.getElementById('sesi_baru').value = button.dataset.sesi;
        });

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

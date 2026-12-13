<?php
/**
 * File: siswa.php
 * Deskripsi: Halaman data siswa dengan fitur CRUD
 */

session_start();
require_once 'config/database.php';
require_once 'functions.php';

// Cek login
checkLogin();

// Set timezone
date_default_timezone_set('Asia/Jakarta');

// Ambil parameter
$search = isset($_GET['search']) ? validateInput($_GET['search']) : '';
$filter_kelas = isset($_GET['kelas']) ? validateInput($_GET['kelas']) : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 10;
$offset = ($page - 1) * $per_page;

// Build query
$where_clause = "WHERE status = 'aktif'";
$params = [];

if (!empty($search)) {
    $where_clause .= " AND (nama LIKE :search OR nis LIKE :search)";
    $params[':search'] = "%$search%";
}

if (!empty($filter_kelas)) {
    $where_clause .= " AND kelas = :kelas";
    $params[':kelas'] = $filter_kelas;
}

try {
    // Total siswa
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM siswa $where_clause");
    $stmt->execute($params);
    $total_siswa = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    $total_pages = ceil($total_siswa / $per_page);

    // Data siswa dengan pagination
    $stmt = $pdo->prepare("
        SELECT id, nis, nama, jenis_kelamin, kelas, nama_orang_tua, no_hp_orang_tua, qr_code, status
        FROM siswa
        $where_clause
        ORDER BY kelas, nama
        LIMIT :offset, :per_page
    ");

    // Bind parameters
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->bindValue(':per_page', $per_page, PDO::PARAM_INT);

    $stmt->execute();
    $siswa_list = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get unique kelas
    $stmt = $pdo->query("SELECT DISTINCT kelas FROM siswa WHERE status = 'aktif' ORDER BY kelas");
    $kelas_list = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $siswa_list = [];
    $kelas_list = [];
    $total_siswa = 0;
    $total_pages = 1;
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
    <title>Data Siswa - Sistem Presensi DTA</title>
    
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
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .page-header h2 {
            margin: 0;
            font-weight: bold;
            font-size: 24px;
        }

        .btn-tambah {
            background: white;
            color: #2d7a4a;
            font-weight: bold;
            padding: 10px 20px;
        }

        .btn-tambah:hover {
            background: #f0f0f0;
            color: #2d7a4a;
        }

        .filter-section {
            background: white;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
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

        .filter-group input,
        .filter-group select {
            border-radius: 6px;
            border: 1px solid #ddd;
            padding: 8px 12px;
            font-size: 13px;
        }

        .btn-filter, .btn-reset {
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

        .table-container {
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        .table {
            margin: 0;
        }

        .table thead th {
            background: #2d7a4a;
            color: white;
            font-weight: 600;
            border: none;
            padding: 12px;
            font-size: 13px;
        }

        .table tbody td {
            padding: 12px;
            font-size: 13px;
            vertical-align: middle;
            border-color: #eee;
        }

        .table tbody tr:hover {
            background: #f9f9f9;
        }

        .action-buttons {
            display: flex;
            gap: 5px;
        }

        .btn-sm {
            padding: 5px 10px;
            font-size: 12px;
            border-radius: 4px;
        }

        .btn-edit {
            background: #3498db;
            color: white;
            border: none;
        }

        .btn-edit:hover {
            background: #2980b9;
            color: white;
        }

        .btn-hapus {
            background: #e74c3c;
            color: white;
            border: none;
        }

        .btn-hapus:hover {
            background: #c0392b;
            color: white;
        }

        .btn-qr {
            background: #f39c12;
            color: white;
            border: none;
        }

        .btn-qr:hover {
            background: #d68910;
            color: white;
        }

        .badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: bold;
        }

        .badge-kelas {
            background: #d1ecf1;
            color: #0c5460;
        }

        .pagination {
            justify-content: center;
            margin-top: 20px;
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

        @media (max-width: 768px) {
            .page-header {
                flex-direction: column;
                gap: 15px;
            }

            .filter-row {
                flex-direction: column;
            }

            .filter-group {
                width: 100%;
            }

            .table {
                font-size: 12px;
            }

            .table thead th,
            .table tbody td {
                padding: 8px;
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
                <!-- Page Header -->
                <div class="page-header">
                    <h2>
                        <i class="fas fa-users"></i> Data Siswa
                    </h2>
                    <a href="tambah_siswa.php" class="btn btn-tambah">
                        <i class="fas fa-plus"></i> Tambah Siswa
                    </a>
                </div>

                <!-- Alert Message -->
                <?php if (!empty($alert)): ?>
                    <div class="alert alert-<?php echo $alert['type']; ?> alert-dismissible fade show" role="alert">
                        <?php echo $alert['text']; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Filter Section -->
                <div class="filter-section">
                    <form method="GET" action="siswa.php">
                        <div class="filter-row">
                            <div class="filter-group">
                                <label for="search">Cari Nama atau NIS</label>
                                <input 
                                    type="text" 
                                    id="search" 
                                    name="search" 
                                    placeholder="Ketik nama atau NIS siswa..."
                                    value="<?php echo sanitize($search); ?>"
                                >
                            </div>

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
                                <button type="submit" class="btn btn-filter">
                                    <i class="fas fa-search"></i> Filter
                                </button>
                                <a href="siswa.php" class="btn btn-reset">
                                    <i class="fas fa-redo"></i> Reset
                                </a>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Stats -->
                <div class="row mb-3">
                    <div class="col-md-6">
                        <p class="text-muted mb-0">
                            <strong><?php echo $total_siswa; ?></strong> siswa ditemukan
                        </p>
                    </div>
                </div>

                <!-- Table -->
                <div class="table-container">
                    <?php if (!empty($siswa_list)): ?>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th style="width: 5%">No</th>
                                        <th style="width: 15%">NIS</th>
                                        <th style="width: 20%">Nama</th>
                                        <th style="width: 10%">Kelas</th>
                                        <th style="width: 15%">Jenis Kelamin</th>
                                        <th style="width: 20%">Orang Tua</th>
                                        <th style="width: 15%">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($siswa_list as $index => $s): ?>
                                        <tr>
                                            <td><?php echo $offset + $index + 1; ?></td>
                                            <td>
                                                <strong><?php echo sanitize($s['nis']); ?></strong>
                                            </td>
                                            <td>
                                                <?php echo sanitize($s['nama']); ?>
                                            </td>
                                            <td>
                                                <span class="badge badge-kelas">
                                                    <?php echo sanitize($s['kelas']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php echo sanitize($s['jenis_kelamin']); ?>
                                            </td>
                                            <td>
                                                <small class="text-muted">
                                                    <?php echo sanitize($s['nama_orang_tua'] ?? '-'); ?><br>
                                                    <?php echo sanitize($s['no_hp_orang_tua'] ?? '-'); ?>
                                                </small>
                                            </td>
                                            <td>
                                                <div class="action-buttons">
                                                    <a href="edit_siswa.php?id=<?php echo $s['id']; ?>" 
                                                       class="btn btn-sm btn-edit" 
                                                       title="Edit Siswa">
                                                        <i class="fas fa-edit"></i> Edit
                                                    </a>
                                                    <a href="generate_qr.php?id=<?php echo $s['id']; ?>" 
                                                       class="btn btn-sm btn-qr" 
                                                       title="Lihat QR Code">
                                                        <i class="fas fa-qrcode"></i> QR
                                                    </a>
                                                    <button type="button" 
                                                            class="btn btn-sm btn-hapus"
                                                            onclick="hapusSiswa(<?php echo $s['id']; ?>, '<?php echo sanitize($s['nama']); ?>')"
                                                            title="Hapus Siswa">
                                                        <i class="fas fa-trash"></i> Hapus
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination -->
                        <?php if ($total_pages > 1): ?>
                            <nav aria-label="Pagination" style="padding: 15px;">
                                <ul class="pagination mb-0">
                                    <?php if ($page > 1): ?>
                                        <li class="page-item">
                                            <a class="page-link" href="?search=<?php echo urlencode($search); ?>&kelas=<?php echo urlencode($filter_kelas); ?>&page=1">
                                                <i class="fas fa-chevron-left"></i> Pertama
                                            </a>
                                        </li>
                                        <li class="page-item">
                                            <a class="page-link" href="?search=<?php echo urlencode($search); ?>&kelas=<?php echo urlencode($filter_kelas); ?>&page=<?php echo $page - 1; ?>">
                                                Sebelumnya
                                            </a>
                                        </li>
                                    <?php endif; ?>

                                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                        <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                            <a class="page-link" href="?search=<?php echo urlencode($search); ?>&kelas=<?php echo urlencode($filter_kelas); ?>&page=<?php echo $i; ?>">
                                                <?php echo $i; ?>
                                            </a>
                                        </li>
                                    <?php endfor; ?>

                                    <?php if ($page < $total_pages): ?>
                                        <li class="page-item">
                                            <a class="page-link" href="?search=<?php echo urlencode($search); ?>&kelas=<?php echo urlencode($filter_kelas); ?>&page=<?php echo $page + 1; ?>">
                                                Berikutnya
                                            </a>
                                        </li>
                                        <li class="page-item">
                                            <a class="page-link" href="?search=<?php echo urlencode($search); ?>&kelas=<?php echo urlencode($filter_kelas); ?>&page=<?php echo $total_pages; ?>">
                                                Terakhir <i class="fas fa-chevron-right"></i>
                                            </a>
                                        </li>
                                    <?php endif; ?>
                                </ul>
                            </nav>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-inbox"></i>
                            <p>Tidak ada data siswa</p>
                            <?php if (!empty($search) || !empty($filter_kelas)): ?>
                                <small class="text-muted">
                                    Coba ubah filter atau <a href="siswa.php">lihat semua siswa</a>
                                </small>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <?php include 'includes/footer.php'; ?>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        function hapusSiswa(id, nama) {
            if (confirm(`Apakah Anda yakin ingin menghapus siswa "${nama}"?`)) {
                window.location.href = `hapus_siswa.php?id=${id}`;
            }
        }
    </script>
</body>
</html>

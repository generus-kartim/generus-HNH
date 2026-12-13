<?php
/**
 * File: laporan.php
 * Deskripsi: Halaman laporan dan rekap presensi
 */

session_start();
require_once 'config/database.php';
require_once 'functions.php';

$public_mode = empty($_SESSION['user_id']);
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    header('Allow: GET');
    exit('Halaman laporan hanya dapat digunakan untuk melihat data.');
}

// Set timezone
date_default_timezone_set('Asia/Jakarta');

// Ambil parameter filter
$mode = isset($_GET['mode']) && in_array($_GET['mode'], ['mingguan', 'bulanan'], true)
    ? $_GET['mode']
    : 'harian';
$filter_tanggal = isset($_GET['tanggal']) ? validateInput($_GET['tanggal']) : '';
$filter_bulan = isset($_GET['bulan']) ? validateInput($_GET['bulan']) : date('Y-m');
$filter_kelas = isset($_GET['kelas']) ? validateInput($_GET['kelas']) : '';
$filter_siswa = isset($_GET['siswa']) ? validateInput($_GET['siswa']) : '';
$filter_status = isset($_GET['status']) ? validateInput($_GET['status']) : '';
$export = isset($_GET['export']) ? validateInput($_GET['export']) : '';

if (!preg_match('/^\d{4}-\d{2}$/', $filter_bulan)
    || !checkdate((int)substr($filter_bulan, 5, 2), 1, (int)substr($filter_bulan, 0, 4))) {
    $filter_bulan = date('Y-m');
}

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $filter_tanggal)
    || !checkdate((int)substr($filter_tanggal, 5, 2), (int)substr($filter_tanggal, 8, 2), (int)substr($filter_tanggal, 0, 4))) {
    $filter_tanggal = getTodayDate();
}

if ($mode === 'bulanan') {
    $report_start = $filter_bulan . '-01';
    $report_end = date('Y-m-t', strtotime($report_start));
} elseif ($mode === 'mingguan') {
    $report_start = date('Y-m-d', strtotime('monday this week', strtotime($filter_tanggal)));
    $report_end = date('Y-m-d', strtotime('sunday this week', strtotime($filter_tanggal)));
} else {
    $report_start = $filter_tanggal;
    $report_end = $filter_tanggal;
}

// Build query
$where_clause = "WHERE p.tanggal BETWEEN :tanggal_mulai AND :tanggal_selesai";
$params = [':tanggal_mulai' => $report_start, ':tanggal_selesai' => $report_end];

if (!empty($filter_kelas)) {
    $where_clause .= " AND s.kelas = :kelas";
    $params[':kelas'] = $filter_kelas;
}

if (!empty($filter_siswa)) {
    $where_clause .= " AND (s.nama LIKE :siswa OR s.nis LIKE :siswa)";
    $params[':siswa'] = "%$filter_siswa%";
}

if (!empty($filter_status)) {
    $where_clause .= " AND p.status = :status";
    $params[':status'] = $filter_status;
}

$report_error = '';
try {
    $pengaturan = getPengaturanPresensi($pdo);

    // Ambil data laporan
    $stmt = $pdo->prepare("
        SELECT p.id, p.tanggal, p.jam_masuk, p.sesi, p.status, p.metode, 
               s.id as siswa_id, s.nis, s.nama, s.kelas, s.jenis_kelamin
        FROM presensi p
        JOIN siswa s ON p.siswa_id = s.id
        $where_clause
        ORDER BY p.tanggal DESC, p.jam_masuk DESC
    ");
    
    $stmt->execute($params);
    $laporan_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $summary_where = ["s.status = 'aktif'"];
    $summary_params = [
        ':summary_start' => $report_start,
        ':summary_end' => $report_end,
    ];
    if ($filter_kelas !== '') {
        $summary_where[] = 's.kelas = :summary_kelas';
        $summary_params[':summary_kelas'] = $filter_kelas;
    }
    if ($filter_siswa !== '') {
        $summary_where[] = '(s.nama LIKE :summary_nama OR s.nis LIKE :summary_nis)';
        $summary_params[':summary_nama'] = '%' . $filter_siswa . '%';
        $summary_params[':summary_nis'] = '%' . $filter_siswa . '%';
    }

    $summaryStmt = $pdo->prepare("
        SELECT s.id AS siswa_id, s.nis, s.nama, s.kelas,
               COUNT(p.id) AS total,
               SUM(CASE WHEN p.status = 'Hadir' THEN 1 ELSE 0 END) AS hadir,
               SUM(CASE WHEN p.status = 'Izin' THEN 1 ELSE 0 END) AS izin,
               SUM(CASE WHEN p.status = 'Sakit' THEN 1 ELSE 0 END) AS sakit,
               SUM(CASE WHEN p.status = 'Alpa' THEN 1 ELSE 0 END) AS alpa
        FROM siswa s
        LEFT JOIN presensi p
            ON p.siswa_id = s.id
            AND p.tanggal BETWEEN :summary_start AND :summary_end
        WHERE " . implode(' AND ', $summary_where) . "
        GROUP BY s.id, s.nis, s.nama, s.kelas
        ORDER BY s.kelas, s.nama
    ");
    $summaryStmt->execute($summary_params);
    $rekap_siswa = $summaryStmt->fetchAll(PDO::FETCH_ASSOC);

    // Ambil list kelas
    $stmt = $pdo->query("SELECT DISTINCT kelas FROM siswa WHERE status = 'aktif' ORDER BY kelas");
    $kelas_list = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log('Gagal memuat laporan presensi: ' . $e->getMessage());
    $laporan_data = [];
    $rekap_siswa = [];
    $kelas_list = [];
    $report_error = 'Laporan tidak dapat dimuat. Untuk database versi lama, jalankan migrasi database terlebih dahulu.';
    $pengaturan = [
        'pelacakan_waktu_aktif' => 0,
        'toleransi_menit' => 5,
        'jam_pagi' => '07:00:00',
        'jam_sore' => '15:00:00',
        'jam_malam' => '18:30:00',
    ];
}

foreach ($rekap_siswa as &$rekap) {
    $rekap['total'] = (int)$rekap['total'];
    foreach (['hadir', 'izin', 'sakit', 'alpa'] as $status) {
        $rekap[$status] = (int)$rekap[$status];
        $rekap[$status . '_persen'] = $rekap['total'] > 0
            ? round(($rekap[$status] / $rekap['total']) * 100, 1)
            : 0;
    }
}
unset($rekap);

// Hitung ketepatan waktu dan data diagram dari baris laporan yang telah difilter.
$jumlah_status = ['Hadir' => 0, 'Izin' => 0, 'Sakit' => 0, 'Alpa' => 0];
$jumlah_waktu = ['Tepat waktu' => 0, 'Terlambat' => 0, 'Sesi belum dipilih' => 0];
$daily_status = [];
$daily_timeliness = [];
foreach ($laporan_data as &$row) {
    $jumlah_status[$row['status']] = ($jumlah_status[$row['status']] ?? 0) + 1;
    $row['ketepatan'] = '';

    if ((int)$pengaturan['pelacakan_waktu_aktif'] === 1 && $row['status'] === 'Hadir') {
        if (empty($row['sesi'])) {
            $row['ketepatan'] = 'Sesi belum dipilih';
            $jumlah_waktu['Sesi belum dipilih']++;
        } else {
            $session_key = 'jam_' . strtolower($row['sesi']);
            $start_seconds = strtotime('1970-01-01 ' . $pengaturan[$session_key]);
            $arrival_seconds = strtotime('1970-01-01 ' . $row['jam_masuk']);
            $cutoff_seconds = $start_seconds + ((int)$pengaturan['toleransi_menit'] * 60);
            $row['ketepatan'] = $arrival_seconds <= $cutoff_seconds ? 'Tepat waktu' : 'Terlambat';
            $jumlah_waktu[$row['ketepatan']]++;
        }
    }

    $day_key = $row['tanggal'];
    if (!isset($daily_status[$day_key])) {
        $daily_status[$day_key] = ['Hadir' => 0, 'Izin' => 0, 'Sakit' => 0, 'Alpa' => 0];
        $daily_timeliness[$day_key] = ['Tepat waktu' => 0, 'Terlambat' => 0];
    }
    $daily_status[$day_key][$row['status']]++;
    if ($row['ketepatan'] === 'Tepat waktu' || $row['ketepatan'] === 'Terlambat') {
        $daily_timeliness[$day_key][$row['ketepatan']]++;
    }
}
unset($row);

if ($mode === 'bulanan' || $mode === 'mingguan') {
    $chart_labels = [];
    $chart_status = ['Hadir' => [], 'Izin' => [], 'Sakit' => [], 'Alpa' => []];
    $chart_timeliness = ['Tepat waktu' => [], 'Terlambat' => []];
    $chart_date_count = $mode === 'bulanan'
        ? (int)date('t', strtotime($report_start))
        : 7;
    for ($day = 0; $day < $chart_date_count; $day++) {
        $day_key = date('Y-m-d', strtotime('+' . $day . ' days', strtotime($report_start)));
        $chart_labels[] = $mode === 'bulanan'
            ? (string)date('j', strtotime($day_key))
            : ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'][$day] . ' ' . date('d/m', strtotime($day_key));
        foreach ($chart_status as $status => $_) {
            $chart_status[$status][] = $daily_status[$day_key][$status] ?? 0;
        }
        foreach ($chart_timeliness as $label => $_) {
            $chart_timeliness[$label][] = $daily_timeliness[$day_key][$label] ?? 0;
        }
    }
} else {
    $chart_labels = [date('d-m-Y', strtotime($filter_tanggal))];
    $chart_status = [];
    foreach ($jumlah_status as $status => $count) {
        $chart_status[$status] = [$count];
    }
    $chart_timeliness = [
        'Tepat waktu' => [$jumlah_waktu['Tepat waktu']],
        'Terlambat' => [$jumlah_waktu['Terlambat']],
    ];
}

// Handle export CSV
if ($export === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    $filename_period = $mode === 'bulanan' ? $filter_bulan : ($mode === 'mingguan' ? $report_start . '_' . $report_end : $filter_tanggal);
    header('Content-Disposition: attachment; filename=laporan_presensi_' . $filename_period . '.csv');
    $output = fopen('php://output', 'w');
    fwrite($output, "\xEF\xBB\xBF");
    fputcsv($output, ['NO', 'NIS', 'NAMA', 'KELAS', 'JENIS KELAMIN', 'TANGGAL', 'JAM MASUK', 'SESI', 'STATUS', 'KETEPATAN', 'METODE']);
    foreach ($laporan_data as $index => $row) {
        fputcsv($output, [
            $index + 1, $row['nis'], $row['nama'], $row['kelas'], $row['jenis_kelamin'],
            $row['tanggal'], $row['jam_masuk'], $row['sesi'] ?? '', $row['status'],
            $row['ketepatan'], $row['metode'],
        ]);
    }
    fclose($output);
    exit();
}

$base_url = '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Presensi - Sistem Presensi DTA</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    
    <style>
        .public-report .main-content { margin-left: 0; }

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
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .filter-row {
            display: flex;
            gap: 15px;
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
            margin-bottom: 8px;
            display: block;
            font-size: 13px;
        }

        .filter-group input,
        .filter-group select {
            border-radius: 6px;
            border: 1px solid #ddd;
            padding: 8px 12px;
            font-size: 13px;
            width: 100%;
        }

        .btn-filter, .btn-reset, .btn-export {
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

        .btn-export {
            background: #f39c12;
            color: white;
        }

        .btn-export:hover {
            background: #d68910;
            color: white;
        }

        .table-container {
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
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

        .status-badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: bold;
            display: inline-block;
        }

        .status-hadir {
            background: #d4edda;
            color: #155724;
        }

        .status-izin {
            background: #fff3cd;
            color: #856404;
        }

        .status-sakit {
            background: #d1ecf1;
            color: #0c5460;
        }

        .status-alpa {
            background: #f8d7da;
            color: #721c24;
        }

        .metode-badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: bold;
        }

        .metode-qr {
            background: #e8f4f8;
            color: #0c5460;
        }

        .metode-manual {
            background: #f0f0f0;
            color: #333;
        }

        .stats-box {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .stat-item {
            flex: 1;
            min-width: 150px;
            background: white;
            padding: 15px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            text-align: center;
        }

        .stat-item-title {
            font-size: 12px;
            color: #999;
            text-transform: uppercase;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .stat-item-value {
            font-size: 24px;
            font-weight: bold;
            color: #2d7a4a;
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

        @media print {
            .navbar, .sidebar, .filter-section, .page-header, .no-print {
                display: none !important;
            }

            .table {
                font-size: 11px;
            }

            .table thead th,
            .table tbody td {
                padding: 8px;
            }
        }

        @media (max-width: 768px) {
            .filter-row {
                flex-direction: column;
            }

            .filter-group {
                width: 100%;
            }

            .stats-box {
                flex-direction: column;
            }

            .stat-item {
                min-width: auto;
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
<body class="<?php echo $public_mode ? 'public-report' : ''; ?>">
    <div class="container-main">
        <?php if (!$public_mode): ?>
            <?php include 'includes/sidebar.php'; ?>
        <?php endif; ?>

        <div class="<?php echo $public_mode ? 'main-content public-report-content' : 'main-content'; ?>">
            <?php if (!$public_mode): ?>
                <?php include 'includes/navbar.php'; ?>
            <?php else: ?>
                <nav class="navbar navbar-dark bg-success mb-3">
                    <div class="container-fluid">
                        <span class="navbar-brand mb-0"><i class="fas fa-file-alt"></i> Laporan Presensi DTA</span>
                        <a class="btn btn-outline-light btn-sm" href="login.php">Login</a>
                    </div>
                </nav>
                <div class="alert alert-warning mx-3">
                    Laporan ini dapat dilihat publik. Data presensi siswa ditampilkan tanpa login.
                    <a href="laporan_tabungan_qurban.php" class="alert-link">Lihat laporan Tabungan Qurban</a>.
                </div>
            <?php endif; ?>

            <div class="content">
                <!-- Page Header -->
                <div class="page-header">
                    <h2>
                        <i class="fas fa-file-alt"></i> Laporan Presensi
                    </h2>
                    <p class="mb-0 mt-2">
                        Periode:
                        <?php if ($mode === 'bulanan'): ?>
                            <?php echo htmlspecialchars($filter_bulan, ENT_QUOTES, 'UTF-8'); ?>
                        <?php elseif ($mode === 'mingguan'): ?>
                            <?php echo displayDate($report_start); ?> – <?php echo displayDate($report_end); ?>
                        <?php else: ?>
                            <?php echo displayDate($filter_tanggal); ?>
                        <?php endif; ?>
                    </p>
                </div>

                <?php if ($report_error !== ''): ?>
                    <div class="alert alert-danger"><?php echo sanitize($report_error); ?></div>
                <?php endif; ?>

                <!-- Filter Section -->
                <div class="filter-section">
                    <form method="GET" action="laporan.php" class="needs-validation" novalidate>
                        <div class="filter-row">
                            <div class="filter-group">
                                <label for="mode">Jenis Laporan</label>
                                <select id="mode" name="mode">
                                    <option value="harian" <?php echo $mode === 'harian' ? 'selected' : ''; ?>>Harian</option>
                                    <option value="mingguan" <?php echo $mode === 'mingguan' ? 'selected' : ''; ?>>Mingguan</option>
                                    <option value="bulanan" <?php echo $mode === 'bulanan' ? 'selected' : ''; ?>>Bulanan</option>
                                </select>
                            </div>

                            <div class="filter-group" id="daily-date-filter" style="<?php echo $mode !== 'bulanan' ? '' : 'display: none;'; ?>">
                                <label for="tanggal"><?php echo $mode === 'mingguan' ? 'Pilih tanggal dalam minggu' : 'Tanggal'; ?></label>
                                <input 
                                    type="date" 
                                    id="tanggal" 
                                    name="tanggal" 
                                    value="<?php echo sanitize($filter_tanggal); ?>"
                                >
                            </div>

                            <div class="filter-group" id="monthly-date-filter" style="<?php echo $mode === 'bulanan' ? '' : 'display: none;'; ?>">
                                <label for="bulan">Bulan</label>
                                <input type="month" id="bulan" name="bulan" value="<?php echo sanitize($filter_bulan); ?>">
                            </div>

                            <div class="filter-group">
                                <label for="kelas">Kelas</label>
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

                            <div class="filter-group">
                                <label for="siswa">Cari Siswa</label>
                                <input 
                                    type="text" 
                                    id="siswa" 
                                    name="siswa" 
                                    placeholder="Nama atau NIS"
                                    value="<?php echo sanitize($filter_siswa); ?>"
                                >
                            </div>

                            <div class="filter-group">
                                <label for="status">Status</label>
                                <select id="status" name="status">
                                    <option value="">-- Semua Status --</option>
                                    <option value="Hadir" <?php echo $filter_status === 'Hadir' ? 'selected' : ''; ?>>Hadir</option>
                                    <option value="Izin" <?php echo $filter_status === 'Izin' ? 'selected' : ''; ?>>Izin</option>
                                    <option value="Sakit" <?php echo $filter_status === 'Sakit' ? 'selected' : ''; ?>>Sakit</option>
                                    <option value="Alpa" <?php echo $filter_status === 'Alpa' ? 'selected' : ''; ?>>Alpa</option>
                                </select>
                            </div>

                            <div style="display: flex; gap: 10px;">
                                <button type="submit" class="btn-filter">
                                    <i class="fas fa-search"></i> Filter
                                </button>
                                <a href="laporan.php" class="btn-reset">
                                    <i class="fas fa-redo"></i> Reset
                                </a>
                            </div>
                        </div>
                    </form>
                </div>

                <section class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="fas fa-chart-pie"></i> Rekap Kehadiran Per Siswa</h5>
                    </div>
                    <div class="card-body">
                        <p class="text-muted">Persentase dihitung dari jumlah catatan presensi siswa pada periode terpilih. Filter status hanya memengaruhi detail dan diagram, bukan rekap per siswa.</p>
                        <?php if (!empty($rekap_siswa)): ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>No</th>
                                            <th>NIS</th>
                                            <th>Nama</th>
                                            <th>Kelas</th>
                                            <th>Total Catatan</th>
                                            <th>Kehadiran (%)</th>
                                            <th>Hadir (jumlah)</th>
                                            <th>Izin (jumlah / %)</th>
                                            <th>Sakit (jumlah / %)</th>
                                            <th>Alpa (jumlah / %)</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($rekap_siswa as $index => $rekap): ?>
                                            <tr>
                                                <td><?php echo $index + 1; ?></td>
                                                <td><?php echo sanitize($rekap['nis']); ?></td>
                                                <td><?php echo sanitize($rekap['nama']); ?></td>
                                                <td><?php echo sanitize($rekap['kelas']); ?></td>
                                                <td><?php echo $rekap['total']; ?></td>
                                                <td><?php echo number_format($rekap['hadir_persen'], 1); ?>%</td>
                                                <td><?php echo $rekap['hadir']; ?></td>
                                                <td><?php echo $rekap['izin']; ?> <small class="text-muted">(<?php echo number_format($rekap['izin_persen'], 1); ?>%)</small></td>
                                                <td><?php echo $rekap['sakit']; ?> <small class="text-muted">(<?php echo number_format($rekap['sakit_persen'], 1); ?>%)</small></td>
                                                <td><?php echo $rekap['alpa']; ?> <small class="text-muted">(<?php echo number_format($rekap['alpa_persen'], 1); ?>%)</small></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="text-center text-muted py-3">Tidak ada siswa yang cocok dengan filter kelas atau pencarian.</div>
                        <?php endif; ?>
                    </div>
                </section>

                <!-- Statistics -->
                <div class="stats-box">
                    <div class="stat-item">
                        <div class="stat-item-title">Total Presensi</div>
                        <div class="stat-item-value"><?php echo count($laporan_data); ?></div>
                    </div>

                    <div class="stat-item">
                        <div class="stat-item-title">Hadir</div>
                        <div class="stat-item-value" style="color: #27ae60;"><?php echo $jumlah_status['Hadir']; ?></div>
                    </div>

                    <div class="stat-item">
                        <div class="stat-item-title">Izin</div>
                        <div class="stat-item-value" style="color: #f39c12;"><?php echo $jumlah_status['Izin']; ?></div>
                    </div>

                    <div class="stat-item">
                        <div class="stat-item-title">Sakit</div>
                        <div class="stat-item-value" style="color: #3498db;"><?php echo $jumlah_status['Sakit']; ?></div>
                    </div>

                    <div class="stat-item">
                        <div class="stat-item-title">Alpa</div>
                        <div class="stat-item-value" style="color: #e74c3c;"><?php echo $jumlah_status['Alpa']; ?></div>
                    </div>

                    <?php if ((int)$pengaturan['pelacakan_waktu_aktif'] === 1): ?>
                        <div class="stat-item">
                            <div class="stat-item-title">Tepat Waktu</div>
                            <div class="stat-item-value" style="color: #27ae60;"><?php echo $jumlah_waktu['Tepat waktu']; ?></div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-item-title">Terlambat</div>
                            <div class="stat-item-value" style="color: #e74c3c;"><?php echo $jumlah_waktu['Terlambat']; ?></div>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if ((int)$pengaturan['pelacakan_waktu_aktif'] === 1 && $jumlah_waktu['Sesi belum dipilih'] > 0): ?>
                    <div class="alert alert-warning">
                        <?php echo $jumlah_waktu['Sesi belum dipilih']; ?> presensi Hadir belum memiliki sesi. Edit datanya di menu Kelola Presensi agar masuk ke rekap tepat waktu/terlambat.
                    </div>
                <?php endif; ?>

                <div class="row g-3 mb-4">
                    <div class="col-lg-<?php echo (int)$pengaturan['pelacakan_waktu_aktif'] === 1 ? '8' : '12'; ?>">
                        <div class="card card-body">
                            <h5>
                                <?php if ($mode === 'bulanan'): ?>
                                    Grafik Presensi Harian — <?php echo htmlspecialchars($filter_bulan, ENT_QUOTES, 'UTF-8'); ?>
                                <?php elseif ($mode === 'mingguan'): ?>
                                    Grafik Presensi Mingguan
                                <?php else: ?>
                                    Grafik Status Presensi
                                <?php endif; ?>
                            </h5>
                            <canvas id="attendanceChart" aria-label="Diagram status presensi" role="img"></canvas>
                        </div>
                    </div>
                    <?php if ((int)$pengaturan['pelacakan_waktu_aktif'] === 1): ?>
                        <div class="col-lg-4">
                            <div class="card card-body">
                                <h5>Ketepatan Waktu</h5>
                                <canvas id="timelinessChart" aria-label="Diagram tepat waktu dan terlambat" role="img"></canvas>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Export Buttons -->
                <div style="margin-bottom: 20px; display: flex; gap: 10px; flex-wrap: wrap;">
                    <a href="?mode=<?php echo urlencode($mode); ?>&tanggal=<?php echo urlencode($filter_tanggal); ?>&bulan=<?php echo urlencode($filter_bulan); ?>&kelas=<?php echo urlencode($filter_kelas); ?>&siswa=<?php echo urlencode($filter_siswa); ?>&status=<?php echo urlencode($filter_status); ?>&export=csv" class="btn-export" style="text-decoration: none;">
                        <i class="fas fa-download"></i> Export CSV
                    </a>
                    <button type="button" class="btn-export" onclick="window.print()" style="cursor: pointer;">
                        <i class="fas fa-print"></i> Cetak
                    </button>
                </div>

                <!-- Table -->
                <div class="table-container">
                    <?php if (!empty($laporan_data)): ?>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th style="width: 5%">No</th>
                                        <th style="width: 12%">NIS</th>
                                        <th style="width: 20%">Nama</th>
                                        <th style="width: 10%">Kelas</th>
                                        <th style="width: 10%">Jenis Kelamin</th>
                                        <th style="width: 10%">Jam Masuk</th>
                                        <th style="width: 8%">Sesi</th>
                                        <th style="width: 10%">Status</th>
                                        <?php if ((int)$pengaturan['pelacakan_waktu_aktif'] === 1): ?>
                                            <th style="width: 12%">Ketepatan</th>
                                        <?php endif; ?>
                                        <th style="width: 10%">Metode</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($laporan_data as $index => $row): ?>
                                        <tr>
                                            <td><?php echo $index + 1; ?></td>
                                            <td>
                                                <strong><?php echo sanitize($row['nis']); ?></strong>
                                            </td>
                                            <td>
                                                <?php echo sanitize($row['nama']); ?>
                                            </td>
                                            <td>
                                                <?php echo sanitize($row['kelas']); ?>
                                            </td>
                                            <td>
                                                <?php echo sanitize($row['jenis_kelamin']); ?>
                                            </td>
                                            <td>
                                                <?php echo displayTime($row['jam_masuk']); ?>
                                            </td>
                                            <td><?php echo sanitize($row['sesi'] ?? '—'); ?></td>
                                            <td>
                                                <span class="status-badge status-<?php echo strtolower(str_replace(' ', '', $row['status'])); ?>">
                                                    <?php echo sanitize($row['status']); ?>
                                                </span>
                                            </td>
                                            <?php if ((int)$pengaturan['pelacakan_waktu_aktif'] === 1): ?>
                                                <td>
                                                    <?php if ($row['ketepatan'] === 'Tepat waktu'): ?>
                                                        <span class="badge bg-success">Tepat waktu</span>
                                                    <?php elseif ($row['ketepatan'] === 'Terlambat'): ?>
                                                        <span class="badge bg-danger">Terlambat</span>
                                                    <?php elseif ($row['ketepatan'] !== ''): ?>
                                                        <span class="badge bg-secondary">Sesi belum dipilih</span>
                                                    <?php else: ?>
                                                        <span class="text-muted">—</span>
                                                    <?php endif; ?>
                                                </td>
                                            <?php endif; ?>
                                            <td>
                                                <span class="metode-badge metode-<?php echo strtolower(str_replace(' ', '', $row['metode'])); ?>">
                                                    <?php echo sanitize($row['metode']); ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-inbox"></i>
                            <p>Tidak ada data presensi untuk periode <?php echo displayDate($report_start); ?> sampai <?php echo displayDate($report_end); ?></p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <?php include 'includes/footer.php'; ?>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        const reportMode = document.getElementById('mode');
        const dailyFilter = document.getElementById('daily-date-filter');
        const monthlyFilter = document.getElementById('monthly-date-filter');
        const dailyDate = document.getElementById('tanggal');
        const monthDate = document.getElementById('bulan');

        reportMode.addEventListener('change', function() {
            const isMonthly = this.value === 'bulanan';
            dailyFilter.style.display = isMonthly ? 'none' : '';
            monthlyFilter.style.display = isMonthly ? '' : 'none';
            dailyDate.disabled = isMonthly;
            monthDate.disabled = !isMonthly;
            dailyFilter.querySelector('label').textContent = this.value === 'mingguan'
                ? 'Pilih tanggal dalam minggu'
                : 'Tanggal';
        });
        dailyDate.disabled = reportMode.value === 'bulanan';
        monthDate.disabled = reportMode.value !== 'bulanan';

        const chartLabels = <?php echo json_encode($chart_labels, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
        const statusSeries = <?php echo json_encode($chart_status, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
        const timingSeries = <?php echo json_encode($chart_timeliness, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
        const statusColors = { Hadir: '#27ae60', Izin: '#f39c12', Sakit: '#3498db', Alpa: '#e74c3c' };
        const isPeriodChart = reportMode.value !== 'harian';

        new Chart(document.getElementById('attendanceChart'), {
            type: 'bar',
            data: {
                labels: chartLabels,
                datasets: Object.keys(statusSeries).map((status) => ({
                    label: status,
                    data: statusSeries[status],
                    backgroundColor: statusColors[status],
                    borderColor: statusColors[status],
                    borderWidth: 1
                }))
            },
            options: {
                responsive: true,
                scales: isPeriodChart
                    ? { x: { stacked: true }, y: { stacked: true, beginAtZero: true, ticks: { precision: 0 } } }
                    : { y: { beginAtZero: true, ticks: { precision: 0 } } },
                plugins: { legend: { position: 'bottom' } }
            }
        });

        const timingCanvas = document.getElementById('timelinessChart');
        if (timingCanvas) {
            new Chart(timingCanvas, {
                type: isPeriodChart ? 'line' : 'bar',
                data: {
                    labels: chartLabels,
                    datasets: [
                        { label: 'Tepat waktu', data: timingSeries['Tepat waktu'], borderColor: '#27ae60', backgroundColor: '#27ae60', tension: 0.25 },
                        { label: 'Terlambat', data: timingSeries['Terlambat'], borderColor: '#e74c3c', backgroundColor: '#e74c3c', tension: 0.25 }
                    ]
                },
                options: {
                    responsive: true,
                    scales: isPeriodChart ? { y: { beginAtZero: true, ticks: { precision: 0 } } } : {},
                    plugins: { legend: { position: 'bottom' } }
                }
            });
        }
    </script>
</body>
</html>

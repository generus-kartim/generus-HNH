<?php
session_start();
require_once 'config/database.php';
date_default_timezone_set('Asia/Jakarta');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    header('Allow: GET');
    exit('Halaman laporan hanya dapat digunakan untuk melihat data.');
}

$search = isset($_GET['cari']) && is_string($_GET['cari']) ? trim($_GET['cari']) : '';
$search = substr($search, 0, 100);
$filterMonth = isset($_GET['bulan']) && is_string($_GET['bulan']) ? trim($_GET['bulan']) : '';
$filterClass = isset($_GET['kelas']) && is_string($_GET['kelas']) ? trim($_GET['kelas']) : '';
if ($filterMonth !== '' && (!preg_match('/^\d{4}-\d{2}$/', $filterMonth)
    || !checkdate((int)substr($filterMonth, 5, 2), 1, (int)substr($filterMonth, 0, 4)))) {
    $filterMonth = '';
}

$where = ["s.status = 'aktif'"];
$params = [];
if ($search !== '') {
    $where[] = '(s.nama LIKE :nama OR s.nis LIKE :nis)';
    $params[':nama'] = '%' . $search . '%';
    $params[':nis'] = '%' . $search . '%';
}
if ($filterClass !== '') {
    $where[] = 's.kelas = :kelas';
    $params[':kelas'] = $filterClass;
}
if ($filterMonth !== '') {
    $monthStart = $filterMonth . '-01';
    $monthEnd = date('Y-m-t', strtotime($monthStart));
    $where[] = 't.tanggal BETWEEN :month_start AND :month_end';
    $params[':month_start'] = $monthStart;
    $params[':month_end'] = $monthEnd;
}
$whereSql = implode(' AND ', $where);

try {
    $classStmt = $pdo->query("SELECT DISTINCT kelas FROM siswa WHERE status = 'aktif' ORDER BY kelas");
    $classes = $classStmt->fetchAll(PDO::FETCH_COLUMN);

    $summaryStmt = $pdo->prepare("
        SELECT s.id, s.nis, s.nama, s.kelas,
               COALESCE(SUM(t.nominal), 0) AS saldo,
               COUNT(t.id) AS jumlah_setoran
        FROM siswa s
        LEFT JOIN tabungan_qurban t ON t.siswa_id = s.id
        " . ($filterMonth !== '' ? "AND t.tanggal BETWEEN :month_start AND :month_end" : '') . "
        WHERE s.status = 'aktif'
        " . ($search !== '' ? "AND (s.nama LIKE :nama OR s.nis LIKE :nis)" : '') . "
        " . ($filterClass !== '' ? "AND s.kelas = :kelas" : '') . "
        GROUP BY s.id, s.nis, s.nama, s.kelas
        ORDER BY s.kelas, s.nama
    ");
    $summaryStmt->execute($params);
    $studentTotals = $summaryStmt->fetchAll(PDO::FETCH_ASSOC);

    $transactionStmt = $pdo->prepare("
        SELECT t.tanggal, t.nominal, t.catatan, s.nis, s.nama, s.kelas
        FROM tabungan_qurban t
        JOIN siswa s ON s.id = t.siswa_id
        WHERE " . $whereSql . "
        ORDER BY t.tanggal DESC, t.id DESC
        LIMIT 1000
    ");
    $transactionStmt->execute($params);
    $transactions = $transactionStmt->fetchAll(PDO::FETCH_ASSOC);

    $transactionSummaryStmt = $pdo->prepare("
        SELECT COUNT(*), COALESCE(SUM(t.nominal), 0)
        FROM tabungan_qurban t
        JOIN siswa s ON s.id = t.siswa_id
        WHERE " . $whereSql
    );
    $transactionSummaryStmt->execute($params);
    [$transactionCount, $filteredTotal] = $transactionSummaryStmt->fetch(PDO::FETCH_NUM);
    $transactionCount = (int)$transactionCount;
    $filteredTotal = (float)$filteredTotal;
} catch (PDOException $e) {
    error_log('Laporan publik tabungan qurban gagal dimuat: ' . $e->getMessage());
    http_response_code(500);
    exit('Laporan tabungan qurban tidak dapat dimuat.');
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Tabungan Qurban - Presensi DTA</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-success">
    <div class="container">
        <span class="navbar-brand"><i class="fas fa-hand-holding-heart"></i> Laporan Tabungan Qurban</span>
        <div class="d-flex gap-2">
            <a class="btn btn-outline-light btn-sm" href="laporan.php">Laporan Presensi</a>
            <a class="btn btn-outline-light btn-sm" href="login.php">Login</a>
        </div>
    </div>
</nav>
<main class="container py-4">
    <div class="alert alert-warning">
        Laporan ini dapat dilihat publik dan menampilkan nama siswa, kelas, saldo, serta riwayat setoran.
    </div>

    <section class="card mb-4">
        <div class="card-body">
            <h1 class="h4">Rekap Saldo per Siswa</h1>
            <form method="GET" class="row g-2 align-items-end mb-3">
                <div class="col-md-4">
                    <label class="form-label" for="cari">Cari nama atau NIS</label>
                    <input class="form-control" id="cari" name="cari" value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="kelas">Kelas</label>
                    <select class="form-select" id="kelas" name="kelas">
                        <option value="">Semua kelas</option>
                        <?php foreach ($classes as $class): ?>
                            <option value="<?php echo htmlspecialchars($class, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $filterClass === $class ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($class, ENT_QUOTES, 'UTF-8'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="bulan">Bulan setoran</label>
                    <input class="form-control" type="month" id="bulan" name="bulan" value="<?php echo htmlspecialchars($filterMonth, ENT_QUOTES, 'UTF-8'); ?>">
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button class="btn btn-success" type="submit">Filter</button>
                    <a class="btn btn-outline-secondary" href="laporan_tabungan_qurban.php">Reset</a>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-striped align-middle">
                    <thead><tr><th>Nama Siswa</th><th>NIS</th><th>Kelas</th><th>Jumlah Setoran</th><th>Total Tabungan</th></tr></thead>
                    <tbody>
                    <?php foreach ($studentTotals as $total): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($total['nama'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo htmlspecialchars($total['nis'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo htmlspecialchars($total['kelas'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo (int)$total['jumlah_setoran']; ?></td>
                            <td class="fw-semibold">Rp <?php echo number_format((float)$total['saldo'], 0, ',', '.'); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$studentTotals): ?><tr><td colspan="5" class="text-center text-muted">Data siswa tidak ditemukan.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <section class="card">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <h2 class="h5 mb-0">Riwayat Setoran</h2>
                <strong><?php echo $transactionCount; ?> setoran · Total: Rp <?php echo number_format($filteredTotal, 0, ',', '.'); ?></strong>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead><tr><th>Tanggal</th><th>Nama Siswa</th><th>NIS</th><th>Kelas</th><th>Nominal</th><th>Catatan</th></tr></thead>
                    <tbody>
                    <?php foreach ($transactions as $transaction): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($transaction['tanggal'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo htmlspecialchars($transaction['nama'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo htmlspecialchars($transaction['nis'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo htmlspecialchars($transaction['kelas'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td>Rp <?php echo number_format((float)$transaction['nominal'], 0, ',', '.'); ?></td>
                            <td><?php echo htmlspecialchars($transaction['catatan'] ?? '—', ENT_QUOTES, 'UTF-8'); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$transactions): ?><tr><td colspan="6" class="text-center text-muted">Belum ada setoran yang sesuai filter.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
            <?php if ($transactionCount > count($transactions)): ?><p class="text-muted mb-0">Menampilkan <?php echo count($transactions); ?> dari <?php echo $transactionCount; ?> setoran. Gunakan filter untuk mempersempit hasil.</p><?php endif; ?>
        </div>
    </section>
</main>
</body>
</html>

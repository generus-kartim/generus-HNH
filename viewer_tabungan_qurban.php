<?php
session_start();
require_once 'config/database.php';

if (empty($_SESSION['parent_account_id']) || empty($_SESSION['parent_student_id'])) {
    header('Location: login_orang_tua.php');
    exit();
}

$stmt = $pdo->prepare("
    SELECT s.id, s.nis, s.nama, s.kelas
    FROM akun_orang_tua a
    JOIN siswa s ON s.id = a.siswa_id
    WHERE a.id = ? AND a.siswa_id = ? AND a.aktif = 1 AND s.status = 'aktif'
    LIMIT 1
");
$stmt->execute([$_SESSION['parent_account_id'], $_SESSION['parent_student_id']]);
$student = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$student) {
    session_unset();
    session_destroy();
    header('Location: login_orang_tua.php');
    exit();
}

$stmt = $pdo->prepare("
    SELECT COALESCE(SUM(nominal), 0)
    FROM tabungan_qurban
    WHERE siswa_id = ?
");
$stmt->execute([$student['id']]);
$balance = (float)$stmt->fetchColumn();

$stmt = $pdo->prepare("
    SELECT tanggal, nominal, catatan
    FROM tabungan_qurban
    WHERE siswa_id = ?
    ORDER BY tanggal DESC, id DESC
");
$stmt->execute([$student['id']]);
$transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
$monthly = [];
foreach ($transactions as $transaction) {
    $month = substr($transaction['tanggal'], 0, 7);
    $monthly[$month] = ($monthly[$month] ?? 0) + (float)$transaction['nominal'];
}
krsort($monthly);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Tabungan Qurban — <?php echo htmlspecialchars($student['nama'], ENT_QUOTES, 'UTF-8'); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>body{background:#f3f7f4}.balance-card{background:linear-gradient(135deg,#2d7a4a,#1e5233);color:#fff;border:0}.balance{font-size:2rem;font-weight:700}</style>
</head>
<body>
<nav class="navbar navbar-dark bg-success">
    <div class="container">
        <span class="navbar-brand"><i class="fas fa-hand-holding-heart"></i> Tabungan Qurban</span>
        <a class="btn btn-outline-light btn-sm" href="logout.php">Keluar</a>
    </div>
</nav>
<main class="container py-4">
    <div class="mb-4">
        <h1 class="h3 mb-1"><?php echo htmlspecialchars($student['nama'], ENT_QUOTES, 'UTF-8'); ?></h1>
        <div class="text-muted">NIS <?php echo htmlspecialchars($student['nis'], ENT_QUOTES, 'UTF-8'); ?> · Kelas <?php echo htmlspecialchars($student['kelas'], ENT_QUOTES, 'UTF-8'); ?></div>
    </div>
    <div class="card balance-card mb-4">
        <div class="card-body">
            <div>Total Tabungan Terkumpul</div>
            <div class="balance">Rp <?php echo number_format($balance, 0, ',', '.'); ?></div>
        </div>
    </div>

    <section class="card mb-4">
        <div class="card-body">
            <h2 class="h5">Rekap per Bulan</h2>
            <div class="table-responsive">
                <table class="table table-striped mb-0">
                    <thead><tr><th>Bulan</th><th>Total Setoran</th></tr></thead>
                    <tbody>
                    <?php foreach ($monthly as $month => $amount): ?>
                        <tr><td><?php echo htmlspecialchars($month, ENT_QUOTES, 'UTF-8'); ?></td><td>Rp <?php echo number_format($amount, 0, ',', '.'); ?></td></tr>
                    <?php endforeach; ?>
                    <?php if (!$monthly): ?><tr><td colspan="2" class="text-center text-muted">Belum ada setoran tercatat.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <section class="card">
        <div class="card-body">
            <h2 class="h5">Riwayat Setoran</h2>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead><tr><th>Tanggal</th><th>Nominal</th><th>Catatan</th></tr></thead>
                    <tbody>
                    <?php foreach ($transactions as $transaction): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($transaction['tanggal'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td>Rp <?php echo number_format((float)$transaction['nominal'], 0, ',', '.'); ?></td>
                            <td><?php echo htmlspecialchars($transaction['catatan'] ?? '—', ENT_QUOTES, 'UTF-8'); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$transactions): ?><tr><td colspan="3" class="text-center text-muted">Belum ada transaksi tabungan.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</main>
</body>
</html>

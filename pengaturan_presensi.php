<?php
session_start();
require_once 'config/database.php';
require_once 'functions.php';

checkLogin();
if ($_SESSION['role'] !== 'admin') {
    redirectWithMessage('dashboard.php', 'danger', 'Hanya admin yang dapat mengubah pengaturan presensi.');
}

$error_message = '';
$success_message = '';

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $tolerance = filter_var($_POST['toleransi_menit'] ?? null, FILTER_VALIDATE_INT);
        $startTimes = [
            'Pagi' => trim($_POST['jam_pagi'] ?? ''),
            'Sore' => trim($_POST['jam_sore'] ?? ''),
            'Malam' => trim($_POST['jam_malam'] ?? ''),
        ];

        if ($tolerance === false || $tolerance < 0 || $tolerance > 120) {
            throw new InvalidArgumentException('Toleransi harus antara 0 sampai 120 menit.');
        }

        foreach ($startTimes as $session => $time) {
            if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $time)) {
                throw new InvalidArgumentException('Jam mulai sesi ' . $session . ' tidak valid.');
            }
        }

        $stmt = $pdo->prepare("
            UPDATE pengaturan_presensi
            SET pelacakan_waktu_aktif = ?, toleransi_menit = ?,
                jam_pagi = ?, jam_sore = ?, jam_malam = ?
            WHERE id = 1
        ");
        $stmt->execute([
            isset($_POST['pelacakan_waktu_aktif']) ? 1 : 0,
            $tolerance,
            $startTimes['Pagi'] . ':00',
            $startTimes['Sore'] . ':00',
            $startTimes['Malam'] . ':00',
        ]);
        $success_message = 'Pengaturan presensi berhasil disimpan.';
    }

    $settings = getPengaturanPresensi($pdo);
} catch (InvalidArgumentException $e) {
    $error_message = $e->getMessage();
    $settings = getPengaturanPresensi($pdo);
} catch (PDOException $e) {
    error_log('Pengaturan presensi gagal: ' . $e->getMessage());
    $error_message = 'Pengaturan tidak dapat dimuat atau disimpan. Pastikan migrasi database sudah dijalankan.';
    $settings = [
        'pelacakan_waktu_aktif' => 0,
        'toleransi_menit' => 5,
        'jam_pagi' => '07:00:00',
        'jam_sore' => '15:00:00',
        'jam_malam' => '18:30:00',
    ];
}

$base_url = '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan Presensi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="container-main">
        <?php include 'includes/sidebar.php'; ?>
        <div class="main-content">
            <?php include 'includes/navbar.php'; ?>
            <main class="content">
                <div class="page-header mb-4">
                    <h2><i class="fas fa-clock"></i> Pengaturan Presensi</h2>
                    <p>Atur jam mulai sesi dan aktifkan perhitungan tepat waktu atau terlambat.</p>
                </div>

                <?php if ($success_message !== ''): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($success_message, ENT_QUOTES, 'UTF-8'); ?></div>
                <?php endif; ?>
                <?php if ($error_message !== ''): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error_message, ENT_QUOTES, 'UTF-8'); ?></div>
                <?php endif; ?>

                <form method="POST" class="card card-body">
                    <div class="form-check form-switch mb-4">
                        <input class="form-check-input" type="checkbox" role="switch" id="pelacakan_waktu_aktif"
                               name="pelacakan_waktu_aktif" value="1"
                               <?php echo (int)$settings['pelacakan_waktu_aktif'] === 1 ? 'checked' : ''; ?>>
                        <label class="form-check-label fw-semibold" for="pelacakan_waktu_aktif">
                            Aktifkan laporan tepat waktu / terlambat
                        </label>
                    </div>

                    <div class="row g-3">
                        <?php foreach (['Pagi' => 'jam_pagi', 'Sore' => 'jam_sore', 'Malam' => 'jam_malam'] as $label => $field): ?>
                            <div class="col-md-4">
                                <label class="form-label" for="<?php echo $field; ?>">Jam mulai sesi <?php echo $label; ?></label>
                                <input class="form-control" type="time" id="<?php echo $field; ?>" name="<?php echo $field; ?>"
                                       value="<?php echo htmlspecialchars(substr($settings[$field], 0, 5), ENT_QUOTES, 'UTF-8'); ?>" required>
                            </div>
                        <?php endforeach; ?>
                        <div class="col-md-4">
                            <label class="form-label" for="toleransi_menit">Toleransi tepat waktu (menit)</label>
                            <input class="form-control" type="number" min="0" max="120" id="toleransi_menit"
                                   name="toleransi_menit" value="<?php echo (int)$settings['toleransi_menit']; ?>" required>
                            <div class="form-text">Default 5 menit setelah jam mulai.</div>
                        </div>
                    </div>

                    <div class="alert alert-info mt-4 mb-3">
                        Petugas memilih sesi saat mencatat presensi. Siswa Hadir sampai batas toleransi dihitung tepat waktu; setelahnya dihitung terlambat.
                    </div>
                    <button type="submit" class="btn btn-success align-self-start"><i class="fas fa-save"></i> Simpan Pengaturan</button>
                </form>
            </main>
            <?php include 'includes/footer.php'; ?>
        </div>
    </div>
</body>
</html>

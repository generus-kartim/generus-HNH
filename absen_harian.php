<?php
/**
 * File: absen_harian.php
 * Deskripsi: Presensi harian dengan ceklis untuk kelas Pra PAUD dan PAUD
 */

session_start();
require_once 'config/database.php';
require_once 'functions.php';

checkLogin();
date_default_timezone_set('Asia/Jakarta');
$session_schedule = getPengaturanPresensi($pdo);

$selected_date = validateInput($_POST['tanggal'] ?? $_GET['tanggal'] ?? getTodayDate());
$selected_class = validateInput($_POST['kelas'] ?? $_GET['kelas'] ?? '');
$selected_session = validateInput($_POST['sesi'] ?? $_GET['sesi'] ?? '');
$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $checked_ids = isset($_POST['siswa_id']) && is_array($_POST['siswa_id'])
        ? array_map('intval', $_POST['siswa_id'])
        : [];

    if (empty($selected_class) || empty($selected_date) || !in_array($selected_session, ['Pagi', 'Sore', 'Malam'], true)) {
        $error_message = 'Kelas, tanggal, dan sesi harus dipilih.';
    } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $selected_date)) {
        $error_message = 'Format tanggal tidak valid.';
    } else {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("SELECT id FROM siswa WHERE kelas = ? AND status = 'aktif'");
            $stmt->execute([$selected_class]);
            $class_student_ids = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
            $valid_checked_ids = array_values(array_intersect($checked_ids, $class_student_ids));

            $upsert_hadir = $pdo->prepare(
                "INSERT INTO presensi (siswa_id, tanggal, jam_masuk, sesi, status, metode)
                 VALUES (?, ?, ?, ?, 'Hadir', 'Manual')
                 ON DUPLICATE KEY UPDATE
                    jam_masuk = VALUES(jam_masuk),
                    sesi = VALUES(sesi),
                    status = IF(status IN ('Izin', 'Sakit'), status, 'Hadir'),
                    metode = IF(status IN ('Izin', 'Sakit'), metode, 'Manual')"
            );
            $upsert_alpa = $pdo->prepare(
                "INSERT INTO presensi (siswa_id, tanggal, jam_masuk, sesi, status, metode)
                 VALUES (?, ?, ?, ?, 'Alpa', 'Manual')
                 ON DUPLICATE KEY UPDATE
                    sesi = VALUES(sesi),
                    status = IF(status IN ('Izin', 'Sakit'), status, 'Alpa'),
                    metode = IF(status IN ('Izin', 'Sakit'), metode, 'Manual')"
            );
            $current_time = getCurrentTime();

            foreach ($class_student_ids as $student_id) {
                if (in_array($student_id, $valid_checked_ids, true)) {
                    $upsert_hadir->execute([$student_id, $selected_date, $current_time, $selected_session]);
                } else {
                    $upsert_alpa->execute([$student_id, $selected_date, $current_time, $selected_session]);
                }
            }

            $pdo->commit();
            $success_message = 'Presensi kelas ' . htmlspecialchars($selected_class, ENT_QUOTES, 'UTF-8') . ' untuk ' . displayDate($selected_date) . ' berhasil disimpan.';
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error_message = 'Gagal menyimpan presensi. Silakan coba lagi.';
        }
    }
}

try {
    $stmt = $pdo->query("SELECT DISTINCT kelas FROM siswa WHERE status = 'aktif' AND UPPER(kelas) LIKE '%PAUD%' ORDER BY kelas");
    $kelas_list = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $siswa_list = [];
    $status_presensi = [];
    if ($selected_class !== '') {
        $stmt = $pdo->prepare("SELECT id, nis, nama FROM siswa WHERE kelas = ? AND status = 'aktif' ORDER BY nama");
        $stmt->execute([$selected_class]);
        $siswa_list = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $stmt = $pdo->prepare("SELECT siswa_id, status FROM presensi WHERE tanggal = ?");
        $stmt->execute([$selected_date]);
        $status_presensi = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $status_presensi[(int)$row['siswa_id']] = $row['status'];
        }
    }
} catch (PDOException $e) {
    $kelas_list = [];
    $siswa_list = [];
    $status_presensi = [];
    $error_message = 'Data kelas tidak dapat dimuat.';
}

$base_url = '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Absen Harian PAUD - Sistem Presensi DTA</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .page-header { background: linear-gradient(135deg, #2d7a4a, #1e5233); color: white; padding: 24px; border-radius: 8px; margin-bottom: 20px; }
        .page-header h1 { margin: 0; font-size: 26px; font-weight: 700; }
        .page-header p { margin: 6px 0 0; opacity: .9; }
        .filter-card, .attendance-card { background: white; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,.1); padding: 20px; margin-bottom: 20px; }
        .student-row { display: flex; align-items: center; gap: 14px; padding: 13px 8px; border-bottom: 1px solid #eee; cursor: pointer; }
        .student-row:last-child { border-bottom: 0; }
        .student-row:hover { background: #f7fbf8; }
        .student-row input { width: 20px; height: 20px; accent-color: #2d7a4a; }
        .student-name { font-weight: 600; color: #26342b; }
        .student-nis { color: #6c757d; font-size: 13px; }
        .empty-state { color: #6c757d; text-align: center; padding: 35px 10px; }
    </style>
</head>
<body>
    <?php include 'includes/navbar.php'; ?>
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-2"><?php include 'includes/sidebar.php'; ?></div>
            <main class="col-md-10">
                <div class="page-header">
                    <h1><i class="fas fa-list-check"></i> Absen Harian PAUD</h1>
                    <p>Ceklis siswa yang hadir. Saat disimpan, siswa yang tidak dicentang otomatis berstatus Alpa dan tetap dapat diubah menjadi Hadir, Izin, atau Sakit.</p>
                </div>

                <?php if ($success_message): ?><div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo $success_message; ?></div><?php endif; ?>
                <?php if ($error_message): ?><div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error_message); ?></div><?php endif; ?>

                <form method="GET" class="filter-card">
                    <div class="row g-3 align-items-end">
                        <div class="col-md-5">
                            <label class="form-label fw-semibold" for="kelas">Kelas</label>
                            <select class="form-select" id="kelas" name="kelas" required>
                                <option value="">-- Pilih Kelas --</option>
                                <?php foreach ($kelas_list as $kelas): ?>
                                    <option value="<?php echo htmlspecialchars($kelas); ?>" <?php echo $selected_class === $kelas ? 'selected' : ''; ?>><?php echo htmlspecialchars($kelas); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold" for="tanggal">Tanggal</label>
                            <input class="form-control" type="date" id="tanggal" name="tanggal" value="<?php echo htmlspecialchars($selected_date); ?>" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold" for="sesi">Sesi</label>
                            <select class="form-select" id="sesi" name="sesi" required>
                                <option value="">-- Pilih Sesi --</option>
                                <?php foreach (['Pagi', 'Sore', 'Malam'] as $session): ?>
                                    <option value="<?php echo $session; ?>" <?php echo $selected_session === $session ? 'selected' : ''; ?>>
                                        <?php echo $session; ?> (<?php echo htmlspecialchars(substr($session_schedule['jam_' . strtolower($session)], 0, 5)); ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3"><button class="btn btn-success w-100" type="submit"><i class="fas fa-users"></i> Tampilkan Siswa</button></div>
                    </div>
                </form>

                <?php if ($selected_class !== ''): ?>
                    <form method="POST" class="attendance-card">
                        <input type="hidden" name="kelas" value="<?php echo htmlspecialchars($selected_class); ?>">
                        <input type="hidden" name="tanggal" value="<?php echo htmlspecialchars($selected_date); ?>">
                        <input type="hidden" name="sesi" value="<?php echo htmlspecialchars($selected_session); ?>">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div><h5 class="mb-1">Daftar Siswa Kelas <?php echo htmlspecialchars($selected_class); ?> — Sesi <?php echo htmlspecialchars($selected_session); ?></h5><small class="text-muted"><?php echo displayDate($selected_date); ?></small></div>
                            <button type="button" class="btn btn-outline-success btn-sm" id="checkAll"><i class="fas fa-check-double"></i> Ceklis Semua</button>
                        </div>
                        <?php if (empty($siswa_list)): ?>
                            <div class="empty-state">Belum ada siswa aktif di kelas ini.</div>
                        <?php else: ?>
                            <?php foreach ($siswa_list as $siswa): ?>
                                <?php $status_siswa = $status_presensi[(int)$siswa['id']] ?? ''; ?>
                                <label class="student-row">
                                    <input type="checkbox" name="siswa_id[]" value="<?php echo (int)$siswa['id']; ?>" <?php echo $status_siswa === 'Hadir' ? 'checked' : ''; ?>>
                                    <span>
                                        <span class="student-name"><?php echo htmlspecialchars($siswa['nama']); ?></span><br>
                                        <span class="student-nis"><?php echo htmlspecialchars($siswa['nis']); ?></span>
                                        <?php if ($status_siswa !== '' && $status_siswa !== 'Hadir'): ?>
                                            <span class="badge <?php echo $status_siswa === 'Alpa' ? 'bg-danger' : ($status_siswa === 'Sakit' ? 'bg-warning text-dark' : 'bg-primary'); ?> ms-2"><?php echo htmlspecialchars($status_siswa); ?></span>
                                        <?php endif; ?>
                                    </span>
                                </label>
                            <?php endforeach; ?>
                            <button class="btn btn-success w-100 mt-4" type="submit"><i class="fas fa-save"></i> Simpan Kehadiran &amp; Alpa</button>
                        <?php endif; ?>
                    </form>
                <?php endif; ?>
            </main>
        </div>
    </div>
    <script>
        document.getElementById('checkAll')?.addEventListener('click', function () {
            const checkboxes = document.querySelectorAll('input[name="siswa_id[]"]');
            const shouldCheck = Array.from(checkboxes).some((checkbox) => !checkbox.checked);
            checkboxes.forEach((checkbox) => checkbox.checked = shouldCheck);
            this.innerHTML = shouldCheck ? '<i class="fas fa-square"></i> Batalkan Semua' : '<i class="fas fa-check-double"></i> Ceklis Semua';
        });
    </script>
</body>
</html>

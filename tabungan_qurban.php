<?php
session_start();
require_once 'config/database.php';
require_once 'functions.php';

checkLogin();
date_default_timezone_set('Asia/Jakarta');

if (empty($_SESSION['csrf_tabungan'])) {
    $_SESSION['csrf_tabungan'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf_tabungan'];
$success_message = '';
$error_message = '';

function validQurbanDate($date) {
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        return false;
    }
    return checkdate((int)substr($date, 5, 2), (int)substr($date, 8, 2), (int)substr($date, 0, 4));
}

function qurbanPostString($key) {
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $postedCsrf = $_POST['csrf_token'] ?? '';
        if (!is_string($postedCsrf) || !hash_equals($csrf, $postedCsrf)) {
            throw new InvalidArgumentException('Sesi formulir tidak valid. Muat ulang halaman dan coba lagi.');
        }

        $action = qurbanPostString('action');
        if ($action === 'simpan_setoran') {
            $studentId = filter_var($_POST['siswa_id'] ?? null, FILTER_VALIDATE_INT);
            $date = qurbanPostString('tanggal');
            $amountInput = str_replace(',', '.', qurbanPostString('nominal'));
            $note = qurbanPostString('catatan');

            if (!$studentId || !validQurbanDate($date)) {
                throw new InvalidArgumentException('Pilih siswa dan tanggal yang valid.');
            }
            if (!preg_match('/^\d+(?:\.\d{1,2})?$/', $amountInput) || (float)$amountInput <= 0 || (float)$amountInput > 9999999999.99) {
                throw new InvalidArgumentException('Nominal setoran harus lebih dari Rp0 dan maksimal Rp9.999.999.999,99.');
            }
            if (strlen($note) > 255) {
                throw new InvalidArgumentException('Catatan maksimal 255 karakter.');
            }

            $studentStmt = $pdo->prepare("SELECT id FROM siswa WHERE id = ? AND status = 'aktif'");
            $studentStmt->execute([$studentId]);
            if (!$studentStmt->fetchColumn()) {
                throw new InvalidArgumentException('Siswa tidak ditemukan atau tidak aktif.');
            }

            $stmt = $pdo->prepare("
                INSERT INTO tabungan_qurban (siswa_id, tanggal, nominal, catatan, created_by, updated_by)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$studentId, $date, $amountInput, $note !== '' ? $note : null, $_SESSION['user_id'], $_SESSION['user_id']]);
            $success_message = 'Setoran tabungan berhasil dicatat.';
        } elseif ($action === 'ubah_setoran') {
            $transactionId = filter_var($_POST['transaksi_id'] ?? null, FILTER_VALIDATE_INT);
            $date = qurbanPostString('tanggal');
            $amountInput = str_replace(',', '.', qurbanPostString('nominal'));
            $note = qurbanPostString('catatan');

            if (!$transactionId || !validQurbanDate($date)) {
                throw new InvalidArgumentException('Data transaksi atau tanggal tidak valid.');
            }
            if (!preg_match('/^\d+(?:\.\d{1,2})?$/', $amountInput) || (float)$amountInput <= 0 || (float)$amountInput > 9999999999.99) {
                throw new InvalidArgumentException('Nominal setoran harus lebih dari Rp0 dan maksimal Rp9.999.999.999,99.');
            }
            if (strlen($note) > 255) {
                throw new InvalidArgumentException('Catatan maksimal 255 karakter.');
            }

            $stmt = $pdo->prepare("
                UPDATE tabungan_qurban
                SET tanggal = ?, nominal = ?, catatan = ?, updated_by = ?
                WHERE id = ?
            ");
            $stmt->execute([$date, $amountInput, $note !== '' ? $note : null, $_SESSION['user_id'], $transactionId]);
            if ($stmt->rowCount() === 0) {
                $exists = $pdo->prepare("SELECT id FROM tabungan_qurban WHERE id = ?");
                $exists->execute([$transactionId]);
                if (!$exists->fetchColumn()) {
                    throw new InvalidArgumentException('Transaksi tidak ditemukan.');
                }
            }
            $success_message = 'Transaksi tabungan berhasil diperbarui.';
        } elseif ($action === 'hapus_setoran') {
            $transactionId = filter_var($_POST['transaksi_id'] ?? null, FILTER_VALIDATE_INT);
            if (!$transactionId) {
                throw new InvalidArgumentException('Transaksi tidak valid.');
            }
            $stmt = $pdo->prepare("DELETE FROM tabungan_qurban WHERE id = ?");
            $stmt->execute([$transactionId]);
            if ($stmt->rowCount() === 0) {
                throw new InvalidArgumentException('Transaksi tidak ditemukan.');
            }
            $success_message = 'Transaksi tabungan berhasil dihapus.';
        } elseif ($action === 'buat_akun_orang_tua' || $action === 'reset_akun_orang_tua') {
            if ($_SESSION['role'] !== 'admin') {
                throw new InvalidArgumentException('Hanya admin yang dapat mengelola akun viewer orang tua.');
            }

            $studentId = filter_var($_POST['siswa_id'] ?? null, FILTER_VALIDATE_INT);
            $username = qurbanPostString('username');
            $password = $_POST['password'] ?? '';
            $password = is_string($password) ? $password : '';
            if (!$studentId || !preg_match('/^[A-Za-z0-9._-]{3,50}$/', $username)) {
                throw new InvalidArgumentException('Pilih siswa dan masukkan username 3–50 karakter (huruf, angka, titik, garis bawah, atau strip).');
            }
            if (strlen($password) < 8 || strlen($password) > 72) {
                throw new InvalidArgumentException('Password viewer harus terdiri dari 8 sampai 72 karakter.');
            }

            $studentStmt = $pdo->prepare("SELECT id FROM siswa WHERE id = ? AND status = 'aktif'");
            $studentStmt->execute([$studentId]);
            if (!$studentStmt->fetchColumn()) {
                throw new InvalidArgumentException('Siswa aktif tidak ditemukan.');
            }

            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            if ($action === 'buat_akun_orang_tua') {
                $stmt = $pdo->prepare("INSERT INTO akun_orang_tua (siswa_id, username, password_hash) VALUES (?, ?, ?)");
                $stmt->execute([$studentId, $username, $passwordHash]);
                $success_message = 'Akun viewer orang tua berhasil dibuat. Sampaikan username dan password kepada orang tua secara pribadi.';
            } else {
                $stmt = $pdo->prepare("UPDATE akun_orang_tua SET username = ?, password_hash = ?, aktif = 1 WHERE siswa_id = ?");
                $stmt->execute([$username, $passwordHash, $studentId]);
                if ($stmt->rowCount() === 0) {
                    $exists = $pdo->prepare("SELECT id FROM akun_orang_tua WHERE siswa_id = ?");
                    $exists->execute([$studentId]);
                    if (!$exists->fetchColumn()) {
                        throw new InvalidArgumentException('Akun orang tua tidak ditemukan.');
                    }
                }
                $success_message = 'Username/password viewer berhasil diperbarui dan akun diaktifkan.';
            }
        } elseif ($action === 'nonaktifkan_akun_orang_tua') {
            if ($_SESSION['role'] !== 'admin') {
                throw new InvalidArgumentException('Hanya admin yang dapat mengelola akun viewer orang tua.');
            }
            $accountId = filter_var($_POST['akun_id'] ?? null, FILTER_VALIDATE_INT);
            if (!$accountId) {
                throw new InvalidArgumentException('Akun tidak valid.');
            }
            $stmt = $pdo->prepare("UPDATE akun_orang_tua SET aktif = 0 WHERE id = ?");
            $stmt->execute([$accountId]);
            $success_message = 'Akun viewer orang tua dinonaktifkan.';
        } else {
            throw new InvalidArgumentException('Aksi tidak dikenali.');
        }
    } catch (InvalidArgumentException $e) {
        $error_message = $e->getMessage();
    } catch (PDOException $e) {
        error_log('Transaksi tabungan qurban gagal: ' . $e->getMessage());
        $error_message = 'Data gagal disimpan. Periksa apakah migrasi tabungan qurban sudah dijalankan dan username belum dipakai.';
    }

    if ($success_message !== '') {
        $_SESSION['tabungan_qurban_flash'] = $success_message;
        header('Location: tabungan_qurban.php');
        exit();
    }
}

$success_message = $_SESSION['tabungan_qurban_flash'] ?? '';
unset($_SESSION['tabungan_qurban_flash']);
$search = isset($_GET['cari']) && is_string($_GET['cari']) ? trim($_GET['cari']) : '';
$filterMonth = isset($_GET['bulan']) && is_string($_GET['bulan']) ? trim($_GET['bulan']) : '';
$filterClass = isset($_GET['kelas']) && is_string($_GET['kelas']) ? trim($_GET['kelas']) : '';
if ($filterMonth !== '' && (!preg_match('/^\d{4}-\d{2}$/', $filterMonth)
    || !checkdate((int)substr($filterMonth, 5, 2), 1, (int)substr($filterMonth, 0, 4)))) {
    $filterMonth = '';
}

try {
    $studentsStmt = $pdo->query("SELECT id, nis, nama, kelas FROM siswa WHERE status = 'aktif' ORDER BY kelas, nama");
    $students = $studentsStmt->fetchAll(PDO::FETCH_ASSOC);

    $where = ['1 = 1'];
    $params = [];
    if ($search !== '') {
        $where[] = '(s.nama LIKE :search OR s.nis LIKE :search)';
        $params[':search'] = '%' . $search . '%';
    }
    if ($filterClass !== '') {
        $where[] = 's.kelas = :kelas';
        $params[':kelas'] = $filterClass;
    }
    if ($filterMonth !== '') {
        $where[] = "DATE_FORMAT(t.tanggal, '%Y-%m') = :bulan";
        $params[':bulan'] = $filterMonth;
    }

    $query = "
        SELECT t.id, t.siswa_id, t.tanggal, t.nominal, t.catatan, t.created_at,
               s.nis, s.nama, s.kelas
        FROM tabungan_qurban t
        JOIN siswa s ON s.id = t.siswa_id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY t.tanggal DESC, t.id DESC
        LIMIT 500
    ";
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $summaryStmt = $pdo->prepare("
        SELECT COALESCE(SUM(t.nominal), 0), COUNT(*)
        FROM tabungan_qurban t
        JOIN siswa s ON s.id = t.siswa_id
        WHERE " . implode(' AND ', $where)
    );
    $summaryStmt->execute($params);
    [$filteredTotal, $filteredCount] = $summaryStmt->fetch(PDO::FETCH_NUM);
    $filteredTotal = (float)$filteredTotal;
    $filteredCount = (int)$filteredCount;

    $totalsStmt = $pdo->query("
        SELECT s.id, s.nis, s.nama, s.kelas, COALESCE(SUM(t.nominal), 0) AS saldo,
               a.id AS akun_id, a.username AS akun_username, a.aktif AS akun_aktif
        FROM siswa s
        LEFT JOIN tabungan_qurban t ON t.siswa_id = s.id
        LEFT JOIN akun_orang_tua a ON a.siswa_id = s.id
        WHERE s.status = 'aktif'
        GROUP BY s.id, s.nis, s.nama, s.kelas, a.id, a.username, a.aktif
        ORDER BY s.kelas, s.nama
    ");
    $studentTotals = $totalsStmt->fetchAll(PDO::FETCH_ASSOC);
    $classStmt = $pdo->query("SELECT DISTINCT kelas FROM siswa WHERE status = 'aktif' ORDER BY kelas");
    $classes = $classStmt->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    error_log('Data tabungan qurban gagal dimuat: ' . $e->getMessage());
    http_response_code(500);
    exit('Data tabungan tidak dapat dimuat. Pastikan migrasi tabungan qurban sudah dijalankan.');
}

$base_url = '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tabungan Qurban - Presensi DTA</title>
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
                <h2><i class="fas fa-hand-holding-heart"></i> Tabungan Qurban</h2>
                <p class="mb-0">Catat setoran siswa, pantau saldo, dan sediakan laporan khusus orang tua.</p>
            </div>

            <?php if ($success_message !== ''): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success_message, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>
            <?php if ($error_message !== ''): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error_message, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>

            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <div class="card card-body h-100">
                        <h5><i class="fas fa-plus-circle text-success"></i> Catat Setoran</h5>
                        <form method="POST">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8'); ?>">
                            <input type="hidden" name="action" value="simpan_setoran">
                            <label class="form-label" for="student-search">Cari nama siswa</label>
                            <input class="form-control" id="student-search" type="search" placeholder="Ketik nama siswa..." autocomplete="off" aria-controls="student-search-results" aria-autocomplete="list" required>
                            <input type="hidden" id="siswa_id" name="siswa_id">
                            <div class="list-group mb-3" id="student-search-results" role="listbox"></div>
                            <div class="form-text mb-3">Pilih nama dari hasil pencarian agar setoran tercatat pada siswa yang benar.</div>
                            <div class="row">
                                <div class="col-sm-6 mb-3">
                                    <label class="form-label" for="tanggal-setoran">Tanggal</label>
                                    <input class="form-control" type="date" id="tanggal-setoran" name="tanggal" value="<?php echo date('Y-m-d'); ?>" required>
                                </div>
                                <div class="col-sm-6 mb-3">
                                    <label class="form-label" for="nominal-setoran">Nominal (Rp)</label>
                                    <input class="form-control" type="number" id="nominal-setoran" name="nominal" min="1" max="9999999999.99" step="0.01" required>
                                </div>
                            </div>
                            <label class="form-label" for="catatan-setoran">Catatan (opsional)</label>
                            <input class="form-control mb-3" type="text" id="catatan-setoran" name="catatan" maxlength="255">
                            <button class="btn btn-success" type="submit"><i class="fas fa-save"></i> Simpan Setoran</button>
                        </form>
                    </div>
                </div>

                <?php if ($_SESSION['role'] === 'admin'): ?>
                    <div class="col-md-6">
                        <div class="card card-body h-100">
                            <h5><i class="fas fa-user-shield text-primary"></i> Buat Akun Viewer Orang Tua</h5>
                            <p class="text-muted">Satu akun hanya dapat melihat laporan tabungan siswa yang ditautkan. Berikan kredensial kepada orang tua secara pribadi.</p>
                            <form method="POST">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8'); ?>">
                                <input type="hidden" name="action" value="buat_akun_orang_tua">
                                <label class="form-label" for="akun-siswa">Siswa</label>
                                <select class="form-select mb-3" id="akun-siswa" name="siswa_id" required>
                                    <option value="">-- Pilih Siswa --</option>
                                    <?php foreach ($students as $student): ?>
                                        <option value="<?php echo (int)$student['id']; ?>"><?php echo htmlspecialchars($student['nama'] . ' — ' . $student['nis'], ENT_QUOTES, 'UTF-8'); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <label class="form-label" for="akun-username">Username</label>
                                <input class="form-control mb-3" id="akun-username" name="username" minlength="3" maxlength="50" pattern="[A-Za-z0-9._-]+" required>
                                <label class="form-label" for="akun-password">Password awal (min. 8 karakter)</label>
                                <input class="form-control mb-3" type="password" id="akun-password" name="password" minlength="8" maxlength="72" autocomplete="new-password" required>
                                <button class="btn btn-primary" type="submit"><i class="fas fa-user-plus"></i> Buat Akun</button>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <section class="card mb-4">
                <div class="card-body">
                    <h5><i class="fas fa-wallet"></i> Rekap Saldo per Siswa</h5>
                    <div class="table-responsive">
                        <table class="table table-striped align-middle">
                            <thead><tr><th>Siswa</th><th>Kelas</th><th>Total Tabungan</th><?php if ($_SESSION['role'] === 'admin'): ?><th>Akun Viewer</th><th>Aksi Akun</th><?php endif; ?></tr></thead>
                            <tbody>
                            <?php foreach ($studentTotals as $total): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($total['nama'] . ' (' . $total['nis'] . ')', ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars($total['kelas'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td class="fw-bold">Rp <?php echo number_format((float)$total['saldo'], 0, ',', '.'); ?></td>
                                    <?php if ($_SESSION['role'] === 'admin'): ?>
                                        <td>
                                            <?php if ($total['akun_id']): ?>
                                                <?php echo htmlspecialchars($total['akun_username'], ENT_QUOTES, 'UTF-8'); ?>
                                                <span class="badge bg-<?php echo (int)$total['akun_aktif'] === 1 ? 'success' : 'secondary'; ?>">
                                                    <?php echo (int)$total['akun_aktif'] === 1 ? 'Aktif' : 'Nonaktif'; ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="text-muted">Belum dibuat</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($total['akun_id']): ?>
                                                <form method="POST" class="d-flex flex-wrap gap-1">
                                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8'); ?>">
                                                    <input type="hidden" name="action" value="reset_akun_orang_tua">
                                                    <input type="hidden" name="siswa_id" value="<?php echo (int)$total['id']; ?>">
                                                    <input type="hidden" name="username" value="<?php echo htmlspecialchars($total['akun_username'], ENT_QUOTES, 'UTF-8'); ?>">
                                                    <input class="form-control form-control-sm" type="password" name="password" placeholder="Password baru" minlength="8" maxlength="72" required>
                                                    <button class="btn btn-sm btn-outline-primary" type="submit">Reset</button>
                                                </form>
                                                <?php if ((int)$total['akun_aktif'] === 1): ?>
                                                    <form method="POST" class="mt-1" onsubmit="return confirm('Nonaktifkan akun viewer siswa ini?')">
                                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8'); ?>">
                                                        <input type="hidden" name="action" value="nonaktifkan_akun_orang_tua">
                                                        <input type="hidden" name="akun_id" value="<?php echo (int)$total['akun_id']; ?>">
                                                        <button class="btn btn-sm btn-outline-danger" type="submit">Nonaktifkan</button>
                                                    </form>
                                                <?php endif; ?>
                                            <?php else: ?>—<?php endif; ?>
                                        </td>
                                    <?php endif; ?>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <section class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                        <h5 class="mb-0"><i class="fas fa-list"></i> Riwayat Setoran</h5>
                        <strong><?php echo $filteredCount; ?> setoran · Total pada hasil filter: Rp <?php echo number_format($filteredTotal, 0, ',', '.'); ?></strong>
                    </div>
                    <form method="GET" class="row g-2 mb-3">
                        <div class="col-md-4"><input class="form-control" name="cari" placeholder="Cari nama atau NIS" value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>"></div>
                        <div class="col-md-3">
                            <select class="form-select" name="kelas">
                                <option value="">Semua kelas</option>
                                <?php foreach ($classes as $class): ?>
                                    <option value="<?php echo htmlspecialchars($class, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $filterClass === $class ? 'selected' : ''; ?>><?php echo htmlspecialchars($class, ENT_QUOTES, 'UTF-8'); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3"><input class="form-control" type="month" name="bulan" value="<?php echo htmlspecialchars($filterMonth, ENT_QUOTES, 'UTF-8'); ?>"></div>
                        <div class="col-md-2 d-flex gap-2"><button class="btn btn-primary" type="submit">Filter</button><a class="btn btn-outline-secondary" href="tabungan_qurban.php">Reset</a></div>
                    </form>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead><tr><th>Tanggal</th><th>Siswa</th><th>Kelas</th><th>Nominal</th><th>Catatan</th><th>Aksi</th></tr></thead>
                            <tbody>
                            <?php foreach ($transactions as $transaction): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($transaction['tanggal'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars($transaction['nama'] . ' (' . $transaction['nis'] . ')', ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars($transaction['kelas'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td>Rp <?php echo number_format((float)$transaction['nominal'], 0, ',', '.'); ?></td>
                                    <td><?php echo htmlspecialchars($transaction['catatan'] ?? '—', ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td>
                                        <div class="d-flex gap-1">
                                            <button class="btn btn-sm btn-outline-primary edit-deposit" type="button"
                                                data-bs-toggle="modal" data-bs-target="#editDepositModal"
                                                data-id="<?php echo (int)$transaction['id']; ?>"
                                                data-date="<?php echo htmlspecialchars($transaction['tanggal'], ENT_QUOTES, 'UTF-8'); ?>"
                                                data-amount="<?php echo htmlspecialchars((string)$transaction['nominal'], ENT_QUOTES, 'UTF-8'); ?>"
                                                data-note="<?php echo htmlspecialchars($transaction['catatan'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">Edit</button>
                                            <form method="POST" onsubmit="return confirm('Hapus setoran ini? Saldo siswa akan ikut berubah.')">
                                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8'); ?>">
                                                <input type="hidden" name="action" value="hapus_setoran">
                                                <input type="hidden" name="transaksi_id" value="<?php echo (int)$transaction['id']; ?>">
                                                <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (!$transactions): ?><tr><td colspan="6" class="text-center text-muted">Belum ada transaksi yang cocok.</td></tr><?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php if (count($transactions) === 500): ?><p class="text-muted">Menampilkan maksimal 500 transaksi. Gunakan filter untuk mempersempit hasil.</p><?php endif; ?>
                </div>
            </section>
        </main>
        <?php include 'includes/footer.php'; ?>
    </div>
</div>

<div class="modal fade" id="editDepositModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Edit Setoran Tabungan</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="action" value="ubah_setoran">
                <input type="hidden" name="transaksi_id" id="edit-transaction-id">
                <label class="form-label" for="edit-date">Tanggal</label>
                <input class="form-control mb-3" type="date" name="tanggal" id="edit-date" required>
                <label class="form-label" for="edit-amount">Nominal (Rp)</label>
                <input class="form-control mb-3" type="number" name="nominal" id="edit-amount" min="1" max="9999999999.99" step="0.01" required>
                <label class="form-label" for="edit-note">Catatan</label>
                <input class="form-control" type="text" name="catatan" id="edit-note" maxlength="255">
            </div>
            <div class="modal-footer"><button class="btn btn-secondary" type="button" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary" type="submit">Simpan Perubahan</button></div>
        </form>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/script.js"></script>
<script>
    const searchInput = document.getElementById('student-search');
    const studentIdInput = document.getElementById('siswa_id');
    const studentSearchResults = document.getElementById('student-search-results');
    const students = <?php echo json_encode($students, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;

    searchInput.addEventListener('input', function() {
        studentIdInput.value = '';
        studentSearchResults.replaceChildren();
        const query = this.value.trim().toLocaleLowerCase();
        if (!query) {
            return;
        }

        const matches = students.filter((student) => student.nama.toLocaleLowerCase().includes(query)).slice(0, 10);
        if (matches.length === 0) {
            const emptyResult = document.createElement('div');
            emptyResult.className = 'list-group-item text-muted';
            emptyResult.textContent = 'Nama siswa tidak ditemukan.';
            studentSearchResults.appendChild(emptyResult);
            return;
        }

        matches.forEach((student) => {
            const result = document.createElement('button');
            result.type = 'button';
            result.className = 'list-group-item list-group-item-action';
            result.setAttribute('role', 'option');
            result.textContent = student.nama + ' — ' + student.kelas + ' (NIS ' + student.nis + ')';
            result.addEventListener('click', function() {
                searchInput.value = student.nama + ' — ' + student.kelas;
                studentIdInput.value = student.id;
                studentSearchResults.replaceChildren();
            });
            studentSearchResults.appendChild(result);
        });
    });

    searchInput.form.addEventListener('submit', function(event) {
        if (!studentIdInput.value) {
            event.preventDefault();
            searchInput.setCustomValidity('Cari dan pilih nama siswa dari hasil pencarian.');
            searchInput.reportValidity();
        }
    });
    searchInput.addEventListener('input', function() {
        searchInput.setCustomValidity('');
    });

    document.querySelectorAll('.edit-deposit').forEach((button) => {
        button.addEventListener('click', function() {
            document.getElementById('edit-transaction-id').value = this.dataset.id;
            document.getElementById('edit-date').value = this.dataset.date;
            document.getElementById('edit-amount').value = this.dataset.amount;
            document.getElementById('edit-note').value = this.dataset.note;
        });
    });
</script>
</body>
</html>

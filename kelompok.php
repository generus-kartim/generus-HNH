<?php
session_start();
require_once 'config/database.php';
require_once 'functions.php';
require_once 'includes/kelompok_data.php';

checkLogin();
if (($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('Halaman ini hanya dapat diakses admin.');
}

if (empty($_SESSION['csrf_kelompok'])) {
    $_SESSION['csrf_kelompok'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf_kelompok'];
$success = '';
$error = '';
$submittedFamilyForm = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $postedCsrf = $_POST['csrf_token'] ?? '';
        if (!is_string($postedCsrf) || !hash_equals($csrf, $postedCsrf)) {
            throw new InvalidArgumentException('Sesi formulir tidak valid. Muat ulang halaman dan coba lagi.');
        }
        $action = $_POST['action'] ?? '';
        if (!is_string($action)) {
            throw new InvalidArgumentException('Aksi tidak valid.');
        }

        if ($action === 'buat_kk') {
            $username = kelompok_text('username', 50, true);
            $password = $_POST['password'] ?? '';
            $password = is_string($password) ? $password : '';
            if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $username)) {
                throw new InvalidArgumentException('Username harus 3–50 karakter: huruf, angka, titik, garis bawah, atau strip.');
            }
            if (strlen($password) < 8 || strlen($password) > 72) {
                throw new InvalidArgumentException('Password awal harus terdiri dari 8 sampai 72 karakter.');
            }
            $pdo->beginTransaction();
            $pdo->exec("INSERT INTO kelompok_kk (status) VALUES ('aktif')");
            $kkId = (int)$pdo->lastInsertId();
            $parentStmt = $pdo->prepare("INSERT INTO kelompok_orang_tua (kk_id, nama) VALUES (?, '')");
            $parentStmt->execute([$kkId]);
            $accountStmt = $pdo->prepare('INSERT INTO akun_kelompok_orang_tua (kk_id, username, password_hash) VALUES (?, ?, ?)');
            $accountStmt->execute([$kkId, $username, password_hash($password, PASSWORD_DEFAULT)]);
            $pdo->commit();
            $success = 'Akun keluarga berhasil dibuat untuk KK nomor urut ' . $kkId . '. Sampaikan username dan password kepada orang tua secara pribadi.';
        } elseif ($action === 'simpan_data_kk') {
            $submittedFamilyForm = true;
            $kkId = filter_var($_POST['kk_id'] ?? null, FILTER_VALIDATE_INT);
            if (!$kkId || $kkId < 1) {
                throw new InvalidArgumentException('Nomor KK tidak valid.');
            }
            $data = kelompok_parse_family_form();
            kelompok_save_family($pdo, $kkId, $data);
            $success = 'Data KK, orang tua, dan anak berhasil disimpan.';
        } elseif ($action === 'reset_akun') {
            $kkId = filter_var($_POST['kk_id'] ?? null, FILTER_VALIDATE_INT);
            $username = kelompok_text('username', 50, true);
            $password = $_POST['password'] ?? '';
            $password = is_string($password) ? $password : '';
            if (!$kkId || !preg_match('/^[A-Za-z0-9._-]{3,50}$/', $username)
                || strlen($password) < 8 || strlen($password) > 72) {
                throw new InvalidArgumentException('Periksa kembali username dan password baru (minimal 8 karakter).');
            }
            $stmt = $pdo->prepare('UPDATE akun_kelompok_orang_tua SET username = ?, password_hash = ?, aktif = 1 WHERE kk_id = ?');
            $stmt->execute([$username, password_hash($password, PASSWORD_DEFAULT), $kkId]);
            if ($stmt->rowCount() === 0) {
                $exists = $pdo->prepare('SELECT id FROM akun_kelompok_orang_tua WHERE kk_id = ?');
                $exists->execute([$kkId]);
                if (!$exists->fetchColumn()) {
                    throw new InvalidArgumentException('Akun untuk KK tersebut tidak ditemukan.');
                }
            }
            $success = 'Username/password akun keluarga diperbarui dan akun diaktifkan.';
        } elseif ($action === 'nonaktifkan_akun') {
            $accountId = filter_var($_POST['akun_id'] ?? null, FILTER_VALIDATE_INT);
            if (!$accountId || $accountId < 1) {
                throw new InvalidArgumentException('Akun tidak valid.');
            }
            $stmt = $pdo->prepare('UPDATE akun_kelompok_orang_tua SET aktif = 0 WHERE id = ?');
            $stmt->execute([$accountId]);
            $success = 'Akun orang tua dinonaktifkan.';
        } else {
            throw new InvalidArgumentException('Aksi tidak dikenali.');
        }
    } catch (InvalidArgumentException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error = $e->getMessage();
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Kelola database kelompok gagal: ' . $e->getMessage());
        $error = 'Data gagal disimpan. Pastikan migrasi database kelompok sudah dijalankan dan username belum digunakan.';
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Kelola database kelompok gagal: ' . $e->getMessage());
        $error = 'Terjadi kesalahan saat menyimpan data kelompok.';
    }

    if ($success !== '') {
        $_SESSION['kelompok_flash'] = $success;
        $redirect = 'kelompok.php';
        if (($action ?? '') === 'simpan_data_kk') {
            $redirect .= '?id=' . (int)$kkId;
        }
        header('Location: ' . $redirect);
        exit();
    }
}

$success = $_SESSION['kelompok_flash'] ?? '';
unset($_SESSION['kelompok_flash']);
$editId = isset($_GET['id']) && is_string($_GET['id']) ? filter_var($_GET['id'], FILTER_VALIDATE_INT) : false;
$family = null;
$parent = [];
$children = [];
if ($editId) {
    $stmt = $pdo->prepare('
        SELECT k.id, k.id AS nomor_urut, k.status, p.nama, p.tanggal_lahir, p.alamat, p.pekerjaan, p.no_wa, p.status AS status_orang_tua
        FROM kelompok_kk k
        LEFT JOIN kelompok_orang_tua p ON p.kk_id = k.id
        WHERE k.id = ?
    ');
    $stmt->execute([$editId]);
    $family = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$family) {
        http_response_code(404);
        exit('Data KK tidak ditemukan.');
    }
    $parent = [
        'nama' => $family['nama'] ?? '',
        'tanggal_lahir' => $family['tanggal_lahir'] ?? '',
        'alamat' => $family['alamat'] ?? '',
        'pekerjaan' => $family['pekerjaan'] ?? '',
        'no_wa' => $family['no_wa'] ?? '',
        'status' => $family['status_orang_tua'] ?? 'aktif'
    ];
    $stmt = $pdo->prepare('SELECT * FROM kelompok_anak WHERE kk_id = ? ORDER BY id');
    $stmt->execute([$editId]);
    $children = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
if ($submittedFamilyForm && $family) {
    $postedForm = kelompok_posted_form_values();
    $family['status'] = $postedForm['status_kk'] ?: $family['status'];
    $parent = $postedForm['parent'];
    $children = $postedForm['children'];
}

$search = isset($_GET['cari']) && is_string($_GET['cari']) ? trim($_GET['cari']) : '';
$statusFilter = isset($_GET['status']) && is_string($_GET['status']) ? $_GET['status'] : '';
$validStatuses = array_keys(kelompok_status_options());
if (!in_array($statusFilter, $validStatuses, true)) {
    $statusFilter = '';
}
$where = ['1 = 1'];
$params = [];
if ($search !== '') {
    $where[] = '(CAST(k.id AS CHAR) = :kk OR p.nama LIKE :nama OR a.username LIKE :username)';
    $params[':kk'] = $search;
    $params[':nama'] = '%' . $search . '%';
    $params[':username'] = '%' . $search . '%';
}
if ($statusFilter !== '') {
    $where[] = 'k.status = :status';
    $params[':status'] = $statusFilter;
}
$stmt = $pdo->prepare('
    SELECT k.id, k.status, p.nama, a.id AS akun_id, a.username, a.aktif AS akun_aktif,
           COUNT(c.id) AS jumlah_anak
    FROM kelompok_kk k
    LEFT JOIN kelompok_orang_tua p ON p.kk_id = k.id
    LEFT JOIN akun_kelompok_orang_tua a ON a.kk_id = k.id
    LEFT JOIN kelompok_anak c ON c.kk_id = k.id
    WHERE ' . implode(' AND ', $where) . '
    GROUP BY k.id, k.status, p.nama, a.id, a.username, a.aktif
    ORDER BY k.id
');
$stmt->execute($params);
$families = $stmt->fetchAll(PDO::FETCH_ASSOC);
$base_url = '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Kelompok - Presensi DTA</title>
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
                <h2><i class="fas fa-people-roof"></i> Database Kelompok</h2>
                <p class="mb-0">Kelola data KK, orang tua, dan anak. Orang tua masuk dengan akun khusus untuk mengisi atau memperbarui KK masing-masing.</p>
                <p class="mt-2 mb-0"><a class="btn btn-sm btn-light" href="isi_database_kelompok.php">Buka link pengisian tanpa login</a> <small class="text-white">Link ini memberi akses lihat dan edit ke seluruh data kelompok. Bagikan hanya kepada pihak tepercaya.</small></p>
            </div>
            <?php if ($success !== ''): ?><div class="alert alert-success"><?php echo kelompok_escape($success); ?></div><?php endif; ?>
            <?php if ($error !== ''): ?><div class="alert alert-danger"><?php echo kelompok_escape($error); ?></div><?php endif; ?>

            <?php if ($family): ?>
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                    <h3 class="h5 mb-0">Edit Data KK No. <?php echo (int)$family['nomor_urut']; ?></h3>
                    <a class="btn btn-outline-secondary" href="kelompok.php">Kembali ke daftar</a>
                </div>
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo kelompok_escape($csrf); ?>">
                    <input type="hidden" name="action" value="simpan_data_kk">
                    <input type="hidden" name="kk_id" value="<?php echo (int)$family['id']; ?>">
                    <?php include 'includes/kelompok_form.php'; ?>
                    <button class="btn btn-primary mt-3" type="submit"><i class="fas fa-save"></i> Simpan Perubahan KK</button>
                </form>
            <?php else: ?>
                <div class="card mb-4">
                    <div class="card-body">
                        <h3 class="h5"><i class="fas fa-user-plus"></i> Buat Akun dan Nomor Urut KK</h3>
                        <p class="text-muted">Nomor urut KK dibuat otomatis. Orang tua menggunakan akun ini untuk mengisi data keluarga dari halaman khusus.</p>
                        <form method="POST" class="row g-3 align-items-end">
                            <input type="hidden" name="csrf_token" value="<?php echo kelompok_escape($csrf); ?>">
                            <input type="hidden" name="action" value="buat_kk">
                            <div class="col-md-4">
                                <label class="form-label" for="username">Username orang tua</label>
                                <input class="form-control" id="username" name="username" minlength="3" maxlength="50" pattern="[A-Za-z0-9._-]+" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="password">Password awal (minimal 8 karakter)</label>
                                <input class="form-control" type="password" id="password" name="password" minlength="8" maxlength="72" autocomplete="new-password" required>
                            </div>
                            <div class="col-md-4"><button class="btn btn-success" type="submit"><i class="fas fa-key"></i> Buat Akun KK</button></div>
                        </form>
                    </div>
                </div>

                <section class="card">
                    <div class="card-body">
                        <h3 class="h5">Daftar KK</h3>
                        <form method="GET" class="row g-2 mb-3">
                            <div class="col-md-6"><input class="form-control" name="cari" value="<?php echo kelompok_escape($search); ?>" placeholder="Cari nomor urut, nama orang tua, atau username"></div>
                            <div class="col-md-3">
                                <select class="form-select" name="status">
                                    <option value="">Semua status KK</option>
                                    <?php foreach (kelompok_status_options() as $value => $label): ?>
                                        <option value="<?php echo kelompok_escape($value); ?>" <?php echo $statusFilter === $value ? 'selected' : ''; ?>><?php echo kelompok_escape($label); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3 d-flex gap-2"><button class="btn btn-primary" type="submit">Cari</button><a class="btn btn-outline-secondary" href="kelompok.php">Reset</a></div>
                        </form>
                        <div class="table-responsive">
                            <table class="table table-striped align-middle">
                                <thead><tr><th>No. Urut KK</th><th>Nama Orang Tua</th><th>Jumlah Anak</th><th>Status KK</th><th>Akun</th><th>Kelola</th></tr></thead>
                                <tbody>
                                <?php foreach ($families as $item): ?>
                                    <tr>
                                        <td><?php echo (int)$item['id']; ?></td>
                                        <td><?php echo kelompok_escape($item['nama'] ?: 'Belum diisi'); ?></td>
                                        <td><?php echo (int)$item['jumlah_anak']; ?></td>
                                        <td><?php echo kelompok_escape(kelompok_status_options()[$item['status']]); ?></td>
                                        <td>
                                            <?php if ($item['username']): ?>
                                                <?php echo kelompok_escape($item['username']); ?>
                                                <span class="badge bg-<?php echo (int)$item['akun_aktif'] ? 'success' : 'secondary'; ?>"><?php echo (int)$item['akun_aktif'] ? 'Aktif' : 'Nonaktif'; ?></span>
                                            <?php else: ?>Belum dibuat<?php endif; ?>
                                        </td>
                                        <td>
                                            <a class="btn btn-sm btn-outline-primary mb-1" href="kelompok.php?id=<?php echo (int)$item['id']; ?>">Edit Data</a>
                                            <?php if ($item['akun_id']): ?>
                                                <form method="POST" class="d-flex flex-wrap gap-1 mb-1">
                                                    <input type="hidden" name="csrf_token" value="<?php echo kelompok_escape($csrf); ?>">
                                                    <input type="hidden" name="action" value="reset_akun">
                                                    <input type="hidden" name="kk_id" value="<?php echo (int)$item['id']; ?>">
                                                    <input class="form-control form-control-sm" name="username" value="<?php echo kelompok_escape($item['username']); ?>" minlength="3" maxlength="50" pattern="[A-Za-z0-9._-]+" required aria-label="Username baru">
                                                    <input class="form-control form-control-sm" type="password" name="password" placeholder="Password baru" minlength="8" maxlength="72" required aria-label="Password baru">
                                                    <button class="btn btn-sm btn-outline-secondary" type="submit">Reset akun</button>
                                                </form>
                                                <?php if ((int)$item['akun_aktif']): ?>
                                                    <form method="POST" onsubmit="return confirm('Nonaktifkan akun orang tua untuk KK ini?')">
                                                        <input type="hidden" name="csrf_token" value="<?php echo kelompok_escape($csrf); ?>">
                                                        <input type="hidden" name="action" value="nonaktifkan_akun">
                                                        <input type="hidden" name="akun_id" value="<?php echo (int)$item['akun_id']; ?>">
                                                        <button class="btn btn-sm btn-outline-danger" type="submit">Nonaktifkan akun</button>
                                                    </form>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (!$families): ?><tr><td colspan="6" class="text-center text-muted">Belum ada data KK yang cocok.</td></tr><?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </section>
            <?php endif; ?>
        </main>
        <?php include 'includes/footer.php'; ?>
    </div>
</div>
</body>
</html>

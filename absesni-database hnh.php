<?php
session_start();
require_once 'config/database.php';
require_once 'includes/kelompok_data.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: GET, POST');
    exit('Metode permintaan tidak diizinkan.');
}

if (empty($_SESSION['csrf_kelompok_public'])) {
    $_SESSION['csrf_kelompok_public'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf_kelompok_public'];
$success = $_SESSION['kelompok_public_flash'] ?? '';
unset($_SESSION['kelompok_public_flash']);
$error = '';
$submittedFamilyForm = false;
$showNewFamilyForm = isset($_GET['baru']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $postedCsrf = $_POST['csrf_token'] ?? '';
        if (!is_string($postedCsrf) || !hash_equals($csrf, $postedCsrf)) {
            throw new InvalidArgumentException('Sesi formulir tidak valid. Muat ulang halaman dan coba lagi.');
        }

        $action = $_POST['action'] ?? '';
        if ($action !== 'simpan_data_kk') {
            throw new InvalidArgumentException('Aksi tidak dikenali.');
        }

        $submittedFamilyForm = true;
        $postedId = $_POST['kk_id'] ?? '';
        if (!is_string($postedId)) {
            throw new InvalidArgumentException('Nomor KK tidak valid.');
        }
        $kkId = null;
        if ($postedId !== '') {
            $kkId = filter_var($postedId, FILTER_VALIDATE_INT);
            if (!$kkId || $kkId < 1) {
                throw new InvalidArgumentException('Nomor KK tidak valid.');
            }
        } else {
            $showNewFamilyForm = true;
        }

        $kkId = kelompok_save_family($pdo, $kkId, kelompok_parse_family_form());
        $_SESSION['kelompok_public_flash'] = 'Data keluarga berhasil disimpan.';
        header('Location: isi_database_kelompok.php?id=' . (int)$kkId);
        exit();
    } catch (InvalidArgumentException $e) {
        $error = $e->getMessage();
    } catch (PDOException $e) {
        error_log('Form publik database kelompok gagal menyimpan: ' . $e->getMessage());
        $error = 'Data belum dapat disimpan. Periksa isian dan coba kembali.';
    } catch (Throwable $e) {
        error_log('Form publik database kelompok gagal menyimpan: ' . $e->getMessage());
        $error = 'Terjadi kesalahan saat menyimpan data keluarga.';
    }
}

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
if ($submittedFamilyForm) {
    $postedForm = kelompok_posted_form_values();
    $family = $family ?? ['status' => 'aktif'];
    $family['status'] = $postedForm['status_kk'] ?: ($family['status'] ?? 'aktif');
    $parent = $postedForm['parent'];
    $children = $postedForm['children'];
}

try {
    $stmt = $pdo->query('
        SELECT k.id, k.status, p.nama, COUNT(c.id) AS jumlah_anak
        FROM kelompok_kk k
        LEFT JOIN kelompok_orang_tua p ON p.kk_id = k.id
        LEFT JOIN kelompok_anak c ON c.kk_id = k.id
        GROUP BY k.id, k.status, p.nama
        ORDER BY k.id
    ');
    $families = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Data publik database kelompok gagal dimuat: ' . $e->getMessage());
    http_response_code(500);
    exit('Data kelompok tidak dapat dimuat.');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Isi Database Kelompok - Presensi DTA</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>body{background:#f3f7f4}.content-card{border:0;box-shadow:0 8px 28px #173d2b12}</style>
</head>
<body>
<nav class="navbar navbar-dark bg-success">
    <div class="container">
        <span class="navbar-brand"><i class="fas fa-people-roof"></i> Isi Database Kelompok</span>
        <a class="btn btn-outline-light btn-sm" href="login.php">Login staf</a>
    </div>
</nav>
<main class="container py-4">
    <div class="alert alert-warning">
        <strong>Akses umum:</strong> siapa pun yang memiliki link ini dapat melihat dan mengubah semua data keluarga di halaman ini.
        Pastikan link hanya dibagikan kepada pihak yang dipercaya.
    </div>
    <?php if ($success !== ''): ?><div class="alert alert-success"><?php echo kelompok_escape($success); ?></div><?php endif; ?>
    <?php if ($error !== ''): ?><div class="alert alert-danger"><?php echo kelompok_escape($error); ?></div><?php endif; ?>

    <section class="card content-card mb-4">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <h1 class="h4 mb-0"><?php echo $family ? 'Edit Data KK No. ' . (int)$family['nomor_urut'] : 'Daftar Data Keluarga'; ?></h1>
                <?php if ($family): ?>
                    <a class="btn btn-outline-secondary" href="isi_database_kelompok.php?baru=1">Buat Data KK Baru</a>
                <?php else: ?>
                    <a class="btn btn-success" href="isi_database_kelompok.php?baru=1"><i class="fas fa-plus"></i> Isi Data KK Baru</a>
                <?php endif; ?>
            </div>
            <?php if ($family): ?>
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo kelompok_escape($csrf); ?>">
                    <input type="hidden" name="action" value="simpan_data_kk">
                    <input type="hidden" name="kk_id" value="<?php echo (int)$family['id']; ?>">
                    <?php include 'includes/kelompok_form.php'; ?>
                    <button class="btn btn-success mt-3" type="submit"><i class="fas fa-save"></i> Simpan Data Keluarga</button>
                </form>
            <?php elseif ($showNewFamilyForm): ?>
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo kelompok_escape($csrf); ?>">
                    <input type="hidden" name="action" value="simpan_data_kk">
                    <input type="hidden" name="kk_id" value="">
                    <?php include 'includes/kelompok_form.php'; ?>
                    <button class="btn btn-success mt-3" type="submit"><i class="fas fa-save"></i> Simpan Data KK Baru</button>
                </form>
            <?php else: ?>
                <p class="text-muted mb-0">Pilih data KK dari daftar untuk mengubahnya, atau buat KK baru.</p>
            <?php endif; ?>
        </div>
    </section>

    <section class="card content-card">
        <div class="card-body">
            <h2 class="h5">Semua Data KK</h2>
            <div class="table-responsive">
                <table class="table table-striped align-middle">
                    <thead><tr><th>No. Urut KK</th><th>Nama Orang Tua</th><th>Jumlah Anak</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody>
                    <?php foreach ($families as $item): ?>
                        <tr>
                            <td><?php echo (int)$item['id']; ?></td>
                            <td><?php echo kelompok_escape($item['nama'] ?: 'Belum diisi'); ?></td>
                            <td><?php echo (int)$item['jumlah_anak']; ?></td>
                            <td><?php echo kelompok_escape(kelompok_status_options()[$item['status']]); ?></td>
                            <td><a class="btn btn-sm btn-outline-primary" href="isi_database_kelompok.php?id=<?php echo (int)$item['id']; ?>">Isi / Edit</a></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$families): ?><tr><td colspan="5" class="text-center text-muted">Belum ada data KK.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</main>
<?php $base_url = ''; include 'includes/footer.php'; ?>

<?php
session_start();
require_once 'config/database.php';
require_once 'includes/kelompok_data.php';

$account = kelompok_require_parent($pdo);
$kkId = (int)$account['kk_id'];
if (empty($_SESSION['csrf_kelompok_portal'])) {
    $_SESSION['csrf_kelompok_portal'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf_kelompok_portal'];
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
        if ($action !== 'simpan_data_kk') {
            throw new InvalidArgumentException('Aksi tidak dikenali.');
        }
        $postedKkId = filter_var($_POST['kk_id'] ?? null, FILTER_VALIDATE_INT);
        if ($postedKkId !== $kkId) {
            throw new InvalidArgumentException('Anda hanya dapat mengubah data KK yang tertaut pada akun ini.');
        }
        $submittedFamilyForm = true;
        kelompok_save_family($pdo, $kkId, kelompok_parse_family_form());
        $_SESSION['kelompok_portal_flash'] = 'Data keluarga berhasil disimpan.';
        header('Location: portal_kelompok.php');
        exit();
    } catch (InvalidArgumentException $e) {
        $error = $e->getMessage();
    } catch (PDOException $e) {
        error_log('Pembaruan data kelompok oleh orang tua gagal: ' . $e->getMessage());
        $error = 'Data belum dapat disimpan. Coba kembali atau hubungi admin.';
    } catch (Throwable $e) {
        error_log('Pembaruan data kelompok oleh orang tua gagal: ' . $e->getMessage());
        $error = 'Terjadi kesalahan saat menyimpan data keluarga.';
    }
}

$success = $_SESSION['kelompok_portal_flash'] ?? '';
unset($_SESSION['kelompok_portal_flash']);
$stmt = $pdo->prepare('
    SELECT k.id, k.id AS nomor_urut, k.status, p.nama, p.tanggal_lahir, p.alamat, p.pekerjaan, p.no_wa, p.status AS status_orang_tua
    FROM kelompok_kk k
    LEFT JOIN kelompok_orang_tua p ON p.kk_id = k.id
    WHERE k.id = ?
');
$stmt->execute([$kkId]);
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
$stmt->execute([$kkId]);
$children = $stmt->fetchAll(PDO::FETCH_ASSOC);
if ($submittedFamilyForm) {
    $postedForm = kelompok_posted_form_values();
    $family['status'] = $postedForm['status_kk'] ?: $family['status'];
    $parent = $postedForm['parent'];
    $children = $postedForm['children'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Keluarga — KK <?php echo (int)$family['nomor_urut']; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>body{background:#f3f7f4}.content-card{border:0;box-shadow:0 8px 28px #173d2b12}</style>
</head>
<body>
<nav class="navbar navbar-dark bg-success">
    <div class="container">
        <span class="navbar-brand"><i class="fas fa-people-roof"></i> Database Kelompok</span>
        <a class="btn btn-outline-light btn-sm" href="logout_kelompok.php">Keluar</a>
    </div>
</nav>
<main class="container py-4">
    <div class="card content-card mb-4">
        <div class="card-body">
            <h1 class="h3 mb-1">Data Keluarga</h1>
            <p class="text-muted mb-0">No. urut KK: <strong><?php echo (int)$family['nomor_urut']; ?></strong> · Jumlah anak: <strong><?php echo count($children); ?></strong></p>
        </div>
    </div>
    <?php if ($success !== ''): ?><div class="alert alert-success"><?php echo kelompok_escape($success); ?></div><?php endif; ?>
    <?php if ($error !== ''): ?><div class="alert alert-danger"><?php echo kelompok_escape($error); ?></div><?php endif; ?>
    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?php echo kelompok_escape($csrf); ?>">
        <input type="hidden" name="action" value="simpan_data_kk">
        <input type="hidden" name="kk_id" value="<?php echo (int)$kkId; ?>">
        <?php include 'includes/kelompok_form.php'; ?>
        <button class="btn btn-success mt-3" type="submit"><i class="fas fa-save"></i> Simpan Data Keluarga</button>
    </form>
</main>
</body>
</html>

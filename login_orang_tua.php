<?php
session_start();
require_once 'config/database.php';

if (isset($_SESSION['parent_account_id'])) {
    header('Location: viewer_tabungan_qurban.php');
    exit();
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = isset($_POST['username']) && is_string($_POST['username']) ? trim($_POST['username']) : '';
    $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';

    if ($username === '' || $password === '') {
        $error = 'Username dan password harus diisi.';
    } else {
        $stmt = $pdo->prepare("
            SELECT a.id, a.siswa_id, a.password_hash, s.nama
            FROM akun_orang_tua a
            JOIN siswa s ON s.id = a.siswa_id
            WHERE a.username = ? AND a.aktif = 1 AND s.status = 'aktif'
            LIMIT 1
        ");
        $stmt->execute([$username]);
        $account = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($account && password_verify($password, $account['password_hash'])) {
            session_unset();
            session_regenerate_id(true);
            $_SESSION['parent_account_id'] = (int)$account['id'];
            $_SESSION['parent_student_id'] = (int)$account['siswa_id'];
            $_SESSION['parent_student_name'] = $account['nama'];
            header('Location: viewer_tabungan_qurban.php');
            exit();
        }
        $error = 'Username atau password salah, atau akun belum aktif.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Viewer Tabungan Qurban</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>body{min-height:100vh;display:grid;place-items:center;background:#f3f7f4}.login-card{width:min(100% - 2rem,440px);border:0;border-radius:16px;box-shadow:0 12px 36px #173d2b20}.brand{color:#2d7a4a}</style>
</head>
<body>
<main class="card login-card">
    <div class="card-body p-4 p-md-5">
        <h1 class="h3 brand mb-2"><i class="fas fa-hand-holding-heart"></i> Tabungan Qurban</h1>
        <p class="text-muted mb-4">Masuk untuk melihat laporan tabungan siswa.</p>
        <?php if ($error !== ''): ?><div class="alert alert-danger"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
        <form method="POST">
            <label class="form-label" for="username">Username</label>
            <input class="form-control mb-3" id="username" name="username" autocomplete="username" required>
            <label class="form-label" for="password">Password</label>
            <input class="form-control mb-4" type="password" id="password" name="password" autocomplete="current-password" required>
            <button class="btn btn-success w-100" type="submit">Masuk</button>
        </form>
    </div>
</main>
<script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/js/all.min.js"></script>
</body>
</html>

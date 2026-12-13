<?php
/**
 * File: setup.php
 * Deskripsi: Setup awal sistem presensi DTA
 * Akses: http://localhost/presensi/setup.php
 * Catatan: Jalankan hanya sekali, kemudian hapus file ini untuk keamanan
 */

// Cek apakah database sudah setup
require_once 'config/database.php';

$setup_complete = false;
$error_message = '';
$success_message = '';

// Cek apakah file .setup sudah ada (indikasi setup sudah selesai)
$setup_file = '.setup';
if (file_exists($setup_file)) {
    $setup_complete = true;
}

// Proses form submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $admin_username = isset($_POST['admin_username']) ? trim($_POST['admin_username']) : '';
    $admin_password = isset($_POST['admin_password']) ? $_POST['admin_password'] : '';
    $admin_password_confirm = isset($_POST['admin_password_confirm']) ? $_POST['admin_password_confirm'] : '';
    $admin_nama = isset($_POST['admin_nama']) ? trim($_POST['admin_nama']) : '';

    // Validasi
    if (empty($admin_username)) {
        $error_message = 'Username admin tidak boleh kosong!';
    } elseif (empty($admin_password) || empty($admin_password_confirm)) {
        $error_message = 'Password tidak boleh kosong!';
    } elseif ($admin_password !== $admin_password_confirm) {
        $error_message = 'Password tidak sesuai!';
    } elseif (strlen($admin_password) < 6) {
        $error_message = 'Password minimal 6 karakter!';
    } elseif (empty($admin_nama)) {
        $error_message = 'Nama admin tidak boleh kosong!';
    } else {
        try {
            // Buat hash password
            $password_hash = password_hash($admin_password, PASSWORD_BCRYPT);

            // Update password admin di database
            $stmt = $pdo->prepare("UPDATE users SET password = :password, nama = :nama WHERE username = :username");
            $stmt->execute([
                ':password' => $password_hash,
                ':nama' => $admin_nama,
                ':username' => $admin_username
            ]);

            // Buat file .setup sebagai indikator setup sudah selesai
            file_put_contents($setup_file, 'Setup complete at ' . date('Y-m-d H:i:s'));

            $success_message = 'Setup berhasil! Anda sekarang bisa login dengan akun admin.';
            $setup_complete = true;
        } catch (PDOException $e) {
            $error_message = 'Gagal menyimpan data: ' . $e->getMessage();
        }
    }
}

// Cek apakah admin sudah ada
try {
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE role = 'admin'");
    $result = $stmt->fetch();
    $admin_exists = $result['count'] > 0;
} catch (PDOException $e) {
    $admin_exists = false;
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup - Sistem Presensi DTA</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #2d7a4a;
        }

        body {
            background: linear-gradient(135deg, var(--primary-color), #1e5233);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .setup-container {
            background: white;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
            max-width: 500px;
            width: 100%;
        }

        .setup-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .setup-header h1 {
            color: var(--primary-color);
            font-weight: bold;
            font-size: 28px;
            margin-bottom: 10px;
        }

        .setup-header p {
            color: #999;
            font-size: 14px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            font-weight: 600;
            color: var(--primary-color);
            margin-bottom: 8px;
            display: block;
        }

        .form-control {
            border-radius: 6px;
            border: 1px solid #ddd;
            padding: 10px 12px;
            font-size: 14px;
        }

        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(45, 122, 74, 0.25);
        }

        .btn-primary {
            background-color: var(--primary-color);
            border: none;
            border-radius: 6px;
            padding: 10px 20px;
            width: 100%;
            font-weight: 600;
            margin-top: 10px;
        }

        .btn-primary:hover {
            background-color: #1e5233;
        }

        .alert {
            border-radius: 8px;
            border: none;
            margin-bottom: 20px;
        }

        .success-icon {
            font-size: 48px;
            color: #27ae60;
            margin-bottom: 20px;
        }

        .info-box {
            background: #f0f8ff;
            border-left: 4px solid #3498db;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
            font-size: 13px;
            color: #555;
        }

        .info-box strong {
            color: #333;
        }
    </style>
</head>
<body>
    <div class="setup-container">
        <!-- Header -->
        <div class="setup-header">
            <h1>📱 Setup Sistem Presensi DTA</h1>
            <p>Konfigurasi awal administrasi</p>
        </div>

        <!-- Error Message -->
        <?php if (!empty($error_message)): ?>
            <div class="alert alert-danger" role="alert">
                <strong>❌ Error:</strong> <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>

        <!-- Success Message -->
        <?php if (!empty($success_message)): ?>
            <div class="alert alert-success" role="alert">
                <strong>✅ Berhasil:</strong> <?php echo htmlspecialchars($success_message); ?>
            </div>
        <?php endif; ?>

        <!-- Setup Complete -->
        <?php if ($setup_complete): ?>
            <div class="text-center">
                <div class="success-icon">✓</div>
                <h4 class="text-success mb-3">Setup Selesai!</h4>
                <p class="text-muted mb-4">
                    Sistem presensi DTA sudah siap digunakan. Silakan login dengan akun admin yang telah dikonfigurasi.
                </p>
                <a href="login.php" class="btn btn-primary">Ke Halaman Login</a>
                
                <div class="info-box mt-4">
                    <strong>⚠️ Penting:</strong><br>
                    Hapus file <code>setup.php</code> setelah setup selesai untuk keamanan sistem!<br>
                    File ini hanya untuk setup awal dan tidak boleh diakses oleh orang lain.
                </div>
            </div>
        <?php else: ?>
            <!-- Setup Form -->
            <form method="POST" class="needs-validation" novalidate>
                <div class="info-box">
                    <strong>ℹ️ Informasi:</strong><br>
                    Form ini untuk mengonfigurasi akun administrator pertama kali.<br>
                    Isi semua field dengan benar.
                </div>

                <!-- Username -->
                <div class="form-group">
                    <label for="admin_username">Username Admin</label>
                    <input 
                        type="text" 
                        class="form-control" 
                        id="admin_username" 
                        name="admin_username"
                        placeholder="Contoh: admin"
                        value="admin"
                        required
                    >
                    <small class="text-muted">Gunakan username untuk login ke sistem.</small>
                </div>

                <!-- Nama -->
                <div class="form-group">
                    <label for="admin_nama">Nama Lengkap</label>
                    <input 
                        type="text" 
                        class="form-control" 
                        id="admin_nama" 
                        name="admin_nama"
                        placeholder="Contoh: Muhammad Administrator"
                        required
                    >
                </div>

                <!-- Password -->
                <div class="form-group">
                    <label for="admin_password">Password</label>
                    <input 
                        type="password" 
                        class="form-control" 
                        id="admin_password" 
                        name="admin_password"
                        placeholder="Minimal 6 karakter"
                        minlength="6"
                        required
                    >
                </div>

                <!-- Password Confirm -->
                <div class="form-group">
                    <label for="admin_password_confirm">Konfirmasi Password</label>
                    <input 
                        type="password" 
                        class="form-control" 
                        id="admin_password_confirm" 
                        name="admin_password_confirm"
                        placeholder="Ulang password di atas"
                        minlength="6"
                        required
                    >
                </div>

                <!-- Submit -->
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-check"></i> Selesaikan Setup
                </button>
            </form>

            <!-- Info Database -->
            <div class="info-box mt-4">
                <strong>✓ Database Status:</strong><br>
                <?php if ($admin_exists): ?>
                    <span class="text-success">Database dan tabel sudah terbuat ✓</span>
                <?php else: ?>
                    <span class="text-warning">Pastikan database sudah di-import dari file <code>database/dta_presensi.sql</code></span>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

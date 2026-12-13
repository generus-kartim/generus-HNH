<?php
/**
 * File: tambah_siswa.php
 * Deskripsi: Halaman tambah siswa baru
 */

session_start();
require_once 'config/database.php';
require_once 'functions.php';

// Cek login
checkLogin();

date_default_timezone_set('Asia/Jakarta');

// Ambil daftar kelas yang sudah ada
try {
    $stmt = $pdo->query("SELECT DISTINCT kelas FROM siswa WHERE status = 'aktif' ORDER BY kelas");
    $kelas_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $kelas_list = [];
}

$error_messages = [];
$success_message = '';

// Proses form submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nis = isset($_POST['nis']) ? validateInput($_POST['nis']) : '';
    $nama = isset($_POST['nama']) ? validateInput($_POST['nama']) : '';
    $jenis_kelamin = isset($_POST['jenis_kelamin']) ? validateInput($_POST['jenis_kelamin']) : '';
    $tempat_lahir = isset($_POST['tempat_lahir']) ? validateInput($_POST['tempat_lahir']) : '';
    $tanggal_lahir = isset($_POST['tanggal_lahir']) ? $_POST['tanggal_lahir'] : '';
    $kelas = isset($_POST['kelas']) ? validateInput($_POST['kelas']) : '';
    $alamat = isset($_POST['alamat']) ? validateInput($_POST['alamat']) : '';
    $nama_orang_tua = isset($_POST['nama_orang_tua']) ? validateInput($_POST['nama_orang_tua']) : '';
    $no_hp_orang_tua = isset($_POST['no_hp_orang_tua']) ? validateInput($_POST['no_hp_orang_tua']) : '';

    // Validasi
    if (empty($nis)) {
        $error_messages[] = 'NIS tidak boleh kosong!';
    }
    if (empty($nama)) {
        $error_messages[] = 'Nama siswa tidak boleh kosong!';
    }
    if (empty($jenis_kelamin)) {
        $error_messages[] = 'Jenis kelamin harus dipilih!';
    }
    if (empty($kelas)) {
        $error_messages[] = 'Kelas tidak boleh kosong!';
    }

    // Jika tidak ada error, simpan ke database
    if (empty($error_messages)) {
        try {
            // Generate QR Code (format: DTA-YYYY-NOMOR)
            $year = date('Y');
            $stmt = $pdo->query("SELECT COUNT(*) as total FROM siswa WHERE nis LIKE 'DTA-$year-%'");
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $count = $result['total'] + 1;
            $qr_code = sprintf('DTA-%s-%04d', $year, $count);

            // Cek apakah NIS sudah ada
            $stmt = $pdo->prepare("SELECT id FROM siswa WHERE nis = :nis");
            $stmt->execute([':nis' => $nis]);
            if ($stmt->fetch()) {
                $error_messages[] = 'NIS sudah terdaftar! Gunakan NIS yang berbeda.';
            } else {
                // Insert ke database
                $stmt = $pdo->prepare("
                    INSERT INTO siswa (nis, nama, jenis_kelamin, tempat_lahir, tanggal_lahir, kelas, alamat, nama_orang_tua, no_hp_orang_tua, qr_code, status)
                    VALUES (:nis, :nama, :jenis_kelamin, :tempat_lahir, :tanggal_lahir, :kelas, :alamat, :nama_orang_tua, :no_hp_orang_tua, :qr_code, 'aktif')
                ");

                $stmt->execute([
                    ':nis' => $nis,
                    ':nama' => $nama,
                    ':jenis_kelamin' => $jenis_kelamin,
                    ':tempat_lahir' => $tempat_lahir,
                    ':tanggal_lahir' => $tanggal_lahir,
                    ':kelas' => $kelas,
                    ':alamat' => $alamat,
                    ':nama_orang_tua' => $nama_orang_tua,
                    ':no_hp_orang_tua' => $no_hp_orang_tua,
                    ':qr_code' => $qr_code
                ]);

                // Redirect dengan pesan sukses
                redirectWithMessage('siswa.php', 'success', 'Siswa baru berhasil ditambahkan!');
            }
        } catch (PDOException $e) {
            $error_messages[] = 'Gagal menyimpan data: ' . $e->getMessage();
        }
    }
}

$base_url = '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Siswa - Sistem Presensi DTA</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    
    <style>
        .form-container {
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            max-width: 600px;
            margin: 0 auto;
        }

        .form-header {
            background: linear-gradient(135deg, #2d7a4a, #1e5233);
            color: white;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 30px;
        }

        .form-header h2 {
            margin: 0;
            font-weight: bold;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            font-weight: 600;
            color: #333;
            margin-bottom: 8px;
            display: block;
        }

        .form-control,
        .form-select {
            border-radius: 6px;
            border: 1px solid #ddd;
            padding: 10px 12px;
            font-size: 14px;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: #2d7a4a;
            box-shadow: 0 0 0 0.2rem rgba(45, 122, 74, 0.25);
        }

        .alert {
            border-radius: 8px;
            border: none;
            margin-bottom: 20px;
        }

        .form-actions {
            display: flex;
            gap: 10px;
            margin-top: 30px;
        }

        .btn {
            flex: 1;
            padding: 10px 20px;
            font-weight: 600;
            border-radius: 6px;
            border: none;
        }

        .btn-save {
            background: #2d7a4a;
            color: white;
        }

        .btn-save:hover {
            background: #1e5233;
            color: white;
        }

        .btn-cancel {
            background: #ddd;
            color: #333;
        }

        .btn-cancel:hover {
            background: #ccc;
            color: #333;
        }

        .form-section {
            margin-bottom: 25px;
            padding-bottom: 20px;
            border-bottom: 1px solid #eee;
        }

        .form-section:last-of-type {
            border-bottom: none;
        }

        .section-title {
            font-weight: bold;
            color: #2d7a4a;
            margin-bottom: 15px;
            font-size: 16px;
        }

        .required {
            color: #e74c3c;
        }

        .form-text {
            font-size: 12px;
            color: #999;
        }

        @media (max-width: 768px) {
            .form-container {
                padding: 20px;
            }

            .form-actions {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="container-main">
        <?php include 'includes/sidebar.php'; ?>

        <div class="main-content">
            <?php include 'includes/navbar.php'; ?>

            <div class="content">
                <div class="form-container">
                    <!-- Form Header -->
                    <div class="form-header">
                        <h2>
                            <i class="fas fa-user-plus"></i> Tambah Siswa Baru
                        </h2>
                    </div>

                    <!-- Error Messages -->
                    <?php if (!empty($error_messages)): ?>
                        <div class="alert alert-danger" role="alert">
                            <strong><i class="fas fa-exclamation-circle"></i> Ada kesalahan:</strong>
                            <ul class="mb-0 mt-2">
                                <?php foreach ($error_messages as $error): ?>
                                    <li><?php echo $error; ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <!-- Form -->
                    <form method="POST" action="tambah_siswa.php" class="needs-validation" novalidate>
                        <!-- Data Pribadi -->
                        <div class="form-section">
                            <h5 class="section-title"><i class="fas fa-id-card"></i> Data Pribadi</h5>

                            <div class="form-group">
                                <label for="nis">NIS <span class="required">*</span></label>
                                <input 
                                    type="text" 
                                    class="form-control" 
                                    id="nis" 
                                    name="nis"
                                    placeholder="Contoh: DTA-2026-0001"
                                    required
                                >
                                <small class="form-text">Nomor Induk Siswa, harus unik</small>
                            </div>

                            <div class="form-group">
                                <label for="nama">Nama Lengkap <span class="required">*</span></label>
                                <input 
                                    type="text" 
                                    class="form-control" 
                                    id="nama" 
                                    name="nama"
                                    placeholder="Masukkan nama lengkap siswa"
                                    required
                                >
                            </div>

                            <div class="form-group">
                                <label for="jenis_kelamin">Jenis Kelamin <span class="required">*</span></label>
                                <select class="form-select" id="jenis_kelamin" name="jenis_kelamin" required>
                                    <option value="">-- Pilih Jenis Kelamin --</option>
                                    <option value="Laki-laki">Laki-laki</option>
                                    <option value="Perempuan">Perempuan</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="tempat_lahir">Tempat Lahir</label>
                                <input 
                                    type="text" 
                                    class="form-control" 
                                    id="tempat_lahir" 
                                    name="tempat_lahir"
                                    placeholder="Contoh: Jakarta"
                                >
                            </div>

                            <div class="form-group">
                                <label for="tanggal_lahir">Tanggal Lahir</label>
                                <input 
                                    type="date" 
                                    class="form-control" 
                                    id="tanggal_lahir" 
                                    name="tanggal_lahir"
                                >
                            </div>
                        </div>

                        <!-- Data Sekolah -->
                        <div class="form-section">
                            <h5 class="section-title"><i class="fas fa-school"></i> Data Sekolah</h5>

                            <div class="form-group">
                                <label for="kelas">Kelas <span class="required">*</span></label>
                                <input 
                                    type="text" 
                                    class="form-control" 
                                    id="kelas" 
                                    name="kelas"
                                    placeholder="Contoh: 1A"
                                    required
                                >
                                <small class="form-text">Gunakan format yang konsisten (contoh: 1A, 1B, 2A, dll)</small>
                            </div>

                            <div class="form-group">
                                <label for="alamat">Alamat</label>
                                <textarea 
                                    class="form-control" 
                                    id="alamat" 
                                    name="alamat"
                                    rows="3"
                                    placeholder="Masukkan alamat siswa"
                                ></textarea>
                            </div>
                        </div>

                        <!-- Data Orang Tua -->
                        <div class="form-section">
                            <h5 class="section-title"><i class="fas fa-users"></i> Data Orang Tua</h5>

                            <div class="form-group">
                                <label for="nama_orang_tua">Nama Orang Tua</label>
                                <input 
                                    type="text" 
                                    class="form-control" 
                                    id="nama_orang_tua" 
                                    name="nama_orang_tua"
                                    placeholder="Masukkan nama orang tua/wali"
                                >
                            </div>

                            <div class="form-group">
                                <label for="no_hp_orang_tua">No HP Orang Tua</label>
                                <input 
                                    type="tel" 
                                    class="form-control" 
                                    id="no_hp_orang_tua" 
                                    name="no_hp_orang_tua"
                                    placeholder="Contoh: 081234567890"
                                >
                                <small class="form-text">Minimal 10 digit, maksimal 13 digit</small>
                            </div>
                        </div>

                        <!-- Form Actions -->
                        <div class="form-actions">
                            <button type="submit" class="btn btn-save">
                                <i class="fas fa-save"></i> Simpan Siswa
                            </button>
                            <a href="siswa.php" class="btn btn-cancel">
                                <i class="fas fa-times"></i> Batal
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <?php include 'includes/footer.php'; ?>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Form validation
        const form = document.querySelector('.needs-validation');
        form.addEventListener('submit', function(event) {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        }, false);
    </script>
</body>
</html>

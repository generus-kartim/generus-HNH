<?php
/**
 * File: users.php
 * Deskripsi: Halaman kelola user (Admin only)
 */

session_start();
require_once 'config/database.php';
require_once 'functions.php';

// Cek login
checkLogin();

// Cek role admin
if ($_SESSION['role'] !== 'admin') {
    redirectWithMessage('dashboard.php', 'danger', 'Anda tidak memiliki akses ke halaman ini!');
}

date_default_timezone_set('Asia/Jakarta');

// Ambil semua user
try {
    $stmt = $pdo->query("SELECT id, username, nama, role, created_at FROM users ORDER BY created_at DESC");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $users = [];
}

$alert = getAndClearMessage();

$base_url = '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola User - Sistem Presensi DTA</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    
    <style>
        .page-header {
            background: linear-gradient(135deg, #2d7a4a, #1e5233);
            color: white;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .page-header h2 {
            margin: 0;
            font-weight: bold;
            font-size: 24px;
        }

        .btn-tambah {
            background: white;
            color: #2d7a4a;
            font-weight: bold;
            padding: 10px 20px;
        }

        .btn-tambah:hover {
            background: #f0f0f0;
            color: #2d7a4a;
        }

        .table-container {
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }

        .table {
            margin: 0;
        }

        .table thead th {
            background: #2d7a4a;
            color: white;
            font-weight: 600;
            border: none;
            padding: 12px;
            font-size: 13px;
        }

        .table tbody td {
            padding: 12px;
            font-size: 13px;
            vertical-align: middle;
            border-color: #eee;
        }

        .table tbody tr:hover {
            background: #f9f9f9;
        }

        .badge-role {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: bold;
        }

        .badge-admin {
            background: #f8d7da;
            color: #721c24;
        }

        .badge-petugas {
            background: #d1ecf1;
            color: #0c5460;
        }

        .action-buttons {
            display: flex;
            gap: 5px;
        }

        .btn-sm {
            padding: 5px 10px;
            font-size: 12px;
            border-radius: 4px;
        }

        .btn-edit {
            background: #3498db;
            color: white;
            border: none;
        }

        .btn-edit:hover {
            background: #2980b9;
            color: white;
        }

        .btn-hapus {
            background: #e74c3c;
            color: white;
            border: none;
        }

        .btn-hapus:hover {
            background: #c0392b;
            color: white;
        }

        .empty-state {
            text-align: center;
            padding: 40px;
            color: #999;
        }

        .empty-state i {
            font-size: 48px;
            margin-bottom: 15px;
            opacity: 0.5;
        }

        .alert {
            border-radius: 8px;
            border: none;
            margin-bottom: 20px;
        }

        @media (max-width: 768px) {
            .page-header {
                flex-direction: column;
                gap: 15px;
            }

            .action-buttons {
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
                <!-- Page Header -->
                <div class="page-header">
                    <h2>
                        <i class="fas fa-users-cog"></i> Kelola User
                    </h2>
                    <a href="tambah_user.php" class="btn btn-tambah">
                        <i class="fas fa-plus"></i> Tambah User
                    </a>
                </div>

                <!-- Alert Message -->
                <?php if (!empty($alert)): ?>
                    <div class="alert alert-<?php echo $alert['type']; ?> alert-dismissible fade show" role="alert">
                        <?php echo $alert['text']; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Table -->
                <div class="table-container">
                    <?php if (!empty($users)): ?>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th style="width: 5%">No</th>
                                        <th style="width: 20%">Username</th>
                                        <th style="width: 25%">Nama</th>
                                        <th style="width: 15%">Role</th>
                                        <th style="width: 20%">Dibuat</th>
                                        <th style="width: 15%">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($users as $index => $u): ?>
                                        <tr>
                                            <td><?php echo $index + 1; ?></td>
                                            <td>
                                                <strong><?php echo sanitize($u['username']); ?></strong>
                                            </td>
                                            <td>
                                                <?php echo sanitize($u['nama']); ?>
                                            </td>
                                            <td>
                                                <span class="badge-role badge-<?php echo $u['role']; ?>">
                                                    <?php echo ucfirst($u['role']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <small class="text-muted">
                                                    <?php echo formatDateID($u['created_at']); ?>
                                                </small>
                                            </td>
                                            <td>
                                                <div class="action-buttons">
                                                    <a href="edit_user.php?id=<?php echo $u['id']; ?>" 
                                                       class="btn btn-sm btn-edit" 
                                                       title="Edit User">
                                                        <i class="fas fa-edit"></i> Edit
                                                    </a>
                                                    <?php if ($u['id'] !== $_SESSION['user_id']): ?>
                                                        <button type="button" 
                                                                class="btn btn-sm btn-hapus"
                                                                onclick="hapusUser(<?php echo $u['id']; ?>, '<?php echo sanitize($u['username']); ?>')"
                                                                title="Hapus User">
                                                            <i class="fas fa-trash"></i> Hapus
                                                        </button>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-inbox"></i>
                            <p>Tidak ada user</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <?php include 'includes/footer.php'; ?>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        function hapusUser(id, username) {
            if (confirm(`Apakah Anda yakin ingin menghapus user "${username}"?`)) {
                window.location.href = `hapus_user.php?id=${id}`;
            }
        }
    </script>
</body>
</html>

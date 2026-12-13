<?php
/**
 * File: includes/sidebar.php
 * Deskripsi: Sidebar navigasi untuk dashboard
 */
$current_page = basename($_SERVER['PHP_SELF']);
?>

<div class="sidebar bg-light">
    <nav class="nav flex-column">
        <a class="nav-link <?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>" href="dashboard.php">
            <i class="fas fa-home"></i> Dashboard
        </a>
        
        <a class="nav-link <?php echo $current_page == 'scan.php' ? 'active' : ''; ?>" href="scan.php">
            <i class="fas fa-camera"></i> Scan Presensi
        </a>
        
        <a class="nav-link <?php echo $current_page == 'siswa.php' ? 'active' : ''; ?>" href="siswa.php">
            <i class="fas fa-users"></i> Data Siswa
        </a>
        
        <a class="nav-link <?php echo $current_page == 'laporan.php' ? 'active' : ''; ?>" href="laporan.php">
            <i class="fas fa-file-alt"></i> Laporan
        </a>

        <a class="nav-link <?php echo $current_page == 'tabungan_qurban.php' ? 'active' : ''; ?>" href="tabungan_qurban.php">
            <i class="fas fa-hand-holding-heart"></i> Tabungan Qurban
        </a>
        <a class="nav-link <?php echo $current_page == 'laporan_tabungan_qurban.php' ? 'active' : ''; ?>" href="laporan_tabungan_qurban.php">
            <i class="fas fa-chart-line"></i> Laporan Qurban Publik
        </a>
        <a class="nav-link <?php echo $current_page == 'isi_database_kelompok.php' ? 'active' : ''; ?>" href="isi_database_kelompok.php">
            <i class="fas fa-people-roof"></i> Isi Database Kelompok
        </a>

        <hr class="my-2">
        
        <a class="nav-link <?php echo $current_page == 'absen_manual.php' ? 'active' : ''; ?>" href="absen_manual.php">
            <i class="fas fa-pen-fancy"></i> Absen Manual
        </a>

        <a class="nav-link <?php echo $current_page == 'absen_harian.php' ? 'active' : ''; ?>" href="absen_harian.php">
            <i class="fas fa-list-check"></i> Absen Harian PAUD
        </a>

        <a class="nav-link <?php echo $current_page == 'kelola_izin_sakit.php' ? 'active' : ''; ?>" href="kelola_izin_sakit.php">
            <i class="fas fa-clipboard-check"></i> Kelola Presensi
        </a>

        <a class="nav-link <?php echo $current_page == 'input_izin_sakit_massal.php' ? 'active' : ''; ?>" href="input_izin_sakit_massal.php">
            <i class="fas fa-list-check"></i> Input Massal
        </a>
        
        <?php if ($_SESSION['role'] == 'admin'): ?>
            <hr class="my-2">
            <a class="nav-link <?php echo $current_page == 'kelompok.php' ? 'active' : ''; ?>" href="kelompok.php">
                <i class="fas fa-people-roof"></i> Database Kelompok
            </a>
            <a class="nav-link <?php echo $current_page == 'pengaturan_presensi.php' ? 'active' : ''; ?>" href="pengaturan_presensi.php">
                <i class="fas fa-clock"></i> Pengaturan Presensi
            </a>
            <a class="nav-link <?php echo $current_page == 'users.php' ? 'active' : ''; ?>" href="users.php">
                <i class="fas fa-cog"></i> Kelola User
            </a>
        <?php endif; ?>
    </nav>
</div>

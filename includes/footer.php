<?php
/**
 * File: includes/footer.php
 * Deskripsi: Footer untuk semua halaman
 */
?>
    <!-- Footer -->
    <footer class="bg-dark text-white text-center py-3 mt-5">
        <div class="container-fluid">
            <p class="mb-0">&copy; 2026 Sistem Presensi DTA - Diniyah Takmiliyah Awaliyah</p>
            <small>Versi 1.0 | Dibangun dengan HTML, CSS, JavaScript, PHP & MySQL</small>
        </div>
    </footer>

    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- jQuery (opsional) -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <!-- Custom JS -->
    <script src="<?php echo (isset($base_url) ? $base_url : ''); ?>assets/js/script.js"></script>
</body>
</html>

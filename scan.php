<?php
/**
 * File: scan.php
 * Deskripsi: Halaman scan QR Code siswa menggunakan kamera HP
 */

session_start();
require_once 'config/database.php';
require_once 'functions.php';

// Cek login
checkLogin();

date_default_timezone_set('Asia/Jakarta');
$session_schedule = getPengaturanPresensi($pdo);

$base_url = '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Scan Presensi - Sistem Presensi DTA</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    
    <!-- HTML5 QR Code Scanner Library -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html5-qrcode/2.3.4/html5-qrcode.min.js"></script>
    
    <style>
        .scan-header {
            background: linear-gradient(135deg, #2d7a4a, #1e5233);
            color: white;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
        }

        .scan-header h2 {
            margin: 0;
            font-weight: bold;
            font-size: 24px;
        }

        .scan-header p {
            margin: 5px 0 0 0;
            font-size: 13px;
            opacity: 0.9;
        }

        .scanner-wrapper {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
        }

        .camera-container {
            background: #000;
            border-radius: 8px;
            overflow: hidden;
            aspect-ratio: 4 / 3;
            margin-bottom: 20px;
        }

        #qr-reader {
            width: 100%;
            height: 100%;
        }

        .scanner-controls {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .btn-control {
            flex: 1;
            min-width: 150px;
            padding: 10px 15px;
            border-radius: 6px;
            border: none;
            font-weight: 600;
            cursor: pointer;
            font-size: 13px;
            transition: all 0.3s ease;
        }

        .btn-start {
            background: #27ae60;
            color: white;
        }

        .btn-start:hover {
            background: #229954;
        }

        .btn-stop {
            background: #e74c3c;
            color: white;
        }

        .btn-stop:hover {
            background: #c0392b;
        }

        .btn-reset {
            background: #3498db;
            color: white;
        }

        .btn-reset:hover {
            background: #2980b9;
        }

        .scanner-info {
            background: #e8f4f8;
            border-left: 4px solid #3498db;
            padding: 12px;
            border-radius: 4px;
            font-size: 13px;
            color: #0c5460;
            margin-bottom: 20px;
        }

        .scanner-info i {
            margin-right: 8px;
        }

        /* Result Display */
        .result-container {
            min-height: 100px;
            margin-bottom: 20px;
        }

        .scan-result {
            padding: 20px;
            border-radius: 8px;
            text-align: center;
            display: none;
            animation: slideIn 0.3s ease;
        }

        .scan-result.success {
            background: #d4edda;
            border: 1px solid #c3e6cb;
            color: #155724;
        }

        .scan-result.error {
            background: #f8d7da;
            border: 1px solid #f5c6cb;
            color: #721c24;
        }

        .scan-result.warning {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            color: #856404;
        }

        .scan-result h4 {
            font-weight: bold;
            margin-bottom: 15px;
            font-size: 18px;
            margin-top: 0;
        }

        .scan-result .icon {
            font-size: 36px;
            margin-bottom: 10px;
        }

        .result-info {
            background: rgba(255, 255, 255, 0.3);
            padding: 12px;
            border-radius: 6px;
            margin: 10px 0;
            font-size: 14px;
            line-height: 1.6;
        }

        .result-info .label {
            font-weight: 600;
            display: inline-block;
            width: 80px;
        }

        .result-info .value {
            font-weight: bold;
        }

        .last-scan {
            background: white;
            padding: 15px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .last-scan-title {
            font-weight: bold;
            color: #2d7a4a;
            margin-bottom: 10px;
            font-size: 14px;
        }

        .scan-log-item {
            padding: 10px;
            border-bottom: 1px solid #eee;
            font-size: 12px;
        }

        .scan-log-item:last-child {
            border-bottom: none;
        }

        .scan-log-item .name {
            font-weight: bold;
            color: #333;
        }

        .scan-log-item .time {
            color: #999;
            font-size: 11px;
        }

        .empty-log {
            text-align: center;
            color: #999;
            padding: 20px;
            font-size: 13px;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .loading-spinner {
            text-align: center;
            display: none;
        }

        .loading-spinner i {
            font-size: 24px;
            color: #2d7a4a;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        @media (max-width: 768px) {
            .scanner-wrapper {
                padding: 15px;
            }

            .scanner-controls {
                flex-direction: column;
            }

            .btn-control {
                width: 100%;
            }

            .camera-container {
                aspect-ratio: auto;
                min-height: 300px;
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
                <!-- Header -->
                <div class="scan-header">
                    <h2>
                        <i class="fas fa-camera"></i> Scan Presensi QR Code
                    </h2>
                    <p>Arahkan kamera ke QR Code siswa</p>
                </div>

                <div class="row">
                    <!-- Scanner Section -->
                    <div class="col-lg-8">
                        <div class="scanner-wrapper">
                            <!-- Info -->
                            <div class="scanner-info">
                                <i class="fas fa-info-circle"></i>
                                <strong>Pastikan kamera HP Anda sudah diizinkan mengakses aplikasi ini.</strong>
                                Jika kamera tidak muncul, klik tombol "Mulai Scan" untuk mengaktifkan.
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold" for="sesi">Sesi Presensi</label>
                                <select class="form-select" id="sesi" required>
                                    <option value="">-- Pilih sesi --</option>
                                    <option value="Pagi">Pagi (<?php echo htmlspecialchars(substr($session_schedule['jam_pagi'], 0, 5), ENT_QUOTES, 'UTF-8'); ?>)</option>
                                    <option value="Sore">Sore (<?php echo htmlspecialchars(substr($session_schedule['jam_sore'], 0, 5), ENT_QUOTES, 'UTF-8'); ?>)</option>
                                    <option value="Malam">Malam (<?php echo htmlspecialchars(substr($session_schedule['jam_malam'], 0, 5), ENT_QUOTES, 'UTF-8'); ?>)</option>
                                </select>
                            </div>

                            <!-- Camera Container -->
                            <div class="camera-container" id="qr-reader"></div>

                            <!-- Controls -->
                            <div class="scanner-controls">
                                <button type="button" class="btn-control btn-start" id="btn-start" onclick="startScanner()">
                                    <i class="fas fa-play"></i> Mulai Scan
                                </button>
                                <button type="button" class="btn-control btn-stop" id="btn-stop" onclick="stopScanner()" style="display: none;">
                                    <i class="fas fa-stop"></i> Hentikan Scan
                                </button>
                                <button type="button" class="btn-control btn-reset" id="btn-reset" onclick="resetResult()">
                                    <i class="fas fa-redo"></i> Reset
                                </button>
                            </div>

                            <!-- Loading -->
                            <div class="loading-spinner" id="loading">
                                <i class="fas fa-spinner"></i> Memproses...
                            </div>

                            <!-- Result -->
                            <div class="result-container">
                                <div class="scan-result" id="scan-result"></div>
                            </div>
                        </div>
                    </div>

                    <!-- Last Scan Section -->
                    <div class="col-lg-4">
                        <div class="last-scan">
                            <div class="last-scan-title">
                                <i class="fas fa-history"></i> Riwayat Scan (Hari Ini)
                            </div>
                            <div id="scan-log">
                                <div class="empty-log">
                                    Belum ada scan
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <?php include 'includes/footer.php'; ?>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        let qrCodeScanner = null;
        let isScanning = false;
        const scanLog = [];

        /**
         * Mulai scanner
         */
        function startScanner() {
            const qrReaderElement = document.getElementById('qr-reader');

            if (!document.getElementById('sesi').value) {
                showResult('error', '<h4>PILIH SESI PRESENSI</h4>', '<div class="result-info">Pilih sesi pagi, sore, atau malam sebelum mulai scan.</div>');
                return;
            }
            
            // Jika scanner sudah berjalan
            if (isScanning) {
                return;
            }

            try {
                qrCodeScanner = new Html5QrcodeScanner(
                    'qr-reader',
                    {
                        fps: 10,
                        qrbox: { width: 250, height: 250 },
                        facingMode: 'environment', // Gunakan kamera belakang HP
                        rememberLastUsedCamera: true,
                        disableFlip: false
                    },
                    false
                );

                // Callback ketika QR Code terbaca
                qrCodeScanner.render(
                    (decodedText, decodedResult) => {
                        onQRCodeDetected(decodedText);
                    },
                    (error) => {
                        // Ignore error saat scanning
                    }
                );

                isScanning = true;
                document.getElementById('btn-start').style.display = 'none';
                document.getElementById('btn-stop').style.display = 'inline-block';
                
            } catch (err) {
                showResult('error', 
                    '<i class="fas fa-times-circle icon"></i><h4>Kamera Tidak Tersedia</h4>',
                    '<div class="result-info">Pastikan:<br>- Kamera HP sudah diizinkan<br>- Gunakan HTTPS atau localhost<br>- Browser yang compatible</div>'
                );
                console.error('Error starting QR scanner:', err);
            }
        }

        /**
         * Hentikan scanner
         */
        function stopScanner() {
            if (qrCodeScanner && isScanning) {
                qrCodeScanner.clear();
                isScanning = false;
                
                document.getElementById('btn-start').style.display = 'inline-block';
                document.getElementById('btn-stop').style.display = 'none';
            }
        }

        /**
         * Proses ketika QR Code terdeteksi
         */
        function onQRCodeDetected(qrCode) {
            console.log('QR Code detected:', qrCode);
            
            // Hentikan scanner sementara untuk mencegah multiple scan
            if (qrCodeScanner) {
                qrCodeScanner.pause();
            }

            // Tampilkan loading
            showLoading(true);

            // Kirim ke server untuk proses
            processQRCode(qrCode);
        }

        /**
         * Proses QR Code ke server
         */
        function processQRCode(qrCode) {
            fetch('api/scan_presensi.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    qr_code: qrCode.trim(),
                    sesi: document.getElementById('sesi').value
                })
            })
            .then(response => response.json())
            .then(data => {
                showLoading(false);
                
                if (data.success) {
                    // Presensi berhasil
                    playSuccessSound();
                    showResult('success',
                        '<i class="fas fa-check-circle icon"></i><h4>PRESENSI BERHASIL</h4>',
                        `<div class="result-info">
                            <div><span class="label">Nama:</span> <span class="value">${escapeHtml(data.siswa.nama)}</span></div>
                            <div><span class="label">Kelas:</span> <span class="value">${escapeHtml(data.siswa.kelas)}</span></div>
                            <div><span class="label">Jam:</span> <span class="value">${escapeHtml(data.presensi.jam_masuk)}</span></div>
                            <div><span class="label">Sesi:</span> <span class="value">${escapeHtml(data.presensi.sesi)}</span></div>
                            <div><span class="label">Status:</span> <span class="value">${escapeHtml(data.presensi.status)}</span></div>
                        </div>`
                    );

                    // Tambah ke log
                    addToLog(data.siswa.nama, data.siswa.kelas, data.presensi.jam_masuk);

                    // Resume scanner setelah beberapa detik
                    setTimeout(() => {
                        resetResult();
                        if (qrCodeScanner && isScanning) {
                            qrCodeScanner.resume();
                        }
                    }, 3000);

                } else if (data.duplicate) {
                    // Sudah presensi
                    playWarningSound();
                    showResult('warning',
                        '<i class="fas fa-exclamation-circle icon"></i><h4>SUDAH PRESENSI</h4>',
                        `<div class="result-info">
                            <div><span class="label">Nama:</span> <span class="value">${escapeHtml(data.siswa.nama)}</span></div>
                            <div><span class="label">Kelas:</span> <span class="value">${escapeHtml(data.siswa.kelas)}</span></div>
                            <p style="margin-top: 10px; font-size: 12px;">Siswa sudah melakukan presensi hari ini.</p>
                        </div>`
                    );

                    // Resume scanner setelah beberapa detik
                    setTimeout(() => {
                        resetResult();
                        if (qrCodeScanner && isScanning) {
                            qrCodeScanner.resume();
                        }
                    }, 2000);

                } else {
                    // Error
                    playErrorSound();
                    showResult('error',
                        '<i class="fas fa-times-circle icon"></i><h4>QR CODE TIDAK TERDAFTAR</h4>',
                        '<div class="result-info">QR Code tersebut tidak ditemukan dalam database siswa.</div>'
                    );

                    // Resume scanner setelah beberapa detik
                    setTimeout(() => {
                        resetResult();
                        if (qrCodeScanner && isScanning) {
                            qrCodeScanner.resume();
                        }
                    }, 2000);
                }
            })
            .catch(error => {
                showLoading(false);
                console.error('Error:', error);
                playErrorSound();
                showResult('error',
                    '<i class="fas fa-times-circle icon"></i><h4>TERJADI KESALAHAN</h4>',
                    '<div class="result-info">Gagal memproses QR Code. Silakan coba lagi.</div>'
                );

                // Resume scanner setelah beberapa detik
                setTimeout(() => {
                    resetResult();
                    if (qrCodeScanner && isScanning) {
                        qrCodeScanner.resume();
                    }
                }, 2000);
            });
        }

        /**
         * Tampilkan result
         */
        function showResult(type, title, content) {
            const resultElement = document.getElementById('scan-result');
            resultElement.className = `scan-result ${type}`;
            resultElement.innerHTML = title + content;
            resultElement.style.display = 'block';
        }

        /**
         * Reset result
         */
        function resetResult() {
            document.getElementById('scan-result').style.display = 'none';
        }

        /**
         * Tampilkan loading
         */
        function showLoading(show) {
            document.getElementById('loading').style.display = show ? 'block' : 'none';
        }

        /**
         * Tambah ke log
         */
        function addToLog(nama, kelas, jam) {
            const now = new Date();
            const time = now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
            
            // Tambah ke array
            scanLog.unshift({
                nama: nama,
                kelas: kelas,
                jam: jam,
                time: time
            });

            // Batasi maksimal 10 item
            if (scanLog.length > 10) {
                scanLog.pop();
            }

            // Update UI
            updateLog();
        }

        /**
         * Update log display
         */
        function updateLog() {
            const logElement = document.getElementById('scan-log');
            
            if (scanLog.length === 0) {
                logElement.innerHTML = '<div class="empty-log">Belum ada scan</div>';
                return;
            }

            let html = '';
            scanLog.forEach((item, index) => {
                html += `
                    <div class="scan-log-item">
                        <div class="name">${escapeHtml(item.nama)}</div>
                        <div>Kelas ${escapeHtml(item.kelas)} • ${item.jam}</div>
                        <div class="time">${item.time}</div>
                    </div>
                `;
            });

            logElement.innerHTML = html;
        }

        /**
         * Play sound success
         */
        function playSuccessSound() {
            playTone(800, 0.1);
            setTimeout(() => playTone(1200, 0.1), 150);
        }

        /**
         * Play sound error
         */
        function playErrorSound() {
            playTone(300, 0.1);
            setTimeout(() => playTone(300, 0.1), 150);
        }

        /**
         * Play sound warning
         */
        function playWarningSound() {
            playTone(600, 0.1);
        }

        /**
         * Play tone
         */
        function playTone(frequency, duration) {
            try {
                const audioContext = new (window.AudioContext || window.webkitAudioContext)();
                const oscillator = audioContext.createOscillator();
                const gainNode = audioContext.createGain();
                
                oscillator.connect(gainNode);
                gainNode.connect(audioContext.destination);
                
                oscillator.frequency.setValueAtTime(frequency, audioContext.currentTime);
                gainNode.gain.setValueAtTime(0.3, audioContext.currentTime);
                gainNode.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + duration);
                
                oscillator.start(audioContext.currentTime);
                oscillator.stop(audioContext.currentTime + duration);
            } catch (e) {
                // Audio API not available
            }
        }

        /**
         * Escape HTML
         */
        function escapeHtml(text) {
            const map = {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            };
            return text.replace(/[&<>"']/g, m => map[m]);
        }

        // Start scanner automatically when page loads
        document.addEventListener('DOMContentLoaded', function() {
            // Uncomment untuk auto-start
            // startScanner();
        });
    </script>
</body>
</html>

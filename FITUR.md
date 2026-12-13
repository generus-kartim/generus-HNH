# 🎯 Dokumentasi Fitur Sistem Presensi DTA

Penjelasan lengkap setiap fitur dalam sistem presensi.

---

## 1. 🔐 Sistem Login & Autentikasi

**File:** `login.php`

**Deskripsi:**
Halaman login untuk akses sistem. Menggunakan autentikasi berbasis session dengan password hashing.

**Fitur:**
- ✅ Input username dan password
- ✅ Validasi input form
- ✅ Password hashing dengan BCRYPT
- ✅ Toggle password visibility
- ✅ Remember-me checkbox
- ✅ Session management
- ✅ Demo credentials info

**Flow Login:**
```
1. User buka http://localhost/presensi
2. Redirect ke login.php
3. User input username: admin, password: admin123
4. Sistem verify password dengan password_verify()
5. Jika benar: Set session & redirect ke dashboard
6. Jika salah: Tampil error message
```

**Test Case:**
| Input | Expected |
|-------|----------|
| admin / admin123 | ✓ Login berhasil |
| admin / salah | ✗ Error message |
| kosong / kosong | ✗ Validation error |

---

## 2. 📊 Dashboard Presensi

**File:** `dashboard.php`

**Deskripsi:**
Halaman utama setelah login. Menampilkan statistik presensi real-time dan akses ke fitur lainnya.

**Komponen:**
1. **Statistics Cards** (4 card)
   - Total Siswa: Jumlah siswa aktif
   - Hadir Hari Ini: Siswa yang sudah presensi
   - Belum Hadir: Siswa yang belum presensi
   - Persentase Kehadiran: (Hadir / Total) * 100%

2. **Quick Action Buttons**
   - 🔵 SCAN PRESENSI (Primary button, paling menonjol)
   - 📋 Data Siswa
   - 📊 Laporan
   - ⚙️ Kelola User (admin only)

3. **Recent Attendance Table**
   - Last 10 presensi terakhir
   - Kolom: Nama, Kelas, Jam Masuk, Status
   - Real-time update

**Statistik Calculation:**
```php
$total = getTotalSiswa();      // Query COUNT siswa aktif
$hadir = getHadirHariIni();    // Query COUNT presensi hari ini
$belum = $total - $hadir;      // Kalkulasi
$persen = ($hadir / $total) * 100;  // Persentase
```

**Design:**
- Gradient background (hijau #2d7a4a)
- Large button for SCAN (mudah diklik dari HP)
- Color-coded statistics
- Responsive grid layout

---

## 3. 👥 Manajemen Data Siswa

### 3.1 📋 Daftar Siswa (Read)

**File:** `siswa.php`

**Fitur:**
- ✅ Daftar semua siswa dengan pagination
- ✅ Search by nama atau NIS
- ✅ Filter by kelas
- ✅ Sort by column
- ✅ Aksi: Edit, QR, Hapus

**Pagination:**
- 10 siswa per halaman
- Navigation links (First, Previous, Next, Last)
- Total count display

**Search & Filter:**
```
Search: "Ahmad" → Nama LIKE %Ahmad%
Filter: Kelas = "1A" → WHERE kelas = '1A'
Combined: Keduanya bisa digunakan bersamaan
```

**Responsive Table:**
- Desktop: Full table dengan semua kolom
- Tablet: Compact mode
- Mobile: Scrollable atau accordion

---

### 3.2 ➕ Tambah Siswa (Create)

**File:** `tambah_siswa.php`

**Form Sections:**

1. **Data Pribadi**
   - NIS (text, required, unique)
   - Nama (text, required)
   - Jenis Kelamin (radio: Laki-laki/Perempuan)
   - Tempat Lahir (text)
   - Tanggal Lahir (date picker)

2. **Data Sekolah**
   - Kelas (select)
   - Alamat (textarea)

3. **Data Orang Tua**
   - Nama Orang Tua (text)
   - No HP Orang Tua (text)

**Auto QR Generation:**
```
Format: DTA-YYYY-NNNN
Contoh: DTA-2026-0001 (tahun 2026, urutan ke-1)

Algoritmo:
1. Ambil tahun sekarang
2. Count siswa terakhir tahun ini
3. Generate: sprintf('DTA-%d-%04d', year, count+1)
```

**Validation:**
- ✅ NIS harus unik (tidak duplikat)
- ✅ Nama tidak boleh kosong
- ✅ Format date valid
- ✅ Server-side validation dengan PDO prepared statement

**Success Behavior:**
1. Validasi berhasil
2. Insert ke database
3. Auto-generate QR code
4. Redirect ke siswa.php
5. Tampil success message

---

### 3.3 ✏️ Edit Siswa (Update)

**File:** `edit_siswa.php`

**Fitur:**
- ✅ Populate form dengan data lama
- ✅ Edit semua field
- ✅ Validate NIS uniqueness (kecuali siswa sendiri)
- ✅ Update ke database
- ✅ Tampil QR code badge

**Flow:**
1. Klik tombol Edit di daftar siswa
2. URL: `edit_siswa.php?id=1`
3. Query siswa by ID
4. Populate form dengan data
5. User edit fields
6. Submit form
7. Validate NIS uniqueness
8. Update database
9. Redirect dengan success message

**Validation:**
```php
// Cek NIS unik (tidak untuk siswa yang sama)
$stmt = $pdo->prepare("SELECT id FROM siswa WHERE nis = :nis AND id != :id");
if (!$stmt->execute([':nis' => $nis, ':id' => $id])) {
    // Error: NIS sudah digunakan siswa lain
}
```

---

### 3.4 🗑️ Hapus Siswa (Delete)

**File:** `hapus_siswa.php`

**Fitur:**
- ✅ Cascade delete (hapus siswa & presensinya)
- ✅ Confirmation dialog
- ✅ Soft delete option (optional)

**Flow:**
1. User klik tombol Hapus
2. Confirmation dialog: "Apakah Anda yakin?"
3. Jika OK:
   - DELETE presensi WHERE siswa_id = X (auto via FK)
   - DELETE siswa WHERE id = X
   - Redirect dengan success message
4. Jika Cancel: Stay di halaman

**Database:**
```sql
-- Foreign key dengan CASCADE
ALTER TABLE presensi ADD CONSTRAINT fk_siswa
FOREIGN KEY (siswa_id) REFERENCES siswa(id) ON DELETE CASCADE;

-- Saat hapus siswa, presensi otomatis terhapus
```

---

## 4. 🔲 QR Code Management

### 4.1 🔀 Generate QR Code

**File:** `generate_qr.php`

**Fitur:**
- ✅ Generate QR untuk siswa individual
- ✅ Tampil QR code besar (300x300px)
- ✅ Info siswa di bawah QR
- ✅ Print-friendly design
- ✅ One-time QR generation

**QR Source:**
```
API: https://api.qrserver.com/v1/create-qr-code/
Params: size=300x300&data=DTA-2026-0001

URL: https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=DTA-2026-0001
```

**Display:**
```
┌─────────────────────────┐
│  KARTU PRESENSI         │
├─────────────────────────┤
│   [QR CODE IMAGE]       │
├─────────────────────────┤
│ Nama: Ahmad Fauzan      │
│ NIS: DTA-2026-0001      │
│ Kelas: 1A               │
│ Kode QR: DTA-2026-0001  │
├─────────────────────────┤
│ [Cetak]  [Kembali]      │
└─────────────────────────┘
```

**Print Functionality:**
- Tombol "Cetak QR Code"
- Print preview muncul
- CSS @media print untuk optimize output
- No navbar/sidebar di print
- QR code tetap besar

---

### 4.2 📋 Cetak Semua QR Code

**File:** `cetak_qr.php`

**Fitur:**
- ✅ Cetak QR semua siswa dalam satu halaman
- ✅ Grid layout responsive
- ✅ Filter by kelas
- ✅ Page break optimization
- ✅ Print-friendly design

**Grid Layout:**
```css
grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
/* Desktop: 4-5 QR per baris */
/* Tablet: 2-3 QR per baris */
/* Mobile: 1-2 QR per baris */
```

**Card Layout per QR:**
```
┌────────────────────┐
│  DTA Presensi      │  ← Header
│                    │
│  [QR CODE 200px]   │
│                    │
│ Ahmad Fauzan       │
│ 1A | DTA-2026-..   │
└────────────────────┘
```

**Optimization:**
- `page-break-inside: avoid;` (QR tidak terpotong)
- Margin & padding optimized untuk cetak
- Grayscale mode untuk print black/white

**Filter:**
```
Dropdown: Semua Kelas / 1A / 1B / 2A / 2B / 3A / 3B
Fungsi: Filter siswa by kelas sebelum render grid
```

---

## 5. 📱 Scan QR Code (Fitur Utama)

**File:** `scan.php`

**Deskripsi:**
Fitur core sistem presensi. Scan QR code siswa menggunakan kamera HP.

### 📷 Camera Integration

**Library:** `html5-qrcode` v2.3.4

**Initialization:**
```javascript
const qrCodeScanner = new Html5QrcodeScanner(
    "reader",
    { 
        facingMode: "environment",  // Rear camera
        disableFlip: false 
    },
    verbose = false
);

qrCodeScanner.render(
    onQRCodeDetected,  // Success callback
    onQRCodeError      // Error callback
);
```

**Camera Permission Flow:**
1. User klik "Mulai Scan"
2. Browser request camera permission
3. User allow/deny
4. Jika allow: Camera feed muncul
5. Jika deny: Error message
6. User dapat klik "Stop Scanner" untuk stop

### 🔄 QR Detection Process

**Flow:**
```
1. Camera feed aktif
2. HTML5-QRCode scan continuously
3. QR terdeteksi
4. onQRCodeDetected() callback
5. Extract QR value: "DTA-2026-0001"
6. Pause scanner (prevent double-scan)
7. Send ke API: POST /api/scan_presensi.php
8. Tunggu response dari server
9. Show result (success/warning/error)
10. Auto resume scanner setelah 3 detik
```

**Anti-Double-Scan:**
```javascript
// Pause scanner saat processing
qrCodeScanner.pause();

// Lakukan API call
fetch('api/scan_presensi.php', {...})

// Resume setelah response
qrCodeScanner.resume();
```

### ✅✋❌ Result Display

**Success (Presensi Berhasil)**
```
✅ PRESENSI BERHASIL
Nama: Ahmad Fauzan
Kelas: 1A
Jam: 07:15:32
Status: HADIR

Background: Green (#27ae60)
Duration: 3 detik, auto resume
Sound: Beep success
```

**Duplicate (Sudah Presensi)**
```
⚠️ SUDAH PRESENSI
Nama: Ahmad Fauzan
Kelas: 1A
Jam: 07:15:32
Status: HADIR

Background: Yellow/Orange
Duration: 2 detik, auto resume
Sound: Beep warning
Note: Presensi tidak disimpan ganda
```

**Error (QR Tidak Terdaftar)**
```
❌ QR CODE TIDAK TERDAFTAR
QR: DTA-2026-9999
Pesan: QR Code tidak ditemukan dalam database

Background: Red (#e74c3c)
Duration: 2 detik, auto resume
Sound: Beep error
```

### 📜 Scan History Panel

**Fitur:**
- Display last 10 scans
- Real-time update
- Show: No, QR Code, Nama, Status, Jam
- Auto-refresh setiap scan

**Display Format:**
```
RIWAYAT SCAN (10 TERAKHIR)
┌──┬───────────────┬────────────────┬────────┐
│No│ QR Code       │ Nama           │ Status │
├──┼───────────────┼────────────────┼────────┤
│1 │DTA-2026-0003  │Muhammad Rizky  │ ✓      │
│2 │DTA-2026-0002  │Aisyah Putri    │ ✓      │
│3 │DTA-2026-0001  │Ahmad Fauzan    │ ⚠      │
│...
└──┴───────────────┴────────────────┴────────┘
```

### 🔊 Audio Feedback

**Web Audio API Beeps:**
```javascript
playTone(frequency, duration, volume) {
    const audioContext = new (window.AudioContext || window.webkitAudioContext)();
    const oscillator = audioContext.createOscillator();
    const gain = audioContext.createGain();
    
    oscillator.frequency.value = frequency;  // Hz
    gain.gain.setValueAtTime(volume, audioContext.currentTime);
    
    oscillator.connect(gain);
    gain.connect(audioContext.destination);
    
    oscillator.start(audioContext.currentTime);
    oscillator.stop(audioContext.currentTime + duration);
}

// Usage
playTone(800, 0.1, 0.3);  // Success: 800Hz
playTone(600, 0.15, 0.2); // Warning: 600Hz
playTone(300, 0.2, 0.25); // Error: 300Hz
```

### 📱 Mobile Optimization

**Design:**
- Full-screen camera preview
- Large buttons (min 44px height)
- Touch-friendly interface
- Responsive layout

**Testing:**
- ✅ Android Chrome
- ✅ iOS Safari
- ✅ Firefox Mobile
- ✅ Samsung Internet

---

## 6. 💾 Penyimpanan Presensi

**File:** `api/scan_presensi.php`

**Deskripsi:**
API endpoint untuk memproses hasil scan dan menyimpan presensi ke database.

### Flow Penyimpanan

```
1. Terima QR Code: "DTA-2026-0001"
2. Validasi login (session check)
3. Cari siswa: getSiswaByQR($qr_code)
4. Jika tidak ditemukan: Return error
5. Cek presensi hari ini: checkPresensiHariIni($siswa_id)
6. Jika sudah presensi: Return duplicate warning
7. Simpan presensi: simpanPresensi($siswa_id)
8. Return success dengan data presensi
```

### Duplicate Prevention

**Method 1: Database Constraint**
```sql
UNIQUE KEY unique_siswa_tanggal (siswa_id, tanggal)
```
Mencegah insert duplicate di level database.

**Method 2: Application Check**
```php
$existing = checkPresensiHariIni($pdo, $siswa_id);
if (!empty($existing)) {
    return error: "Sudah presensi";
}
```

**Method 3: Scanner Pause**
```javascript
qrCodeScanner.pause();
// ... proses API call ...
qrCodeScanner.resume();
```

Kombinasi ketiga method = robust duplicate prevention.

### Data Tersimpan

```sql
INSERT INTO presensi (siswa_id, tanggal, jam_masuk, status, metode)
VALUES (
    1,                              -- siswa_id
    '2026-08-15',                   -- tanggal (YYYY-MM-DD)
    '07:15:32',                     -- jam_masuk (HH:MM:SS)
    'Hadir',                        -- status
    'QR Scan'                       -- metode
);
```

---

## 7. 📊 Laporan Presensi

**File:** `laporan.php`

**Fitur:**
- ✅ Link publik tanpa login untuk melihat, menambah, dan mengubah semua data KK (`isi_database_kelompok.php`)
- ⚠️ Link publik memberikan akses ke seluruh data keluarga; bagikan hanya kepada pihak tepercaya
- ✅ Filter by tanggal, kelas, siswa, status
- ✅ Periode harian, mingguan (Senin–Minggu), dan bulanan
- ✅ Rekap tiap siswa berisi total catatan, kehadiran, dan jumlah/persentase Hadir, Izin, Sakit, serta Alpa
- ✅ Persentase rekap dihitung dari catatan presensi siswa pada periode; filter status tidak mengubah rekap per siswa
- ✅ Dynamic SQL WHERE clause
- ✅ Statistics display (5 cards)
- ✅ Diagram status harian dalam periode mingguan dan bulanan
- ✅ Responsive data table
- ✅ Export to CSV
- ✅ Print functionality

### Filter Options

1. **Tanggal** (date picker)
   - Required field
   - Default: Today's date
   - Format: YYYY-MM-DD

2. **Kelas** (dropdown)
   - Optional
   - Dynamic list dari database
   - Default: -- Semua Kelas --

3. **Siswa** (text input)
   - Optional
   - Search by nama OR NIS
   - LIKE query untuk partial match

4. **Status** (dropdown)
   - Optional
   - Options: Hadir, Izin, Sakit, Alpa
   - Default: -- Semua Status --

### Filter Query Builder

```php
$where = "WHERE p.tanggal = :tanggal";
$params = [':tanggal' => $filter_tanggal];

if (!empty($filter_kelas)) {
    $where .= " AND s.kelas = :kelas";
    $params[':kelas'] = $filter_kelas;
}

if (!empty($filter_siswa)) {
    $where .= " AND (s.nama LIKE :siswa OR s.nis LIKE :siswa)";
    $params[':siswa'] = "%$filter_siswa%";
}

if (!empty($filter_status)) {
    $where .= " AND p.status = :status";
    $params[':status'] = $filter_status;
}

$stmt = $pdo->prepare("SELECT ... $where ORDER BY p.jam_masuk DESC");
$stmt->execute($params);
```

### Statistics Cards

```
┌─────────────┬─────────┬────────┬────────┬───────┐
│   TOTAL     │ HADIR   │ IZIN   │ SAKIT  │ ALPA  │
│      25     │    22   │   1    │   2    │   0   │
└─────────────┴─────────┴────────┴────────┴───────┘
```

Dihitung dari hasil filter data.

### Table Display

| No | NIS | Nama | Kelas | JK | Jam Masuk | Status | Metode |
|----|----|------|-------|-----|----------|--------|--------|
| 1 | DTA-2026-0001 | Ahmad Fauzan | 1A | L | 07:15:32 | 🟢 Hadir | QR Scan |
| 2 | DTA-2026-0002 | Aisyah Putri | 1A | P | 07:18:45 | 🟢 Hadir | QR Scan |

Warna status:
- 🟢 Hadir: Green
- 🟡 Izin: Yellow
- 🔵 Sakit: Blue
- 🔴 Alpa: Red

### Export CSV

**Functionality:**
- Tombol "Export CSV" download file
- Format: laporan_presensi_[tanggal].csv
- Include BOM (\xEF\xBB\xBF) untuk Excel compatibility
- Header: NO, NIS, NAMA, KELAS, JK, TANGGAL, JAM, STATUS, METODE

**File Format:**
```csv
NO,NIS,NAMA,KELAS,JENIS KELAMIN,TANGGAL,JAM MASUK,STATUS,METODE
1,"DTA-2026-0001","Ahmad Fauzan","1A","Laki-laki","2026-08-15","07:15:32","Hadir","QR Scan"
2,"DTA-2026-0002","Aisyah Putri","1A","Perempuan","2026-08-15","07:18:45","Hadir","QR Scan"
```

### Print Functionality

**CSS Media Print:**
```css
@media print {
    .navbar, .sidebar, .filter-section {
        display: none;
    }
    .table {
        font-size: 11px;
    }
    page-break-inside: avoid;
}
```

---

## 8. ⚙️ Kelola User (Admin Only)

**File:** `users.php` (view), `tambah_user.php` (create), `edit_user.php` (update), `hapus_user.php` (delete)

**Access Control:**
- Admin hanya (role = 'admin')
- Cek di setiap halaman: `if ($_SESSION['role'] !== 'admin')`

**Fitur:**
- ✅ Daftar user (admin & petugas)
- ✅ Tambah user
- ✅ Edit user
- ✅ Hapus user
- ✅ Role management

**User Types:**
1. **Admin**
   - Full access ke semua fitur
   - Kelola user
   - Access laporan

2. **Petugas**
   - Hanya scan presensi
   - Baca laporan
   - Tidak ada akses kelola user

---

## 🎨 Design Features

### Color Scheme
```
Primary (Hijau): #2d7a4a
Secondary (Emas): #f39c12
Success (Hijau): #27ae60
Danger (Merah): #e74c3c
Warning (Kuning): #f39c12
Info (Biru): #3498db
```

### Responsive Design
- Mobile-first approach
- Breakpoints: 768px (tablet), 1024px (desktop)
- Touch-friendly buttons (min 44px)
- Readable font sizes

### Accessibility
- Semantic HTML
- ARIA labels
- Keyboard navigation
- High contrast colors
- Screen reader friendly

---

**Versi**: 1.0  
**Last Updated**: 2026-08-15

# ⚙️ Dokumentasi API dan Konfigurasi

Dokumentasi teknis untuk API endpoints dan konfigurasi sistem.

---

## 🔧 Struktur Project

```
Presensi/
├── index.php                    # Halaman redirect login/dashboard
├── login.php                    # Halaman login
├── logout.php                   # Proses logout
├── dashboard.php                # Dashboard utama
├── scan.php                     # Halaman scan QR Code
├── siswa.php                    # Daftar siswa
├── tambah_siswa.php             # Form tambah siswa
├── edit_siswa.php               # Form edit siswa
├── hapus_siswa.php              # Proses hapus siswa
├── generate_qr.php              # Tampil QR Code individual
├── cetak_qr.php                 # Cetak semua QR Code
├── laporan.php                  # Laporan presensi
├── users.php                    # Kelola user (admin only)
├── functions.php                # Fungsi helper
│
├── config/
│   └── database.php             # Konfigurasi database PDO
│
├── includes/
│   ├── header.php               # Header HTML
│   ├── navbar.php               # Navigation bar
│   ├── sidebar.php              # Sidebar navigasi
│   └── footer.php               # Footer
│
├── api/
│   └── scan_presensi.php        # API scan QR Code
│
├── assets/
│   ├── css/
│   │   └── style.css            # Custom CSS
│   ├── js/
│   │   └── script.js            # Custom JavaScript
│   └── img/                     # Folder untuk gambar
│
├── database/
│   └── dta_presensi.sql         # Database SQL
│
├── setup.php                    # Setup awal sistem (jalankan sekali)
├── README.md                    # Panduan umum
├── SETUP.md                     # Panduan setup
├── TESTING.md                   # Panduan testing
├── CONFIG.md                    # Dokumentasi ini
└── .setup                       # File indikator setup selesai
```

---

## 🔌 API Endpoints

### 1. **POST /api/scan_presensi.php**

**Deskripsi:** Memproses hasil scan QR Code dan menyimpan presensi.

**URL:** `http://localhost/presensi/api/scan_presensi.php`

**Method:** `POST`

**Headers:**
```
Content-Type: application/json
```

**Request Body:**
```json
{
    "qr_code": "DTA-2026-0001",
    "sesi": "Pagi"
}
```

`sesi` wajib diisi dengan `Pagi`, `Sore`, atau `Malam`.

**Response Success (Presensi Berhasil):**
```json
{
    "success": true,
    "message": "Presensi berhasil disimpan",
    "siswa": {
        "id": 1,
        "nama": "Ahmad Fauzan",
        "nis": "DTA-2026-0001",
        "kelas": "1A",
        "jenis_kelamin": "Laki-laki"
    },
    "presensi": {
        "tanggal": "2026-08-15",
        "jam_masuk": "07:15:32",
        "sesi": "Pagi",
        "status": "Hadir"
    }
}
```

**Response Duplicate (Sudah Presensi):**
```json
{
    "success": false,
    "duplicate": true,
    "message": "Siswa sudah melakukan presensi hari ini",
    "siswa": {
        "id": 1,
        "nama": "Ahmad Fauzan",
        "nis": "DTA-2026-0001",
        "kelas": "1A"
    },
    "presensi": {
        "id": 1,
        "status": "Hadir",
        "jam_masuk": "07:15:32"
    }
}
```

**Response Error (QR Tidak Terdaftar):**
```json
{
    "success": false,
    "message": "Siswa tidak ditemukan",
    "qr_code": "DTA-2026-0001"
}
```

**HTTP Status Code:**
- `200` - Success (Presensi berhasil atau sudah presensi)
- `400` - Bad Request (Input tidak valid)
- `404` - Not Found (QR Code tidak terdaftar)
- `401` - Unauthorized (Tidak login)
- `405` - Method Not Allowed
- `500` - Server Error

**Testing dengan cURL:**
```bash
curl -X POST http://localhost/presensi/api/scan_presensi.php \
  -H "Content-Type: application/json" \
  -d '{"qr_code":"DTA-2026-0001","sesi":"Pagi"}'
```

**Testing dengan Fetch API (JavaScript):**
```javascript
fetch('api/scan_presensi.php', {
    method: 'POST',
    headers: {
        'Content-Type': 'application/json'
    },
    body: JSON.stringify({
        qr_code: 'DTA-2026-0001',
        sesi: 'Pagi'
    })
})
.then(response => response.json())
.then(data => console.log(data))
.catch(error => console.error('Error:', error));
```

---

## 📊 Laporan Bulanan dan Ketepatan Waktu

Halaman `laporan.php` menyediakan pilihan laporan harian atau bulanan, diagram jumlah Hadir/Izin/Sakit/Alpa, serta ekspor CSV sesuai filter.

Admin dapat mengatur jam mulai sesi Pagi, Sore, dan Malam serta mengaktifkan atau menonaktifkan penghitungan tepat waktu/terlambat melalui `pengaturan_presensi.php`. Default toleransi adalah 5 menit. Petugas memilih sesi ketika scan QR atau menginput presensi. Data lama yang belum memiliki sesi dapat diperbarui melalui menu Kelola Presensi.

Database lama perlu menjalankan `database/migrations/20261020_laporan_bulanan_dan_ketepatan.sql` satu kali.

## 📊 Database Schema

### Tabel: users

```sql
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,  -- HASHED PASSWORD
    nama VARCHAR(100) NOT NULL,
    role ENUM('admin', 'petugas') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```

**Field Descriptions:**
- `id` - Primary key, auto increment
- `username` - Username unik untuk login
- `password` - Password yang sudah di-hash dengan `password_hash()`
- `nama` - Nama lengkap user
- `role` - Role user (admin atau petugas)
- `created_at` - Waktu akun dibuat
- `updated_at` - Waktu akun terakhir diubah

---

### Tabel: siswa

```sql
CREATE TABLE siswa (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nis VARCHAR(20) NOT NULL UNIQUE,
    nama VARCHAR(100) NOT NULL,
    jenis_kelamin ENUM('Laki-laki', 'Perempuan') NOT NULL,
    tempat_lahir VARCHAR(100),
    tanggal_lahir DATE,
    kelas VARCHAR(10) NOT NULL,
    alamat TEXT,
    nama_orang_tua VARCHAR(100),
    no_hp_orang_tua VARCHAR(15),
    qr_code VARCHAR(100),
    status ENUM('aktif', 'nonaktif') DEFAULT 'aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```

**Field Descriptions:**
- `id` - Primary key
- `nis` - Nomor Induk Siswa (unik, tidak boleh duplikat)
- `nama` - Nama lengkap siswa
- `jenis_kelamin` - Laki-laki atau Perempuan
- `tempat_lahir` - Tempat lahir
- `tanggal_lahir` - Tanggal lahir
- `kelas` - Kelas siswa (1A, 1B, 2A, dll)
- `alamat` - Alamat lengkap
- `nama_orang_tua` - Nama orang tua/wali
- `no_hp_orang_tua` - Nomor HP orang tua (untuk kontahhk)
- `qr_code` - Kode QR unik siswa
- `status` - Status siswa (aktif atau nonaktif)

**Contoh Data:**
```
id  | nis              | nama                | kelas | qr_code
1   | DTA-2026-0001    | Ahmad Fauzan        | 1A    | DTA-2026-0001
2   | DTA-2026-0002    | Aisyah Putri        | 1A    | DTA-2026-0002
3   | DTA-2026-0003    | Muhammad Rizky     | 2A    | DTA-2026-0003
```

---

### Tabel: presensi

```sql
CREATE TABLE presensi (
    id INT PRIMARY KEY AUTO_INCREMENT,
    siswa_id INT NOT NULL,
    tanggal DATE NOT NULL,
    jam_masuk TIME NOT NULL,
    status ENUM('Hadir', 'Izin', 'Sakit', 'Alpa') DEFAULT 'Hadir',
    metode ENUM('QR Scan', 'Manual') DEFAULT 'QR Scan',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (siswa_id) REFERENCES siswa(id) ON DELETE CASCADE,
    UNIQUE KEY unique_siswa_tanggal (siswa_id, tanggal)
);
```

**Field Descriptions:**
- `id` - Primary key
- `siswa_id` - Foreign key ke tabel siswa
- `tanggal` - Tanggal presensi
- `jam_masuk` - Waktu presensi (HH:MM:SS)
- `status` - Status presensi (Hadir, Izin, Sakit, Alpa)
- `metode` - Metode presensi (QR Scan atau Manual)
- `UNIQUE(siswa_id, tanggal)` - Mencegah presensi ganda

**Contoh Data:**
```
id | siswa_id | tanggal    | jam_masuk | status | metode
1  | 1        | 2026-08-15 | 07:15:32  | Hadir  | QR Scan
2  | 2        | 2026-08-15 | 07:18:45  | Hadir  | QR Scan
3  | 3        | 2026-08-15 | 07:22:10  | Hadir  | QR Scan
```

---

## 🔐 Keamanan dan Best Practices

### 1. Password Hashing

Semua password di-hash menggunakan `password_hash()` dengan algoritma BCRYPT.

**Contoh:**
```php
// Saat register/setup
$password = "admin123";
$hashed = password_hash($password, PASSWORD_BCRYPT);
// Simpan ke database: $hashed

// Saat login
$inputPassword = $_POST['password'];
if (password_verify($inputPassword, $dbPassword)) {
    // Password benar
} else {
    // Password salah
}
```

### 2. Prepared Statements

Semua query menggunakan Prepared Statements untuk mencegah SQL Injection.

**Contoh:**
```php
// ✓ AMAN (Prepared Statement)
$stmt = $pdo->prepare("SELECT * FROM siswa WHERE qr_code = :qr_code");
$stmt->execute([':qr_code' => $qr_code]);

// ✗ TIDAK AMAN (SQL Injection)
$stmt = $pdo->query("SELECT * FROM siswa WHERE qr_code = '$qr_code'");
```

### 3. Input Validation & Sanitasi

Semua input dari user divalidasi dan di-sanitasi.

```php
// Validasi dan sanitasi
$input = isset($_GET['search']) ? validateInput($_GET['search']) : '';
$output = sanitize($data);

// htmlspecialchars() untuk output
echo sanitize($siswa['nama']); // Output: Ahmad Fauzan (safe)
```

### 4. Session Security

Login menggunakan PHP Sessions dengan data terenkripsi.

```php
// Saat login berhasil
$_SESSION['user_id'] = $user['id'];
$_SESSION['username'] = $user['username'];
$_SESSION['nama'] = $user['nama'];
$_SESSION['role'] = $user['role'];

// Cek login di setiap halaman
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}
```

### 5. CORS dan API Security

API hanya menerima POST request dan memerlukan login.

```php
// Check login
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    exit();
}

// Check method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit();
}
```

---

## 🎨 CSS Variables

Sistem menggunakan CSS custom properties untuk warna dan styling.

```css
:root {
    --primary-color: #2d7a4a;       /* Hijau */
    --secondary-color: #f39c12;     /* Emas */
    --danger-color: #e74c3c;        /* Merah */
    --success-color: #27ae60;       /* Hijau gelap */
    --warning-color: #f39c12;       /* Emas */
    --info-color: #3498db;          /* Biru */
    --light-color: #ecf0f1;         /* Abu-abu muda */
    --dark-color: #2c3e50;          /* Abu-abu gelap */
}
```

Untuk mengubah tema warna:
1. Edit `assets/css/style.css`
2. Ubah nilai `:root` CSS variables
3. Refresh browser

---

## 📱 Responsive Breakpoints

```css
/* Mobile: < 768px */
@media (max-width: 768px) {
    /* Mobile-optimized styles */
}

/* Tablet: 768px - 1024px */
@media (min-width: 768px) and (max-width: 1024px) {
    /* Tablet styles */
}

/* Desktop: > 1024px */
@media (min-width: 1025px) {
    /* Desktop styles */
}
```

---

## 🕐 Timezone Configuration

Sistem menggunakan timezone `Asia/Jakarta` (WIB - Waktu Indonesia Barat).

Untuk mengubah timezone:

**File: `config/database.php`**
```php
date_default_timezone_set('Asia/Jakarta');
```

**Timezone lainnya:**
- `Asia/Makassar` - WITA (UTC+8)
- `Asia/Jayapura` - WIT (UTC+9)
- `Asia/Bangkok` - Thailand (UTC+7)
- `Asia/Manila` - Philippines (UTC+8)
- `UTC` - Waktu Universal

---

## 📚 Function Reference

### Database Functions (functions.php)

#### **getSiswaByQR($pdo, $qr_code)**
Ambil data siswa berdasarkan QR Code.
```php
$siswa = getSiswaByQR($pdo, 'DTA-2026-0001');
// Return: Array atau NULL
```

#### **checkPresensiHariIni($pdo, $siswa_id, $tanggal)**
Cek apakah siswa sudah presensi hari ini.
```php
$presensi = checkPresensiHariIni($pdo, 1);
// Return: Array atau NULL
```

#### **simpanPresensi($pdo, $siswa_id, $status, $metode)**
Simpan presensi ke database.
```php
$result = simpanPresensi($pdo, 1, 'Hadir', 'QR Scan');
// Return: ['success' => true/false, 'message' => '...', 'presensi' => [...]]
```

#### **getTotalSiswa($pdo)**
Hitung total siswa aktif.
```php
$total = getTotalSiswa($pdo);
// Return: int
```

#### **getHadirHariIni($pdo, $tanggal)**
Hitung siswa hadir hari ini.
```php
$hadir = getHadirHariIni($pdo);
// Return: int
```

#### **getTodayDate()**
Dapatkan tanggal hari ini (YYYY-MM-DD).
```php
$date = getTodayDate();
// Return: "2026-08-15"
```

---

## 🚀 Deployment Checklist

Sebelum production:

- [ ] Update database credentials di `config/database.php`
- [ ] Enable HTTPS/SSL
- [ ] Ganti password admin yang default
- [ ] Hapus file `setup.php`
- [ ] Setup backup database reguler
- [ ] Configure firewall rules
- [ ] Setup monitoring/logging
- [ ] Test semua fitur
- [ ] Security audit
- [ ] User training

---

## 📞 Support & Contact

Untuk pertanyaan teknis atau bug:
1. Cek dokumentasi: README.md, SETUP.md, TESTING.md
2. Review error log di `error_log`
3. Cek console browser (F12)
4. Hubungi administrator

---

**Versi**: 1.0  
**Last Updated**: 2026-08-15

# 📱 Sistem Presensi DTA - Diniyah Takmiliyah Awaliyah

Sistem presensi siswa berbasis web menggunakan HTML, CSS, JavaScript, PHP, dan MySQL.

## 🎯 Fitur Utama

- ✅ Login dengan username dan password
- ✅ Scan QR Code siswa menggunakan kamera HP
- ✅ Pencatatan presensi otomatis
- ✅ Pencegahan presensi ganda
- ✅ Dashboard dengan statistik kehadiran
- ✅ CRUD data siswa
- ✅ Generate dan cetak QR Code
- ✅ Laporan presensi harian/bulanan
- ✅ Diagram statistik status dan ketepatan waktu
- ✅ Laporan presensi dan tabungan qurban publik yang dapat dilihat tanpa login
- ✅ Pengaturan sesi pagi, sore, dan malam serta toleransi keterlambatan
- ✅ Tabungan qurban per siswa, rekap setoran, dan viewer orang tua terpisah
- ✅ Responsive dan mobile-friendly
- ✅ Desain modern dengan Bootstrap 5

---

## 💾 Struktur Folder

```
Presensi/
├── index.php                 # Halaman utama (redirect ke login/dashboard)
├── login.php                 # Halaman login
├── logout.php                # Proses logout
├── dashboard.php             # Dashboard utama
├── scan.php                  # Halaman scan QR Code
├── siswa.php                 # Daftar data siswa
├── tambah_siswa.php          # Tambah siswa
├── edit_siswa.php            # Edit siswa
├── hapus_siswa.php           # Hapus siswa
├── laporan.php               # Laporan presensi
├── users.php                 # Kelola user (admin only)
│
├── config/
│   └── database.php          # Konfigurasi database PDO
│
├── includes/
│   ├── header.php            # Header HTML
│   ├── navbar.php            # Navigation bar
│   ├── sidebar.php           # Sidebar navigasi
│   └── footer.php            # Footer
│
├── assets/
│   ├── css/
│   │   └── style.css         # Custom CSS
│   │
│   ├── js/
│   │   └── script.js         # Custom JavaScript
│   │
│   └── img/
│       └── (folder untuk gambar)
│
└── database/
    └── dta_presensi.sql      # Database SQL
```

---

## 🚀 Instalasi dan Setup

Untuk mengaktifkan tabungan qurban pada database yang sudah ada, jalankan migrasi `database/migrations/20261020_tabungan_qurban.sql` satu kali. Admin membuat akun viewer orang tua di menu **Tabungan Qurban**; orang tua dapat masuk melalui `login_orang_tua.php`.

Laporan publik tersedia di `laporan.php` dan `laporan_tabungan_qurban.php`, serta ditautkan pada halaman login. Laporan ini hanya menerima akses baca (GET) tanpa akun; permintaan perubahan (POST) ditolak. Perubahan data tetap dilakukan melalui halaman pengelolaan yang mewajibkan login pengguna/admin. Laporan qurban publik menampilkan rincian nama, kelas, saldo, dan riwayat setoran, jadi gunakan hanya jika publikasi data tersebut memang diizinkan.

Untuk mengaktifkan database kelompok pada database yang sudah ada, jalankan `database/migrations/20261020_database_kelompok.sql` satu kali. Pengisian tanpa login tersedia melalui `isi_database_kelompok.php`: siapa pun yang memiliki link dapat melihat dan mengubah semua data KK, atau menambahkan KK baru. Halaman admin `kelompok.php` dan portal orang tua `portal_kelompok.php` tetap tersedia.

**Perhatian privasi:** link pengisian kelompok memberikan akses tanpa login ke seluruh data keluarga, termasuk nama, tanggal lahir, alamat, dan nomor WhatsApp, serta mengizinkan perubahan. Bagikan link hanya kepada pihak yang dipercaya.

### 1. Buka XAMPP/Laragon

- **XAMPP**: Start Apache dan MySQL
- **Laragon**: Start Laragon

### 2. Import Database

1. Buka **phpMyAdmin**: http://localhost/phpmyadmin
2. Klik menu **Import**
3. Pilih file `database/dta_presensi.sql`
4. Klik **Import**

Database `dta_presensi` akan terbuat otomatis beserta tabel-tabel.

### 3. Akses Web App

- **Via PC/Laptop**: http://localhost/presensi
- **Via HP (di jaringan WiFi sama)**: http://[IP_KOMPUTER]/presensi
  - Cari IP komputer: Buka CMD, ketik `ipconfig`, lihat IPv4 Address

### 4. Login

**Username**: admin  
**Password**: admin123

---

## 📋 Data yang Sudah Tersedia

### Akun Admin
- **Username**: admin
- **Password**: admin123
- **Role**: admin

### Sample Siswa (5 siswa)
| NIS | Nama | Kelas |
|-----|------|-------|
| DTA-2026-0001 | Ahmad Fauzan | 1A |
| DTA-2026-0002 | Aisyah Putri | 1A |
| DTA-2026-0003 | Muhammad Rizky | 2A |
| DTA-2026-0004 | Siti Aulia | 2A |
| DTA-2026-0005 | Abdul Rahman | 3A |

---

## 🔐 Keamanan

Sistem menggunakan:
- PHP Sessions untuk login
- Password hashing dengan `password_hash()` dan `password_verify()`
- Prepared Statements (PDO) untuk mencegah SQL Injection
- Validasi input dan sanitasi output
- Proteksi halaman tanpa login
- CSRF token (untuk form penting)

---

## 📱 Akses dari HP

### Menggunakan WiFi

1. **Cari IP Komputer**:
   ```
   Di Windows: Buka CMD, ketik: ipconfig
   Lihat: IPv4 Address (contoh: 192.168.1.100)
   ```

2. **Di HP, Buka Browser**:
   ```
   http://[IP_KOMPUTER]/presensi
   Contoh: http://192.168.1.100/presensi
   ```

3. **Aktifkan Akses Kamera**:
   - Ketika diminta "Izinkan akses kamera?" → Tap **Izinkan**
   - Kamera akan digunakan untuk scan QR Code

### Via USB Tethering

1. Hubungkan HP ke PC via USB
2. Aktifkan USB Tethering di HP
3. Buka browser HP, akses: `http://192.168.1.100/presensi`

---

## 🎮 Cara Menggunakan

### Halaman Scan Presensi

1. Guru/Petugas login
2. Klik menu **Scan Presensi**
3. Kamera HP akan aktif
4. Arahkan kamera ke QR Code siswa
5. Sistem akan membaca dan menampilkan data siswa
6. Presensi disimpan otomatis
7. Scanner siap untuk siswa berikutnya

### Hasil Scan

**Jika berhasil**:
```
✓ PRESENSI BERHASIL

Nama: Ahmad Fauzan
Kelas: 1A
Jam: 07:15:32
Status: HADIR
```

**Jika sudah presensi hari ini**:
```
⚠ SUDAH PRESENSI

Ahmad Fauzan
Kelas 1A

Siswa sudah melakukan presensi hari ini.
```

**Jika QR tidak terdaftar**:
```
✕ QR CODE TIDAK TERDAFTAR

QR Code tersebut tidak ditemukan
dalam database siswa.
```

---

## 📊 Database Schema

### Tabel `users`
- `id` (Primary Key)
- `username` (Unique)
- `password` (Hashed)
- `nama`
- `role` (admin/petugas)
- `created_at`
- `updated_at`

### Tabel `siswa`
- `id` (Primary Key)
- `nis` (Unique)
- `nama`
- `jenis_kelamin`
- `tempat_lahir`
- `tanggal_lahir`
- `kelas`
- `alamat`
- `nama_orang_tua`
- `no_hp_orang_tua`
- `qr_code`
- `status` (aktif/nonaktif)

### Tabel `presensi`
- `id` (Primary Key)
- `siswa_id` (Foreign Key → siswa)
- `tanggal`
- `jam_masuk`
- `status` (Hadir/Izin/Sakit/Alpa)
- `metode` (QR Scan/Manual)
- Unique: (siswa_id + tanggal) → Cegah presensi ganda

---

## 🛠️ Teknologi yang Digunakan

- **Frontend**: HTML5, CSS3, JavaScript ES6, Bootstrap 5
- **Backend**: PHP 8+
- **Database**: MySQL 5.7+
- **QR Scanner**: html5-qrcode Library
- **Server**: Apache (XAMPP/Laragon)

---

## 📝 Tahap Pengembangan

- [x] Tahap 1: Struktur folder dan database
- [ ] Tahap 2: Login dan database connection
- [ ] Tahap 3: Dashboard
- [ ] Tahap 4: CRUD siswa
- [ ] Tahap 5: Generator QR Code
- [ ] Tahap 6: Scan QR dengan kamera
- [ ] Tahap 7: Penyimpanan presensi
- [ ] Tahap 8: Laporan presensi
- [ ] Tahap 9: Cetak QR Code
- [ ] Tahap 10: Testing dan perbaikan

---

## ⚠️ Catatan Penting

1. **Password Admin**: Jangan lupa untuk mengganti password admin setelah pertama kali login
2. **Timezone**: Sistem menggunakan timezone `Asia/Jakarta` (WIB)
3. **Mobile-First**: Desain prioritas HP Android untuk penggunaan scan QR
4. **Kompatibilitas**: Teston di browser:
   - Chrome/Chromium (Android)
   - Safari (iOS)
   - Firefox (Android)
   - Edge (Android)

---

## 🐛 Troubleshooting

### Koneksi Database Gagal
- Pastikan MySQL sudah running di XAMPP/Laragon
- Cek username dan password di `config/database.php`
- Database `dta_presensi` sudah di-import

### Kamera Tidak Bekerja
- Gunakan HTTPS atau localhost
- Izinkan akses kamera di browser
- Coba browser lain (Chrome recommended)

### Login Gagal
- Username: `admin`
- Password: `admin123`
- Pastikan database sudah di-import dengan benar

---

## 📧 Support

Untuk pertanyaan atau laporan bug, silakan hubungi administrator.

---

**Versi**: 1.0  
**Dibuat**: 2026  
**Lisensi**: Gratis untuk penggunaan internal DTA

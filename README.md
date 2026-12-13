# Sistem Presensi Generus HNH

Aplikasi presensi berbasis web untuk Generus (Generasi Penerus) HNH, menggunakan PHP, MySQL, dan Bootstrap 5.

## Fitur

- Login dengan username dan password
- Scan QR Code siswa menggunakan kamera HP
- Pencatatan presensi otomatis dengan pencegahan duplikat
- Absen manual dan kelola izin/sakit massal
- Dashboard dengan statistik kehadiran
- CRUD data siswa dan generate/cetak QR Code
- Laporan presensi harian dan bulanan
- Tabungan qurban per siswa dengan viewer orang tua
- Database kelompok/keluarga
- Portal kelompok dan portal orang tua
- Pengaturan sesi (pagi/sore/malam) dan toleransi keterlambatan
- Laporan publik (tanpa login) untuk presensi dan tabungan qurban
- Responsive dan mobile-friendly

## Instalasi

### 1. Clone repo

```bash
git clone https://github.com/generus-kartim/generus-HNH.git
cd generus-HNH
```

### 2. Konfigurasi database

```bash
cp config/database.example.php config/database.php
```

Edit `config/database.php` sesuai konfigurasi lokal Anda (host, username, password, nama database).

### 3. Import database

1. Buka phpMyAdmin: `http://localhost/phpmyadmin`
2. Import file `database/dta_presensi.sql`

Jika mengaktifkan fitur tambahan, jalankan migrasi berikut satu kali:

| Fitur | File Migrasi |
|-------|-------------|
| Tabungan qurban | `database/migrations/20261020_tabungan_qurban.sql` |
| Database kelompok | `database/migrations/20261020_database_kelompok.sql` |
| Laporan bulanan & ketepatan | `database/migrations/20261020_laporan_bulanan_dan_ketepatan.sql` |

### 4. Jalankan server

- **Laragon / XAMPP**: Pastikan Apache dan MySQL aktif, lalu akses `http://localhost/HNH`

### 5. Login pertama

| Username | Password | Role  |
|----------|----------|-------|
| admin    | admin123 | admin |

> Segera ganti password admin setelah login pertama.

## Struktur Folder

```
HNH/
├── config/
│   ├── database.php          # Konfigurasi database (tidak di-commit)
│   └── database.example.php  # Template konfigurasi
├── database/
│   ├── dta_presensi.sql      # Skema dan data awal
│   └── migrations/           # Migrasi fitur tambahan
├── includes/
│   ├── header.php
│   ├── navbar.php
│   ├── sidebar.php
│   └── footer.php
├── assets/
│   ├── css/style.css
│   └── js/script.js
├── api/
│   └── scan_presensi.php     # Endpoint scan QR
├── index.php
├── login.php / logout.php
├── dashboard.php
├── scan.php                  # Scan QR Code
├── siswa.php / tambah_siswa.php / edit_siswa.php / hapus_siswa.php
├── absen_harian.php / absen_manual.php
├── kelola_izin_sakit.php / input_izin_sakit_massal.php
├── laporan.php / laporan_tabungan_qurban.php
├── tabungan_qurban.php / viewer_tabungan_qurban.php
├── kelompok.php / portal_kelompok.php / isi_database_kelompok.php
├── login_kelompok.php / login_orang_tua.php
├── generate_qr.php / cetak_qr.php
├── pengaturan_presensi.php
└── users.php
```

## Teknologi

- **Backend**: PHP 8+
- **Database**: MySQL 5.7+
- **Frontend**: Bootstrap 5, HTML5, CSS3, JavaScript ES6
- **QR Scanner**: html5-qrcode
- **Server**: Apache (Laragon / XAMPP)

## Catatan Privasi

- **Laporan publik** (`laporan.php`, `laporan_tabungan_qurban.php`) dapat diakses tanpa login — aktifkan hanya jika publikasi data diizinkan.
- **Link pengisian kelompok** (`isi_database_kelompok.php`) memberi akses tanpa login ke seluruh data keluarga. Bagikan hanya kepada pihak yang dipercaya.

## Troubleshooting

| Masalah | Solusi |
|---------|--------|
| Koneksi database gagal | Cek `config/database.php`, pastikan MySQL aktif dan database sudah di-import |
| Kamera tidak bekerja | Gunakan HTTPS atau localhost, izinkan akses kamera di browser |
| Login gagal | Pastikan database sudah di-import, coba username `admin` / password `admin123` |

---

**Versi**: 1.0 | **Lisensi**: Internal use only

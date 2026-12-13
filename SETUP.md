# 🚀 Panduan Setup Sistem Presensi DTA

Panduan lengkap untuk instalasi dan setup awal sistem presensi DTA.

## ✅ Persyaratan

- **XAMPP** atau **Laragon** (sudah terinstall)
- **Apache** (running)
- **MySQL** (running)
- **PHP 7.4+** atau **PHP 8.0+**
- **Browser modern** (Chrome, Firefox, Safari, Edge)
- **File manager** (Windows Explorer atau sejenisnya)

---

## 📋 Langkah-Langkah Setup

### Langkah 1: Download dan Extract Project

1. **Buat folder project** di direktori web server:
   - **XAMPP**: `C:\xampp\htdocs\presensi`
   - **Laragon**: `C:\laragon\www\presensi`

2. **Copy semua file** dari project ke folder tersebut

3. **Struktur folder** harus seperti ini:
   ```
   presensi/
   ├── assets/
   ├── config/
   ├── database/
   ├── includes/
   ├── dashboard.php
   ├── login.php
   ├── logout.php
   ├── functions.php
   ├── setup.php
   ├── index.php
   └── ... (file lainnya)
   ```

---

### Langkah 2: Jalankan Server

#### XAMPP:
1. Buka **XAMPP Control Panel**
2. Klik **Start** pada **Apache**
3. Klik **Start** pada **MySQL**
4. Tunggu sampai berwarna **hijau** (running)

#### Laragon:
1. Buka **Laragon**
2. Klik **Start All**
3. Tunggu sampai status menunjukkan **running**

---

### Langkah 3: Import Database

#### Via phpMyAdmin:

1. **Buka phpMyAdmin**:
   - XAMPP: http://localhost/phpmyadmin
   - Laragon: http://127.0.0.1/phpmyadmin

2. **Login** (default username: `root`, password: kosong)

3. **Klik menu "Import"** di bagian atas

4. **Pilih file database**:
   - Tekan **"Choose File"**
   - Navigasi ke folder project: `database/dta_presensi.sql`
   - Pilih file dan klik **Open**

5. **Klik "Import"** di bagian bawah

6. **Tunggu proses selesai**
   - Akan muncul notifikasi: "Import has been successfully finished"
   - Database `dta_presensi` sudah terbuat

7. **Verifikasi database**:
   - Pilih database `dta_presensi` dari sidebar kiri
   - Pastikan tabel muncul: `users`, `siswa`, `presensi`, `kelompok_kk`, `kelompok_orang_tua`, `kelompok_anak`, dan `akun_kelompok_orang_tua`

#### Upgrade database yang sudah digunakan

Jika database dibuat dari versi proyek sebelumnya, import `database/migrations/20261020_laporan_bulanan_dan_ketepatan.sql` melalui phpMyAdmin satu kali. Migrasi menambahkan kolom sesi presensi dan tabel pengaturan jadwal. Database baru yang dibuat dari `database/dta_presensi.sql` sudah menyertakan perubahan tersebut dan tidak memerlukan migrasi.

Untuk memasang tabungan qurban pada database yang sudah digunakan, import `database/migrations/20261020_tabungan_qurban.sql` satu kali setelah migrasi laporan bulanan (jika belum pernah dijalankan). Migrasi ini membuat tabel transaksi dan akun viewer orang tua tanpa menghapus data lama.

Setelah migrasi, staf login seperti biasa dan buka menu **Tabungan Qurban** untuk mencatat setoran serta mengelola rekap. Admin membuat akun viewer per siswa di halaman itu dan membagikan alamat `login_orang_tua.php`, username, serta password kepada orang tua secara pribadi. Orang tua masuk untuk melihat saldo dan riwayat hanya bagi siswa yang ditautkan ke akunnya.

Untuk database kelompok, import `database/migrations/20261020_database_kelompok.sql` satu kali setelah migrasi fitur sebelumnya. Migrasi ini tidak menghapus data lama. Admin lalu membuka menu **Database Kelompok**, membuat akun untuk setiap KK, dan menyampaikan username/password kepada orang tua. Orang tua masuk melalui `login_kelompok.php` untuk mengisi dan memperbarui data KK masing-masing; admin dapat mengedit semua KK dan menonaktifkan atau mereset akun orang tua.

Nomor urut KK dibuat otomatis. Status **Masih aktif**, **Pindah**, dan **Sambung** dicatat terpisah untuk KK, orang tua, dan setiap anak. Jumlah anak dihitung otomatis dari daftar anak.

---

### Langkah 4: Setup Admin dan Password

1. **Buka browser** dan akses:
   - **XAMPP**: http://localhost/presensi/setup.php
   - **Laragon**: http://127.0.0.1/presensi/setup.php

2. **Form Setup akan tampil**:
   ```
   Username Admin: [admin]
   Nama Lengkap: [Masukkan nama]
   Password: [Masukkan password minimal 6 karakter]
   Konfirmasi Password: [Ulang password]
   ```

3. **Isi form**:
   - **Username Admin**: Bisa diganti atau tetap `admin`
   - **Nama Lengkap**: Masukkan nama administrator, contoh: "Muhammad Admin"
   - **Password**: Masukkan password yang aman, minimal 6 karakter
   - **Konfirmasi Password**: Ketik ulang password yang sama

4. **Klik "Selesaikan Setup"**

5. **Jika berhasil**:
   - Akan muncul notifikasi: "Setup Berhasil!"
   - Klik tombol **"Ke Halaman Login"**

6. **Catatan Penting**:
   - Setelah setup selesai, **HAPUS file `setup.php`** untuk keamanan
   - File setup hanya untuk inisialisasi awal
   - Admin dapat mengatur jam sesi dan mengaktifkan rekap keterlambatan dari menu **Pengaturan Presensi**

---

### Langkah 5: Login ke Sistem

1. **Buka login page**:
   - XAMPP: http://localhost/presensi/login.php
   - Laragon: http://127.0.0.1/presensi/login.php

2. **Masukkan credentials**:
   - **Username**: Sesuai yang Anda atur di setup (default: `admin`)
   - **Password**: Sesuai yang Anda atur di setup

3. **Klik "Login"**

4. **Jika berhasil**, Anda akan masuk ke **Dashboard**

---

## 📱 Akses dari HP (WiFi)

### Cara 1: Cari IP Komputer

1. **Di Komputer (Windows)**:
   - Buka **Command Prompt** (Win + R, ketik `cmd`)
   - Ketik: `ipconfig`
   - Cari baris: **IPv4 Address**
   - Contoh: `192.168.1.100`

2. **Di HP**:
   - Pastikan HP terhubung dengan **WiFi yang sama** dengan komputer
   - Buka browser
   - Ketik: `http://[IP_KOMPUTER]/presensi`
   - Contoh: `http://192.168.1.100/presensi`
   - Tekan Enter

3. **Jika berhasil**:
   - Halaman login akan tampil
   - Login dengan username dan password yang sudah dibuat

### Cara 2: Via USB Tethering

1. **Hubungkan HP ke komputer via USB cable**
2. **Aktifkan USB Tethering** di HP:
   - Pengaturan → More → USB Tethering → On
3. **Di browser HP**:
   - Akses: `http://192.168.1.100/presensi` (sesuaikan IP)

---

## 🎮 Fitur yang Sudah Tersedia

### Setelah Login, Anda Bisa:

1. **Dashboard**
   - Melihat statistik kehadiran harian
   - Presensi terbaru
   - Menu cepat

2. **Scan Presensi** (Fitur Utama)
   - Aktivasi kamera HP
   - Scan QR Code siswa
   - Pencatatan otomatis presensi
   - Pencegahan presensi ganda

3. **Data Siswa**
   - Melihat daftar siswa
   - Mencari siswa
   - Mengedit data
   - Menghapus siswa
   - Melihat QR Code

4. **Laporan**
   - Laporan presensi harian
   - Laporan bulanan
   - Filter berdasarkan tanggal, kelas, siswa

---

## ⚙️ Konfigurasi Lanjutan

### File Penting:

1. **`config/database.php`**
   - Konfigurasi koneksi database
   - Username: `root` (default XAMPP/Laragon)
   - Password: kosong (default)
   - Nama database: `dta_presensi`

2. **`functions.php`**
   - Fungsi-fungsi helper
   - Fungsi database
   - Fungsi keamanan

3. **`login.php`**
   - Sistem login
   - Validasi username/password
   - Hashing password

### Mengubah Timezone:

Jika Anda ingin mengubah timezone dari `Asia/Jakarta` ke timezone lain:

1. Buka `config/database.php`
2. Tambahkan baris:
   ```php
   date_default_timezone_set('Asia/Jakarta');
   ```
3. Ganti `'Asia/Jakarta'` dengan timezone Anda

Timezone populer:
- `Asia/Jakarta` - Indonesia (WIB)
- `Asia/Makassar` - Indonesia Timur (WITA)
- `Asia/Jayapura` - Indonesia Timur (WIT)
- `Asia/Bangkok` - Thailand
- `Asia/Manila` - Philippines
- `UTC` - Waktu Universal

---

## 🐛 Troubleshooting

### Error: "Koneksi Database Gagal"

**Penyebab**: MySQL tidak running atau konfigurasi database salah

**Solusi**:
1. Pastikan MySQL sudah running (XAMPP/Laragon)
2. Cek file `config/database.php`
3. Pastikan nama database `dta_presensi` sudah di-import
4. Restart Apache dan MySQL

### Error: "Table not found"

**Penyebab**: Database belum di-import dengan benar

**Solusi**:
1. Buka phpMyAdmin
2. Hapus database `dta_presensi` (jika ada)
3. Import ulang file `database/dta_presensi.sql`
4. Refresh halaman

### Error: "Setup already complete"

**Penyebab**: File `setup.php` sudah pernah dijalankan sebelumnya

**Solusi**:
1. Hapus file `.setup` dari folder project
2. Akses kembali `setup.php`
3. Jika ingin reset, hapus database dan import ulang SQL

### Login Gagal / Password Salah

**Penyebab**: Belum menjalankan setup.php atau password belum di-hash

**Solusi**:
1. Jalankan `setup.php` kembali
2. Isi form setup dengan benar
3. Password akan di-hash otomatis
4. Login dengan credentials yang baru

### Kamera HP Tidak Bekerja

**Penyebab**: Browser tidak mengizinkan akses kamera

**Solusi**:
1. **Chrome/Edge**: 
   - Buka alamat bar → klik ikon kamera yang terblokir
   - Pilih "Always allow"
   - Reload halaman

2. **Safari (iOS)**:
   - Pengaturan → Privasi → Kamera
   - Izinkan akses untuk Safari
   - Reload halaman

3. **Gunakan HTTPS**:
   - Akses kamera memerlukan HTTPS di produksi
   - Untuk development, localhost sudah cukup

4. **Coba browser lain**:
   - Chrome (recommended untuk Android)
   - Firefox (Android)
   - Edge (Android/Windows)

---

## 📚 Panduan Penggunaan

### Scan Presensi:

1. **Klik tombol "SCAN PRESENSI"** di dashboard
2. **Izinkan akses kamera** saat diminta
3. **Arahkan kamera ke QR Code** siswa
4. **Tunggu hasil muncul**:
   - ✓ Jika berhasil: Tampil data siswa + konfirmasi
   - ⚠️ Jika sudah presensi: Tampil notifikasi "Sudah presensi hari ini"
   - ✕ Jika QR tidak dikenal: Tampil error
5. **Scanner siap untuk siswa berikutnya**

### Tambah Siswa Manual:

1. Klik menu **"Data Siswa"**
2. Klik tombol **"+ Tambah Siswa"**
3. Isi form data siswa
4. QR Code akan di-generate otomatis
5. Klik **"Simpan"**

### Cetak QR Code:

1. Klik menu **"Data Siswa"**
2. Cari siswa yang ingin di-cetak QR-nya
3. Klik tombol **"Cetak QR"** atau icon printer
4. Halaman cetak akan terbuka
5. Gunakan Ctrl + P untuk cetak

---

## 🔐 Tips Keamanan

1. **Jangan bagikan file `.env` atau config database**
2. **Hapus `setup.php` setelah setup selesai**
3. **Gunakan password yang kuat** (minimal 8 karakter, mix case & angka)
4. **Ubah password admin** secara berkala
5. **Backup database** secara rutin
6. **Hanya akses via HTTPS** di production
7. **Batasi akses file upload** jika ada

---

## 📞 Support

Jika ada masalah atau pertanyaan:
1. Cek file log error PHP (error_log)
2. Cek console browser (F12 → Console)
3. Cek database via phpMyAdmin
4. Hubungi administrator sistem

---

## 📝 Catatan Tambahan

- **Versi Sistem**: 1.0
- **Teknologi**: HTML5, CSS3, JavaScript ES6, PHP 8+, MySQL 5.7+
- **Browser Support**: Chrome, Firefox, Safari, Edge (terbaru)
- **Mobile Support**: Android, iOS, Tablet
- **License**: Gratis untuk penggunaan internal

---

**Setup selesai! Selamat menggunakan Sistem Presensi DTA 📱**

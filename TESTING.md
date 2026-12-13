# 🧪 Panduan Testing Sistem Presensi DTA

Panduan lengkap untuk testing dan troubleshooting sistem presensi DTA.

---

## ✅ Checklist Testing

### 1. Testing Database dan Setup

- [ ] Database `dta_presensi` sudah dibuat
- [ ] Tabel `users`, `siswa`, `presensi` ada di database
- [ ] File `config/database.php` terhubung dengan benar
- [ ] File `.setup` ada di folder project (indikator setup selesai)

**Cara testing:**
```
1. Buka phpMyAdmin: http://localhost/phpmyadmin
2. Pilih database `dta_presensi`
3. Lihat tabel: users, siswa, presensi
4. Klik tabel siswa, lihat 5 data sample
```

---

### 2. Testing Login

- [ ] Halaman login bisa diakses: `http://localhost/presensi/login.php`
- [ ] Tombol "Mulai Scan" muncul jelas
- [ ] Form login berfungsi dengan benar

**Test Cases:**

| No | Username | Password | Hasil Expected |
|----|----------|----------|---|
| 1 | admin | admin123 | Login berhasil, redirect ke dashboard |
| 2 | admin | salah | Error message: "Username atau password salah" |
| 3 | salah | admin123 | Error message: "Username atau password salah" |
| 4 | (kosong) | (kosong) | Error message: "Username dan password harus diisi" |
| 5 | admin | (kosong) | Error message: "Username dan password harus diisi" |

**Testing:**
```
1. Buka http://localhost/presensi
2. Akan redirect ke login.php
3. Coba login dengan username: admin, password: admin123
4. Jika berhasil, akan masuk ke dashboard
```

---

### 3. Testing Dashboard

- [ ] Dashboard menampilkan statistik: Total Siswa, Hadir, Belum Hadir, Persentase
- [ ] Tombol "SCAN PRESENSI" muncul dan besar (mudah ditekan)
- [ ] Menu quick access tersedia
- [ ] Presensi terbaru ditampilkan

**Testing:**
```
1. Login dengan akun admin
2. Lihat Dashboard
3. Verifikasi statistik:
   - Total Siswa: 5 (dari data sample)
   - Hadir: 0 (belum ada presensi)
   - Belum Hadir: 5
   - Persentase: 0%
4. Klik tombol "SCAN PRESENSI" - harus bisa masuk ke halaman scan
```

---

### 4. Testing Data Siswa (CRUD)

#### 4.1 Read (Lihat Daftar Siswa)

- [ ] Halaman siswa.php bisa diakses
- [ ] Daftar 5 siswa sample tampil
- [ ] Kolom: NIS, Nama, Kelas, Jenis Kelamin, Orang Tua, Aksi

**Testing:**
```
1. Login → Klik menu "Data Siswa"
2. Lihat daftar siswa dengan data:
   - DTA-2026-0001 | Ahmad Fauzan | 1A | Laki-laki | ...
   - DTA-2026-0002 | Aisyah Putri | 1A | Perempuan | ...
   - DTA-2026-0003 | Muhammad Rizky | 2A | Laki-laki | ...
   - DTA-2026-0004 | Siti Aulia | 2A | Perempuan | ...
   - DTA-2026-0005 | Abdul Rahman | 3A | Laki-laki | ...
```

#### 4.2 Create (Tambah Siswa)

- [ ] Tombol "+ Tambah Siswa" berfungsi
- [ ] Form tambah siswa lengkap dan valid
- [ ] Siswa baru bisa disimpan ke database
- [ ] QR Code otomatis di-generate

**Testing:**
```
1. Klik menu "Data Siswa"
2. Klik tombol "+ Tambah Siswa"
3. Isi form:
   - NIS: DTA-2026-0006
   - Nama: Fatimah Az-Zahra
   - Jenis Kelamin: Perempuan
   - Tempat Lahir: Bandung
   - Tanggal Lahir: 2015-06-10
   - Kelas: 3A
   - Alamat: Jl. Sudirman No. 999
   - Nama Orang Tua: Ibu Fatimah
   - No HP: 081234567895
4. Klik "Simpan Siswa"
5. Verifikasi:
   - Alert "Siswa baru berhasil ditambahkan!" muncul
   - Siswa baru ada di daftar
   - QR Code sudah ter-generate (DTA-2026-0006)
```

#### 4.3 Update (Edit Siswa)

- [ ] Tombol Edit berfungsi
- [ ] Form edit menampilkan data lama
- [ ] Data bisa diubah
- [ ] Perubahan tersimpan

**Testing:**
```
1. Klik menu "Data Siswa"
2. Cari siswa "Ahmad Fauzan"
3. Klik tombol "Edit"
4. Ubah data:
   - Nama: Ahmad Fauzan Pratama
   - No HP: 081234567891 (ubah angka terakhir)
5. Klik "Simpan Perubahan"
6. Verifikasi: Nama dan No HP terupdate
```

#### 4.4 Delete (Hapus Siswa)

- [ ] Tombol Hapus berfungsi
- [ ] Konfirmasi muncul sebelum hapus
- [ ] Siswa terhapus dari database beserta presensinya

**Testing:**
```
1. Klik menu "Data Siswa"
2. Cari siswa "Fatimah Az-Zahra" (siswa yang baru dibuat)
3. Klik tombol "Hapus"
4. Konfirmasi dialog muncul
5. Klik OK untuk confirm
6. Verifikasi:
   - Alert "Siswa berhasil dihapus!" muncul
   - Siswa tidak ada di daftar lagi
```

---

### 5. Testing QR Code Generation

- [ ] Halaman generate_qr.php bisa diakses
- [ ] QR Code tampil untuk siswa individual
- [ ] QR Code bisa dicetak
- [ ] Halaman cetak_qr.php menampilkan semua QR Code

**Testing:**
```
1. Login → Data Siswa → Clik siswa "Ahmad Fauzan"
2. Klik tombol "QR"
3. Verifikasi:
   - Tampil halaman dengan QR Code
   - Muncul info: Nama, NIS, Kelas
   - Tombol "Cetak QR Code" ada
4. Klik "Cetak QR Code" → Print preview muncul
5. Kembali → Klik "Cetak Semua QR Code"
6. Verifikasi: Semua siswa dalam format grid rapi
```

---

### 6. Testing Scan QR Code (FITUR UTAMA)

#### 6.1 Persiapan HP/Device

**Android:**
1. Pastikan HP terhubung dengan WiFi yang sama dengan komputer
2. Cari IP komputer: CMD → `ipconfig` → IPv4 Address
3. Buka Chrome HP
4. Akses: `http://[IP_KOMPUTER]/presensi`
5. Login dengan admin

**iOS:**
1. Pastikan HP terhubung WiFi yang sama
2. Buka Safari
3. Akses: `http://[IP_KOMPUTER]/presensi`
4. Login dengan admin

#### 6.2 Testing Scan

- [ ] Halaman scan.php bisa diakses via HP
- [ ] Tombol "Mulai Scan" berfungsi
- [ ] Kamera aktif dan menampilkan preview
- [ ] QR Code bisa dibaca

**Testing:**
```
1. Di HP: Login → Klik "Scan Presensi"
2. Klik tombol "Mulai Scan"
3. Izinkan akses kamera jika diminta
4. Camera feed harus muncul
5. Arahkan ke QR Code siswa (gunakan generate_qr.php atau cetak_qr.php)
6. Tunggu scanning...
7. Verifikasi hasil:
   ✓ Berhasil: Tampil nama, kelas, jam, status
   ⚠ Sudah presensi: Tampil warning
   ✕ Tidak terdaftar: Tampil error
```

#### 6.3 Test Berbagai Skenario Scan

**Scenario 1: Presensi Pertama Kali**
```
1. Scan QR Code Ahmad Fauzan (DTA-2026-0001)
2. Expected:
   - ✓ PRESENSI BERHASIL
   - Nama: Ahmad Fauzan
   - Kelas: 1A
   - Jam: [waktu sekarang]
   - Status: HADIR
   - Suara success muncul
   - Log di sebelah kanan terupdate
   - Setelah 3 detik, scanner siap scan berikutnya
```

**Scenario 2: Duplikasi Presensi**
```
1. Scan QR Code Ahmad Fauzan lagi (DTA-2026-0001)
2. Expected:
   - ⚠ SUDAH PRESENSI
   - Nama: Ahmad Fauzan, Kelas: 1A
   - Pesan: "Siswa sudah melakukan presensi hari ini"
   - Suara warning muncul
   - Presensi tidak disimpan ganda (cek database)
```

**Scenario 3: QR Code Tidak Terdaftar**
```
1. Input QR Code palsu: DTA-2026-9999
2. Expected:
   - ✕ QR CODE TIDAK TERDAFTAR
   - Pesan: "QR Code tersebut tidak ditemukan dalam database siswa"
   - Suara error muncul
```

**Scenario 4: Multiple Scan**
```
1. Scan 3-4 siswa berbeda berturut-turut:
   - Ahmad Fauzan (DTA-2026-0001)
   - Aisyah Putri (DTA-2026-0002)
   - Muhammad Rizky (DTA-2026-0003)
2. Verifikasi:
   - Masing-masing presensi berhasil
   - Log di sebelah kanan menampilkan 3-4 riwayat
   - Database menyimpan semua presensi dengan jam berbeda
```

---

### 7. Testing Laporan Presensi

- [ ] Halaman laporan.php bisa diakses
- [ ] Filter tanggal, kelas, siswa, status bekerja
- [ ] Statistik presensi tampil dengan benar
- [ ] Export CSV berfungsi
- [ ] Print berfungsi

**Testing:**
```
1. Login → Klik menu "Laporan"
2. Verifikasi statistik:
   - Total Presensi: [jumlah scan]
   - Hadir: [jumlah hadir]
   - Izin/Sakit/Alpa: 0
3. Filter berdasarkan kelas: 1A
   - Expected: Hanya siswa kelas 1A yang tampil
4. Cari siswa: "Ahmad Fauzan"
   - Expected: Hanya Ahmad Fauzan yang tampil
5. Klik "Export CSV"
   - Expected: File CSV download dengan data presensi
6. Klik "Cetak"
   - Expected: Print preview muncul
```

---

### 8. Testing Kelola Presensi

- [ ] Presensi dengan semua status tampil dan dapat difilter
- [ ] Status Alpa dapat diubah menjadi Sakit, Izin, atau Hadir
- [ ] Status yang dipilih tersimpan dan ditampilkan setelah halaman dimuat ulang
- [ ] Presensi Hadir/Alpa tidak dapat dihapus dari halaman ini

**Testing:**
```
1. Login → Klik menu "Kelola Presensi"
2. Filter status: Alpa, lalu cari presensi yang ingin diperbarui
3. Klik "Ubah", pilih status "Sakit", lalu "Simpan Perubahan"
4. Verifikasi pesan sukses dan status presensi berubah menjadi Sakit
5. Ulangi dengan status Hadir, Izin, dan Alpa untuk memastikan semua opsi tersimpan
```

---

### 9. Testing Laporan Bulanan dan Ketepatan Waktu

- [ ] Mode laporan bulanan menampilkan seluruh tanggal pada bulan terpilih
- [ ] Diagram bulanan mengikuti filter kelas, siswa, dan status
- [ ] Pengaturan jam mulai tiap sesi dan toleransi dapat disimpan oleh admin
- [ ] Scan QR dan input manual merekam sesi yang dipilih
- [ ] Dengan fitur aktif, presensi Hadir sampai 5 menit setelah jam sesi diklasifikasikan tepat waktu
- [ ] Presensi Hadir lewat dari toleransi diklasifikasikan terlambat
- [ ] Dengan fitur nonaktif, kolom dan statistik ketepatan waktu disembunyikan

---

### 10. Testing Tabungan Qurban dan Viewer Orang Tua

- [ ] Admin/petugas dapat mencatat setoran untuk siswa aktif
- [ ] Nilai setoran, tanggal, dan catatan tampil di riwayat
- [ ] Edit dan hapus setoran memperbarui saldo
- [ ] Rekap saldo per siswa dan filter nama/NIS, kelas, bulan berfungsi
- [ ] Hanya admin dapat membuat, reset, atau menonaktifkan akun viewer orang tua
- [ ] Viewer hanya dapat melihat data siswa yang tertaut ke akun
- [ ] Akun nonaktif tidak dapat masuk dan sesi viewer lama tidak dapat membuka laporan

**Testing:**
```
1. Login sebagai petugas, buka "Tabungan Qurban", lalu catat setoran untuk salah satu siswa.
2. Pastikan setoran muncul di riwayat dan total saldo siswa bertambah.
3. Edit nominal dan pastikan saldo berubah; lalu uji hapus transaksi.
4. Login sebagai admin, buat akun viewer untuk siswa tersebut dan bagikan kredensial uji.
5. Login di jendela privat melalui login_orang_tua.php; verifikasi hanya saldo dan riwayat siswa tertaut terlihat.
6. Nonaktifkan akun dari halaman staf dan pastikan akun tidak dapat login kembali.
```

---

### 11. Testing Database Kelompok dan Portal Orang Tua

- [ ] Admin dapat membuat akun orang tua dan nomor urut KK dibuat otomatis
- [ ] Orang tua dapat mengisi dan mengedit data KK sendiri, tetapi tidak dapat membuka KK lain dengan mengganti ID
- [ ] Admin dapat melihat dan mengedit semua KK
- [ ] Data orang tua mencakup tanggal lahir, alamat, pekerjaan, nomor WhatsApp, dan status
- [ ] Data anak mendukung beberapa anak dan mencakup tanggal lahir, kelas sekolah bebas, kelas pengajian, jenis kelamin, dan status
- [ ] Jumlah anak di daftar admin dan portal dihitung dari data anak tersimpan
- [ ] Status aktif, pindah, dan sambung dapat disimpan terpisah pada KK, orang tua, dan anak
- [ ] Akun yang dinonaktifkan tidak dapat login dan sesi aktifnya ditolak pada permintaan berikutnya

**Testing:**
```
1. Jalankan migrasi database kelompok satu kali pada database pengujian.
2. Login sebagai admin, buat akun KK, lalu catat nomor urut yang diberikan.
3. Login melalui login_kelompok.php dan lengkapi data orang tua serta dua anak dengan kelas berbeda.
4. Simpan, muat ulang halaman, pastikan jumlah anak dan seluruh data tetap sesuai.
5. Edit status KK, orang tua, dan salah satu anak; pastikan ketiga status tersimpan masing-masing.
6. Buat KK lain dan coba akses portal dari akun pertama; pastikan data yang tampil hanya KK akun tersebut.
7. Edit data melalui menu admin dan pastikan perubahan tampil di portal orang tua.
8. Nonaktifkan akun dari admin, lalu pastikan login baru dan sesi portal yang masih aktif ditolak.
```

### 12. Testing Kelola User (Admin Only)

- [ ] Halaman users.php bisa diakses (admin only)
- [ ] Tampil daftar user
- [ ] Admin bisa tambah user
- [ ] Admin bisa edit user
- [ ] Admin bisa hapus user

**Note:** File `tambah_user.php`, `edit_user.php`, `hapus_user.php` belum dibuat. Untuk testing lengkap, buatkan file ini terlebih dahulu.

---

## 🐛 Troubleshooting

### Masalah: Koneksi Database Gagal

**Penyebab:**
- MySQL tidak running
- Konfigurasi database salah
- Database belum di-import

**Solusi:**
1. Start MySQL di XAMPP/Laragon
2. Cek `config/database.php`:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   define('DB_NAME', 'dta_presensi');
   ```
3. Buka phpMyAdmin, import `database/dta_presensi.sql`
4. Refresh halaman

---

### Masalah: Login Gagal

**Penyebab:**
- Setup belum dilakukan
- Password belum di-hash
- Database kosong

**Solusi:**
1. Jalankan `setup.php` di browser
2. Isi form dengan benar
3. Klik "Selesaikan Setup"
4. Coba login dengan credentials yang baru

---

### Masalah: Kamera Tidak Bekerja

**Penyebab:**
- Browser tidak support
- Kamera tidak diizinkan
- Akses via HTTP (bukan localhost)
- Device tidak punya kamera

**Solusi:**
1. Gunakan browser modern: Chrome, Firefox, Safari, Edge
2. Izinkan akses kamera saat diminta
3. Akses via `http://localhost` atau `https://` di production
4. Cek HP punya hardware kamera
5. Coba restart browser

---

### Masalah: QR Code Tidak Terbaca

**Penyebab:**
- QR Code rusak/blur
- Pencahayaan kurang
- Jarak camera terlalu jauh/dekat
- QR Code tidak centered

**Solusi:**
1. Pastikan QR Code cetak jelas
2. Minimal ukuran 3x3 cm
3. Coba ulang dalam pencahayaan baik
4. Posisikan QR Code di tengah kamera
5. Jarak ideal: 10-30 cm dari kamera

---

### Masalah: Presensi Tidak Tersimpan

**Penyebab:**
- Database tidak terhubung
- Query error
- Siswa tidak ditemukan
- Validation error

**Solusi:**
1. Cek koneksi database
2. Cek file `api/scan_presensi.php` di browser console (F12)
3. Verifikasi siswa ada di database
4. Cek QR Code sesuai dengan database
5. Lihat error log di console

---

### Masalah: Export CSV Kosong

**Penyebab:**
- Tidak ada data presensi pada tanggal yang dipilih
- Filter tidak sesuai

**Solusi:**
1. Pastikan ada presensi pada tanggal yang dipilih
2. Reset filter ke "-- Semua Kelas --"
3. Coba ubah tanggal

---

## 📊 Testing Data Flow

```
┌─────────────────────────────────────────────────────────────┐
│                     LOGIN                                   │
│  Username: admin | Password: admin123                       │
└────────────────────┬────────────────────────────────────────┘
                     │
        ┌────────────┴──────────────┐
        │                           │
   ┌────▼─────┐              ┌─────▼────┐
   │DASHBOARD │              │DATA SISWA│
   │   (OK)   │              │  (OK)    │
   └────┬─────┘              └─────┬────┘
        │                          │
        │        ┌────────────────┬┴────────────────┐
        │        │                │                │
   ┌────▼──────┐ │ ┌─────────────▼─┐ ┌───────────▼──┐
   │   SCAN    │ │ │  GENERATE QR  │ │  CETAK QR   │
   │   (OK)    │ │ │     (OK)      │ │    (OK)     │
   └────┬──────┘ │ └─────────────┬─┘ └───────────┬──┘
        │        │              │                │
        │ ┌──────┴──────────────┼────────────────┘
        │ │                     │
        │ └────────┬────────────┘
        │          │
   ┌────▼──────────▼────┐
   │   LAPORAN PRESENSI │
   │      (OK)          │
   └────────────────────┘
```

---

## 🧬 Test Coverage Checklist

- [x] Koneksi Database
- [x] Authentication (Login)
- [x] Dashboard
- [x] CRUD Siswa
- [x] QR Code Generation
- [x] Scan QR Code
- [x] Presensi Storage
- [x] Duplicate Prevention
- [x] Reporting
- [ ] User Management (belum lengkap)
- [ ] Backup Database
- [ ] Security Testing

---

## 📱 Testing di Multiple Devices

**Device yang harus ditest:**
- [ ] Desktop (Google Chrome)
- [ ] Desktop (Firefox)
- [ ] Desktop (Safari/Edge)
- [ ] Android Phone (Chrome)
- [ ] Android Tablet
- [ ] iPhone (Safari)

**Aspek yang perlu ditest:**
- [ ] Responsive layout
- [ ] Touch button besar (mudah diklik)
- [ ] Camera functionality
- [ ] QR scan speed
- [ ] Screen rotation
- [ ] Network stability

---

## ✅ Final Checklist Sebelum Production

- [ ] Semua testing selesai dan pass
- [ ] Tidak ada error di console browser (F12)
- [ ] Tidak ada error di server log
- [ ] Database backup sudah dibuat
- [ ] Password admin sudah diubah dari default
- [ ] File `setup.php` sudah dihapus
- [ ] `.setup` file ada (indikator setup selesai)
- [ ] HTTPS enabled (di production)
- [ ] Firewall rules dikonfigurasi
- [ ] User training dilakukan

---

## 🎯 Kesimpulan

Sistem Presensi DTA sudah siap digunakan! Lakukan testing sesuai panduan di atas dan pastikan semua fitur berjalan dengan baik sebelum diproduksikan.

Jika ada error atau bug yang ditemukan:
1. Catat masalah dan langkah untuk reproduce
2. Cek troubleshooting guide
3. Hubungi administrator
4. Update documentation

**Versi**: 1.0  
**Last Updated**: 2026-08-15

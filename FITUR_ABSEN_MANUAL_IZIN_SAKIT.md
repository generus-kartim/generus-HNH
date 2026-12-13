# 📋 FITUR ABSEN MANUAL & IZIN/SAKIT

Dokumentasi untuk fitur-fitur absen manual dan manajemen izin/sakit yang telah ditambahkan ke Sistem Presensi DTA.

---

## 🎯 Fitur yang Ditambahkan

### 1. **Absen Manual** (`absen_manual.php`)
Halaman untuk input presensi siswa secara manual dengan berbagai status.

#### Kegunaan:
- Input presensi siswa yang tidak bisa scan QR
- Input presensi dengan status berbeda (Hadir, Izin, Sakit, Alpa)
- Kontrol penuh terhadap tanggal dan waktu masuk

#### Fitur:
- ✓ Dropdown pilih siswa (terurut per kelas)
- ✓ Input tanggal presensi
- ✓ Input waktu masuk (opsional, auto-fill dengan waktu sekarang)
- ✓ Pilih status: Hadir, Izin, Sakit, Alpa
- ✓ Validasi duplikasi (satu siswa hanya 1x per hari)
- ✓ Tampilan status dengan badge berwarna
- ✓ Pesan sukses/error yang jelas

#### Cara Menggunakan:
1. Buka menu "Absen Manual" di sidebar
2. Pilih siswa dari dropdown
3. Pilih tanggal presensi
4. Masukkan jam masuk (opsional)
5. Pilih status presensi
6. Klik "Simpan Presensi"

---

### 2. **Kelola Presensi** (`kelola_izin_sakit.php`)
Halaman untuk melihat dan mengelola seluruh presensi siswa, termasuk mengubah status Hadir, Izin, Sakit, atau Alpa.

#### Kegunaan:
- Melihat daftar presensi semua status, termasuk Alpa
- Mengubah status presensi
- Menghapus presensi yang salah
- Filter berdasarkan tanggal, kelas, status, atau nama siswa

#### Fitur:
- ✓ Statistik total presensi berdasarkan status
- ✓ Filter lengkap (tanggal, kelas, status, siswa)
- ✓ Tampilan tabel dengan semua detail
- ✓ Nomor HP orang tua ditampilkan untuk kontak
- ✓ Tombol ubah status dengan modal dialog
- ✓ Tombol hapus untuk menghapus presensi
- ✓ Sorting otomatis berdasarkan tanggal (terbaru dulu)
- ✓ Responsive mobile-friendly

#### Cara Menggunakan:
1. Buka menu "Kelola Presensi" di sidebar
2. Lihat statistik di atas
3. Gunakan filter untuk mempersempit data
4. Klik "Ubah" pada presensi yang ingin diperbaiki
5. Pilih status baru (Hadir, Izin, Sakit, atau Alpa) di modal
6. Atau klik "Hapus" untuk menghapus presensi

---

### 3. **Input Izin/Sakit Massal** (`input_izin_sakit_massal.php`)
Halaman untuk input izin atau sakit seluruh siswa dalam satu kelas sekaligus.

#### Kegunaan:
- Input izin/sakit untuk banyak siswa sekaligus
- Hemat waktu untuk kasus izin kelas (ex: study tour, libur dadakan)
- Menghindari kesalahan input manual

#### Fitur:
- ✓ Pilih kelas dan tanggal
- ✓ Pilih status (Izin atau Sakit)
- ✓ Preview ringkasan aksi sebelum submit
- ✓ Otomatis skip siswa yang sudah ada presensi
- ✓ Report detail (berhasil, duplikasi, gagal)
- ✓ Hanya proses siswa aktif
- ✓ Metode otomatis tercatat sebagai "Manual"

#### Cara Menggunakan:
1. Buka menu "Input Massal" di sidebar
2. Pilih tanggal
3. Pilih kelas
4. Pilih status (Izin atau Sakit)
5. Preview akan menampilkan ringkasan
6. Klik "Simpan Izin/Sakit Massal"
7. Lihat report hasil proses

---

### 4. **Laporan Bulanan dan Ketepatan Waktu**

- Pilih laporan harian atau bulanan, dengan diagram status presensi per tanggal.
- Jika diaktifkan admin, laporan juga menunjukkan jumlah Tepat Waktu dan Terlambat serta diagram tren bulanan.
- Sesi Pagi, Sore, atau Malam dipilih ketika scan QR maupun input manual.
- Jam mulai setiap sesi dan toleransi keterlambatan dapat diatur admin dari menu Pengaturan Presensi.
- Batas tepat waktu adalah jam mulai ditambah toleransi (default 5 menit, termasuk menit batasnya).
- Presensi lama tanpa sesi tidak diklasifikasikan sampai sesi ditetapkan melalui Kelola Presensi.

---

### 5. **Tabungan Qurban dan Viewer Orang Tua**

- Admin/petugas dapat mencatat beberapa setoran per siswa aktif, mengubah atau menghapus setoran.
- Rekap menampilkan saldo per siswa dan riwayat setoran yang dapat difilter menurut nama/NIS, kelas, dan bulan.
- Admin membuat akun viewer terpisah untuk satu siswa, mengatur ulang username/password, atau menonaktifkan akun.
- Orang tua masuk melalui `login_orang_tua.php`; akun hanya dapat melihat saldo, rekap bulanan, dan riwayat siswa yang ditautkan.
- Akses viewer tidak bergantung pada presensi hari itu; semua siswa aktif bisa menerima setoran.
- Untuk database lama, jalankan `database/migrations/20261020_tabungan_qurban.sql` satu kali.

---

## 🔄 Integrasi dengan Sistem

### Database Schema (Sudah Ada)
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
) ENGINE=InnoDB;
```

### Status Presensi:
- **Hadir** (✓ Green) - Siswa hadir di sekolah
- **Izin** (🔵 Blue) - Siswa tidak hadir karena izin
- **Sakit** (🟡 Yellow) - Siswa tidak hadir karena sakit
- **Alpa** (✗ Red) - Siswa tidak hadir tanpa keterangan

### Metode Presensi:
- **QR Scan** - Presensi dari scan QR Code
- **Manual** - Presensi input manual oleh petugas/admin

---

## 📊 Laporan & Statistik

### Di Halaman Laporan
Sistem secara otomatis mengintegrasikan data manual dengan laporan:
- Filter berdasarkan metode (QR Scan, Manual, atau Semua)
- Export CSV mencakup kolom "Metode"

### Di Dashboard
Statistik keseluruhan termasuk presensi manual dan QR.

---

## 🔒 Keamanan & Validasi

### Validasi Input:
- ✓ Cek duplikasi (tidak boleh 2x presensi 1 siswa dalam 1 hari)
- ✓ Cek siswa ada dan aktif
- ✓ Validasi status (hanya Hadir, Izin, Sakit, Alpa)
- ✓ Sanitasi input untuk XSS protection
- ✓ Validasi tanggal format

### Permission:
- ✓ Hanya user yang login yang bisa akses
- ✓ Akses admin dan petugas (role-based)

---

## 💡 Best Practices

### Saat Menggunakan Absen Manual:
1. ✓ Gunakan untuk siswa yang tidak bisa scan QR
2. ✓ Input tepat waktu untuk akurasi data
3. ✓ Verifikasi siswa sebelum input
4. ✓ Gunakan metode QR jika memungkinkan

### Saat Input Izin/Sakit Massal:
1. ✓ Pastikan kelas dan tanggal sudah benar
2. ✓ Preview sebelum submit
3. ✓ Hati-hati dengan duplikasi presensi
4. ✓ Gunakan untuk kasus izin kelas resmi

### Saat Kelola Presensi:
1. ✓ Gunakan filter status untuk menemukan presensi Alpa yang perlu diperbarui
2. ✓ Periksa tanggal dan nama siswa sebelum mengubah status
3. ✓ Ubah status ke Hadir, Izin, Sakit, atau Alpa sesuai konfirmasi
4. ✓ Hapus hanya presensi Izin/Sakit yang memang salah input

---

## 📱 Tampilan & User Interface

Semua halaman fitur baru menggunakan:
- ✓ Bootstrap 5 untuk responsive design
- ✓ Font Awesome icons untuk visual yang jelas
- ✓ Gradient headers yang menarik
- ✓ Card-based layout yang modern
- ✓ Alert messages untuk feedback
- ✓ Modal dialogs untuk aksi confirm
- ✓ Mobile-friendly responsive

---

## 📝 File yang Ditambahkan

1. **absen_manual.php** - Form input absen manual
2. **kelola_izin_sakit.php** - Manajemen izin/sakit
3. **input_izin_sakit_massal.php** - Input izin/sakit massal
4. **includes/sidebar.php** - Updated dengan menu baru

---

## 🚀 Next Steps

Fitur-fitur berikut bisa ditambahkan di masa depan:

1. **Approval Workflow** - Izin/sakit memerlukan approval dari admin
2. **Notifikasi** - SMS/Email otomatis ke orang tua
3. **Attachments** - Upload surat izin/sakit
4. **Analytics** - Dashboard analytics untuk absen
5. **Export Reports** - Export report izin/sakit per siswa
6. **Reminder** - Reminder otomatis siswa yang sering izin/sakit
7. **Mobile App** - Native mobile app untuk izin/sakit

---

## ✅ Checklist Testing

- [ ] Absen Manual - Input siswa hadir
- [ ] Absen Manual - Input siswa izin
- [ ] Absen Manual - Input siswa sakit
- [ ] Absen Manual - Input siswa alpa
- [ ] Absen Manual - Validasi duplikasi
- [ ] Absen Manual - Validasi siswa tidak ada
- [ ] Kelola Presensi - Filter tanggal, kelas, status, dan siswa
- [ ] Kelola Presensi - Ubah status Alpa menjadi Sakit/Izin/Hadir
- [ ] Kelola Presensi - Ubah status dari setiap status yang tersedia
- [ ] Kelola Presensi - Hapus presensi Izin/Sakit
- [ ] Input Massal - Input seluruh kelas
- [ ] Input Massal - Report hasil proses
- [ ] Input Massal - Skip duplikasi
- [ ] Sidebar - Menu muncul di sidebar
- [ ] Laporan - Menampilkan data manual + QR
- [ ] Mobile - Responsive di HP

---

## 📞 Dukungan

Jika ada pertanyaan atau bug, silakan hubungi developer.

**Dibuat:** Agustus 2026
**Version:** 2.0
**Status:** Ready for Production

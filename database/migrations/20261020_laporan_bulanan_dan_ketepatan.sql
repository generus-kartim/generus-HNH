ALTER TABLE presensi
    ADD COLUMN sesi ENUM('Pagi', 'Sore', 'Malam') DEFAULT NULL AFTER jam_masuk;

CREATE TABLE pengaturan_presensi (
    id TINYINT PRIMARY KEY,
    pelacakan_waktu_aktif TINYINT(1) NOT NULL DEFAULT 0,
    toleransi_menit TINYINT UNSIGNED NOT NULL DEFAULT 5,
    jam_pagi TIME NOT NULL DEFAULT '07:00:00',
    jam_sore TIME NOT NULL DEFAULT '15:00:00',
    jam_malam TIME NOT NULL DEFAULT '18:30:00',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO pengaturan_presensi (id) VALUES (1);

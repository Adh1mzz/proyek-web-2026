-- ============================================================================
-- SKEMA DATABASE & SEEDER SEDERHANA: MODUL PRESENSI PERKULIAHAN
-- Database : si_kampus_db
-- Engine   : MySQL / MariaDB (InnoDB, utf8mb4)
-- Tech     : PHP Native (PDO)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `si_kampus_db`
    DEFAULT CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `si_kampus_db`;

-- ============================================================================
-- TABEL UTAMA: presensi_perkuliahan
-- ============================================================================
-- Penjelasan singkat fungsi tiap kolom:
-- 1. id               : Primary key unik otomatis untuk setiap baris presensi.
-- 2. mahasiswa_id     : Referensi ID / NIM numerik mahasiswa dari modul lain (tanpa FK).
-- 3. nama_mahasiswa   : Nama lengkap mahasiswa yang dicatat presensinya.
-- 4. tanggal_presensi : Tanggal pelaksanaan perkuliahan/presensi (YYYY-MM-DD).
-- 5. pertemuan_ke     : Nomor urut pertemuan perkuliahan (misal: 1 s/d 16).
-- 6. keterangan       : Catatan tambahan (alasan izin/sakit/alpa atau catatan dosen).
-- 7. status           : Status kehadiran mahasiswa ('Hadir', 'Izin', 'Sakit', 'Alpa').
-- 8. created_at       : Waktu pencatatan data presensi pertama kali disimpan.
-- ============================================================================

CREATE TABLE IF NOT EXISTS `presensi_perkuliahan` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Primary key unik tiap data presensi',
    `mahasiswa_id` INT UNSIGNED NOT NULL COMMENT 'Referensi ID/NIM mahasiswa dari modul lain (tanpa FK)',
    `nama_mahasiswa` VARCHAR(100) NOT NULL COMMENT 'Nama lengkap mahasiswa',
    `tanggal_presensi` DATE NOT NULL COMMENT 'Tanggal pelaksanaan presensi perkuliahan',
    `pertemuan_ke` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT 'Nomor urut pertemuan kuliah (1-16)',
    `keterangan` VARCHAR(255) DEFAULT NULL COMMENT 'Catatan keterangan izin, sakit, atau info tambahan',
    `status` ENUM('Hadir', 'Izin', 'Sakit', 'Alpa') NOT NULL DEFAULT 'Hadir' COMMENT 'Status kehadiran mahasiswa',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Timestamp waktu data presensi dibuat',
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- DATA DUMMY (SEEDER) UNTUK DEMO TAMPIL DATA (READ)
-- ============================================================================

INSERT INTO `presensi_perkuliahan`
    (`mahasiswa_id`, `nama_mahasiswa`, `tanggal_presensi`, `pertemuan_ke`, `keterangan`, `status`)
VALUES
    (524041103, 'Ahmad Fauzul Adhim',   '2026-12-01', 1, 'Hadir tepat waktu di Lab Komputer',           'Hadir'),
    (524041104, 'Anjung Sulamsari',         '2026-12-01', 1, 'Hadir mengikuti perkuliahan',                 'Hadir'),
    (524041105, 'Fatkhul Hudha',   '2026-12-01', 1, 'Surat keterangan sakit dari klinik kampus',   'Sakit'),
    (524041106, 'Muhammad Syamsuddin Al-Hanafi',        '2026-12-01', 1, 'Izin mengikuti kegiatan lomba mahasiswa',     'Izin'),
    (524041107, 'Silvi Anggraini',     '2026-12-01', 1, 'Tidak hadir tanpa konfirmasi ke dosen',       'Alpa'),
    (524041108, 'Ilham Saputra',   '2026-12-08', 2, 'Hadir tepat waktu sesi praktik PDO',          'Hadir');

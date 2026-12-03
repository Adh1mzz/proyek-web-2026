-- ============================================================================
-- SKEMA DATABASE MODUL: PRESENSI PERKULIAHAN (PHP Native + PDO)
-- Engine   : MySQL / MariaDB (InnoDB, utf8mb4)
-- Catatan  : Referensi ID modul lain (jadwal_id, mahasiswa_id) disimpan
--            sebagai INT UNSIGNED tanpa foreign key lintas modul.
-- ============================================================================

CREATE TABLE IF NOT EXISTS `presensi_perkuliahan` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `jadwal_id` INT UNSIGNED NOT NULL COMMENT 'Referensi ID jadwal/mata kuliah dari modul lain',
    `mahasiswa_id` INT UNSIGNED NOT NULL COMMENT 'Referensi ID mahasiswa dari modul lain',
    `pertemuan_ke` TINYINT UNSIGNED NOT NULL COMMENT 'Nomor pertemuan perkuliahan (1 s/d 16)',
    `tanggal` DATE NOT NULL COMMENT 'Tanggal pelaksanaan presensi perkuliahan',
    `keterangan` VARCHAR(255) DEFAULT NULL COMMENT 'Catatan tambahan (surat sakit, izin, atau materi)',
    `status` ENUM('H', 'I', 'S', 'A') NOT NULL DEFAULT 'H' COMMENT 'Status kehadiran: H=Hadir, I=Izin, S=Sakit, A=Alpa',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Waktu pencatatan data presensi',
    UNIQUE KEY `uq_presensi_mahasiswa_pertemuan` (`jadwal_id`, `mahasiswa_id`, `pertemuan_ke`),
    INDEX `idx_jadwal_pertemuan` (`jadwal_id`, `pertemuan_ke`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- DATA DUMMY SEEDER (Demo Tampil Data / Read & Rekapitulasi)
-- ============================================================================

INSERT INTO `presensi_perkuliahan`
    (`jadwal_id`, `mahasiswa_id`, `pertemuan_ke`, `tanggal`, `keterangan`, `status`)
VALUES
    (1, 101, 1, '2026-03-02', 'Hadir tepat waktu - Kontrak Kuliah & Pengenalan MVC', 'H'),
    (1, 102, 1, '2026-03-02', 'Hadir tepat waktu - Kontrak Kuliah & Pengenalan MVC', 'H'),
    (1, 103, 1, '2026-03-02', 'Surat Keterangan Dokter Klinik Kampus No. 012/SKD/III/2026', 'S'),
    (1, 104, 1, '2026-03-02', 'Izin dispensasi kegiatan UKM tingkat provinsi', 'I'),
    (1, 101, 2, '2026-03-09', 'Hadir - Materi PHP Native PDO & CRUD Dasar', 'H'),
    (1, 102, 2, '2026-03-09', 'Tidak hadir tanpa keterangan', 'A'),
    (2, 101, 1, '2026-03-04', 'Hadir - Pengantar Rekayasa Perangkat Lunak', 'H'),
    (2, 103, 1, '2026-03-04', 'Hadir - Pengantar Rekayasa Perangkat Lunak', 'H');

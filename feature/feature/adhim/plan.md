# Rencana Pengembangan & Skema Modul: Presensi Perkuliahan

**Modul:** Presensi Perkuliahan Mahasiswa  
**Author:** Adhim  
**Path:** `feature/adhim/`  
**Skema SQL:** `feature/schema.sql`  
**Stack:** PHP Native (PDO) & MySQL (`si_kampus_db`, InnoDB, `utf8mb4`)  
**Status Dokumen:** Proposed / In Progress

---

## 1. Pendahuluan & Latar Belakang

Modul **Presensi Perkuliahan** bertujuan untuk mendigitalisasi proses pencatatan dan monitoring kehadiran mahasiswa dalam kegiatan belajar mengajar di perkuliahan menggunakan **PHP Native (PDO)**. Modul ini dirancang sederhana, terfokus, dan modular sehingga mudah diintegrasikan dengan modul lain di Sistem Informasi Akademik Kampus tanpa ketergantungan _foreign key_ lintas modul pada tahap awal.

---

## 2. Cakupan Fitur Utama

Modul ini mencakup 2 pilar fungsional utama:

### 2.1. Input & Edit Presensi Harian oleh Dosen

1. **Pencatatan Presensi per Pertemuan:**
   - Dosen menginput data presensi mahasiswa berdasarkan `tanggal_presensi` dan `pertemuan_ke` (Pertemuan ke-1 s/d 16).
   - Identitas mahasiswa dicatat melalui `mahasiswa_id` (NIM/ID numerik mahasiswa) dan `nama_mahasiswa`.
2. **Pilihan Status Kehadiran & Keterangan:**
   - `Hadir` : Mahasiswa mengikuti perkuliahan.
   - `Izin` : Mahasiswa tidak hadir dengan izin (dilengkapi catatan pada `keterangan`).
   - `Sakit` : Mahasiswa berhalangan karena sakit (dilengkapi keterangan surat dokter/klinik).
   - `Alpa` : Mahasiswa tidak hadir tanpa keterangan.
3. **Edit & Revisi Presensi:**
   - Dosen dapat memperbarui status kehadiran dan keterangan mahasiswa pada baris data presensi yang sudah tersimpan (misal: mengubah status `Alpa` menjadi `Izin`).

### 2.2. Tampil Data & Rekapitulasi Kehadiran

1. **Tabel Data Presensi Mahasiswa:**
   - Menampilkan daftar presensi dalam format tabel berisi kolom:
     **No**, **Nama**, **NIM (`mahasiswa_id`)**, **Tanggal Presensi**, **Pertemuan Ke**, **Keterangan**, **Status**, serta tombol **Aksi**.
2. **Rekapitulasi & Kalkulasi Kehadiran:**
   - Rekap jumlah status `Hadir`, `Izin`, `Sakit`, dan `Alpa` per mahasiswa berdasarkan `mahasiswa_id` dan `pertemuan_ke`.
   - Kalkulasi persentase kehadiran:
     $$\text{Persentase Kehadiran} = \left(\frac{\text{Total Hadir}}{\text{Total Pertemuan Berjalan}}\right) \times 100\%$$
3. **Peringatan Ambang Batas (Attendance Warning):**
   - Penanda visual apabila persentase kehadiran mahasiswa berada di bawah batas minimum syarat UAS ($< 75\%$).

---

## 3. Aktor & Hak Akses (Role & Permission)

| Role                | Hak Akses Fungsional                                                                                                        |
| :------------------ | :-------------------------------------------------------------------------------------------------------------------------- |
| **Dosen**           | - Menginput presensi harian mahasiswa.<br>- Mengedit status dan keterangan presensi.<br>- Melihat daftar & rekap kehadiran. |
| **Mahasiswa**       | - Melihat riwayat kehadiran pribadi berdasarkan NIM (`mahasiswa_id`).<br>- Memantau persentase kehadiran.                   |
| **Admin / Kaprodi** | - Memantau daftar dan rekapitulasi presensi seluruh pertemuan.                                                              |

---

## 4. Alur Kerja Sistem (Workflow)

### 4.1. Alur Tampil & Input Presensi (PHP Native PDO)

```mermaid
flowchart TD
    A([Pengguna Buka Halaman Presensi]) --> B[Koneksi PDO ke si_kampus_db]
    B --> C[Ambil Data dari Tabel presensi_perkuliahan]
    C --> D[Tampilkan Tabel: No, Nama, NIM, Tanggal, Pertemuan Ke, Keterangan, Status]
    D --> E{Tambah / Edit Presensi?}
    E -- Tambah --> F[Isi Form Input Presensi Harian]
    E -- Edit --> G[Ubah Status / Keterangan pada Data Terpilih]
    F --> H[Simpan ke Tabel presensi_perkuliahan via PDO Prepared Statement]
    G --> H
    H --> I([Data Tersimpan & Tabel Diperbarui])
```

---

## 5. Perancangan Skema Database (Database Design)

Sesuai prinsip kesederhanaan dan modularitas, modul ini cukup menggunakan **1 tabel utama** yaitu `presensi_perkuliahan` pada database `si_kampus_db` (Engine `InnoDB`, Charset `utf8mb4_unicode_ci`). Tabel master dari modul lain (seperti tabel `mahasiswa`, `dosen`, atau `mata_kuliah`) **tidak dibuat** di dalam skrip ini; referensi ke modul mahasiswa cukup menggunakan kolom angka `mahasiswa_id` (`INT UNSIGNED`) tanpa _foreign key_.

### 5.1. Diagram Entitas

```mermaid
erDiagram
    PRESENSI_PERKULIAHAN {
        int id PK "AUTO_INCREMENT"
        int mahasiswa_id "INT UNSIGNED - Referensi NIM/ID Mahasiswa (tanpa FK)"
        varchar nama_mahasiswa "VARCHAR(100)"
        date tanggal_presensi "DATE"
        tinyint pertemuan_ke "TINYINT UNSIGNED (1-16)"
        varchar keterangan "VARCHAR(255)"
        enum status "Hadir | Izin | Sakit | Alpa"
        timestamp created_at "TIMESTAMP"
    }
```

### 5.2. Struktur & Penjelasan Fungsi Kolom (`presensi_perkuliahan`)

Tabel `presensi_perkuliahan` memiliki tepat **8 kolom penting**:

| No  | Nama Kolom         | Tipe Data & Atribut                                               | Fungsi Kolom                                                                                    |
| :-- | :----------------- | :---------------------------------------------------------------- | :---------------------------------------------------------------------------------------------- |
| 1   | `id`               | `INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY`                | Primary key unik otomatis sebagai pengenal setiap baris data presensi.                          |
| 2   | `mahasiswa_id`     | `INT UNSIGNED NOT NULL`                                           | Referensi ID / NIM numerik mahasiswa dari modul lain tanpa _foreign key_ rumit.                 |
| 3   | `nama_mahasiswa`   | `VARCHAR(100) NOT NULL`                                           | Menyimpan nama lengkap mahasiswa agar mudah ditampilkan langsung pada demo _Read_ tanpa `JOIN`. |
| 4   | `tanggal_presensi` | `DATE NOT NULL`                                                   | Mencatat tanggal pelaksanaan presensi perkuliahan (`YYYY-MM-DD`).                               |
| 5   | `pertemuan_ke`     | `TINYINT UNSIGNED NOT NULL DEFAULT 1`                             | Menunjukkan nomor urut pertemuan kuliah (misal pertemuan ke-1 s/d ke-16).                       |
| 6   | `keterangan`       | `VARCHAR(255) DEFAULT NULL`                                       | Menyimpan catatan tambahan seperti alasan izin, nomor surat sakit, atau keterangan dosen.       |
| 7   | `status`           | `ENUM('Hadir', 'Izin', 'Sakit', 'Alpa') NOT NULL DEFAULT 'Hadir'` | Menentukan status kehadiran mahasiswa pada pertemuan tersebut.                                  |
| 8   | `created_at`       | `TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP`                    | Mencatat waktu (timestamp) saat baris data presensi pertama kali dibuat di database.            |

---

## 6. Rencana Desain Antarmuka (UI/UX)

1. **Halaman Utama Daftar Presensi (`feature/adhim/index.php`):**
   - Menggunakan layout Tailwind CSS + PHP Native (PDO) yang terhubung ke `config/database.php`.
   - Menampilkan tabel data presensi dengan kolom:
     - **No** (nomor urut baris tampilan)
     - **Nama** (`nama_mahasiswa`)
     - **NIM** (`mahasiswa_id`)
     - **Tanggal Presensi** (`tanggal_presensi`)
     - **Pertemuan Ke** (`pertemuan_ke`)
     - **Keterangan** (`keterangan`)
     - **Status** (`status`: badge warna untuk `Hadir`, `Izin`, `Sakit`, `Alpa`)
     - **Aksi** (tombol Detail / Edit / Hapus)
2. **Form Input & Edit Presensi Harian:**
   - Form input untuk menambah data presensi baru maupun mengedit `status` dan `keterangan` dengan PDO _Prepared Statement_.
3. **Ringkasan Rekap Kehadiran:**
   - Query agregasi sederhana (`COUNT` / `SUM CASE`) dari tabel `presensi_perkuliahan` berdasarkan `mahasiswa_id` untuk menampilkan total hadir, izin, sakit, alpa, serta persentase kehadiran.

---

## 7. Rencana Tahapan Implementasi (Roadmap)

| Fase                                  | Kegiatan                                                                                                       | Target Output                                                        |
| :------------------------------------ | :------------------------------------------------------------------------------------------------------------- | :------------------------------------------------------------------- |
| **Fase 1: Database Sederhana**        | Menyusun skrip SQL 1 tabel `presensi_perkuliahan` (8 kolom, `InnoDB`, `utf8mb4`) + dummy data di `schema.sql`. | File `feature/schema.sql` siap di-import ke database `si_kampus_db`. |
| **Fase 2: Koneksi & Read Data (PDO)** | Menghubungkan `config/database.php` (PDO) dan menampilkan data dummy pada tabel di `index.php`.                | Halaman `feature/adhim/index.php` menampilkan seluruh kolom tabel.   |
| **Fase 3: Input & Edit Presensi**     | Membuat form tambah dan edit presensi harian menggunakan PDO _Prepared Statement_.                             | Fitur Create dan Update presensi berjalan aman dari SQL Injection.   |
| **Fase 4: Rekapitulasi Kehadiran**    | Menambahkan query rekapitulasi jumlah `Hadir`/`Izin`/`Sakit`/`Alpa` dan persentase kehadiran per mahasiswa.    | Ringkasan rekap kehadiran tampil akurat dengan indikator $< 75\%$.   |
| **Fase 5: Testing & Validasi**        | Menguji alur CRUD, validasi input, dan tampilan responsif di browser.                                          | Modul siap digabungkan ke branch utama proyek.                       |

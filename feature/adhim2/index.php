<?php
date_default_timezone_set('Asia/Jakarta');
require_once 'auth.php';
if (!user_login()) { header('Location: login.php'); exit; }
require_once 'config/database.php';
require_once 'includes/notif.php';

$error = null;
$success = $_SESSION['success'] ?? null;
unset($_SESSION['success']);

$todayDate = date('Y-m-d');
$initialMode = trim((string) ($_GET['mode'] ?? 'hari_ini'));
if (!in_array($initialMode, ['hari_ini', 'riwayat', 'rekap'], true)) {
    $initialMode = 'hari_ini';
}

function uploadBerkas(array $file): array {
    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'nama' => null];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'pesan' => 'Terjadi kesalahan saat mengunggah file.'];
    }
    if ($file['size'] > 2 * 1024 * 1024) {
        return ['ok' => false, 'pesan' => 'Ukuran file melebihi batas maksimal 2 MB.'];
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime  = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    $izinkan = [
        'application/pdf' => 'pdf',
        'image/jpeg'      => 'jpg',
        'image/png'       => 'png',
    ];

    if (!isset($izinkan[$mime])) {
        return ['ok' => false, 'pesan' => "Tipe file tidak diizinkan ($mime). Hanya PDF, JPG, PNG."];
    }

    if (!is_dir('uploads')) {
        mkdir('uploads', 0755, true);
    }
    $namaBaru = uniqid('berkas_', true) . '.' . $izinkan[$mime];

    if (move_uploaded_file($file['tmp_name'], 'uploads/' . $namaBaru)) {
        return ['ok' => true, 'nama' => $namaBaru];
    }
    return ['ok' => false, 'pesan' => 'Gagal memindahkan file ke folder uploads.'];
}

// Proses Simpan (Tambah / Edit), Hapus, Edit Profil, dan Tandai Notifikasi
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? 'simpan';

    try {
        if (($aksi === 'hapus' && !punya_role(['admin'])) || ($aksi === 'simpan' && !punya_role(['admin', 'dosen']))) {
            throw new RuntimeException('Akses ditolak untuk role Anda.');
        }
        if ($aksi === 'hapus') {
            $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
            if (!$id || $id <= 0) {
                throw new RuntimeException('ID presensi tidak valid.');
            }
            $stmt = $db->prepare("DELETE FROM presensi_perkuliahan WHERE id = :id");
            $stmt->execute([':id' => $id]);
            $_SESSION['success'] = "Data presensi berhasil dihapus.";
        } elseif ($aksi === 'edit_profil') {
            $profil_nama = trim($_POST['profil_nama'] ?? '');
            if ($profil_nama === '') {
                throw new RuntimeException('Nama profil tidak boleh kosong.');
            }
            $_SESSION['user']['nama'] = $profil_nama;
            $_SESSION['success'] = "Profil berhasil diperbarui.";
        } elseif ($aksi === 'baca_notif') {
            $notif_id = filter_input(INPUT_POST, 'notif_id', FILTER_VALIDATE_INT);
            $dibaca   = $_SESSION['notif_dibaca_ids'] ?? [];
            if ($notif_id && $notif_id > 0) {
                $dibaca[] = $notif_id;
            } else {
                $stmtIds = $db->query("SELECT id FROM presensi_perkuliahan WHERE status IN ('Alpa', 'Sakit', 'Izin')");
                $dibaca  = array_merge($dibaca, array_map('intval', $stmtIds->fetchAll(PDO::FETCH_COLUMN)));
            }
            $_SESSION['notif_dibaca_ids'] = array_values(array_unique($dibaca));

            if (!$notif_id) {
                $rekap = $db->query("SELECT mahasiswa_id, COUNT(*) AS total_pertemuan,
                    SUM(CASE WHEN status = 'Hadir' THEN 1 ELSE 0 END) AS total_hadir
                    FROM presensi_perkuliahan GROUP BY mahasiswa_id")->fetchAll();
                $_SESSION['warning_dibaca'] = array_map('kunciPeringatan', $rekap);
            }
        } else {
            $id               = trim($_POST['id'] ?? '');
            $mahasiswa_id     = trim($_POST['mahasiswa_id'] ?? '');
            $nama_mahasiswa   = trim($_POST['nama_mahasiswa'] ?? '');
            $tanggal_presensi = trim($_POST['tanggal_presensi'] ?? '');
            $pertemuan_ke     = (int) ($_POST['pertemuan_ke'] ?? 1);
            $status           = $_POST['status'] ?? 'Hadir';
            $keterangan       = trim($_POST['keterangan'] ?? '');

            $sqlDup = 'SELECT id FROM presensi_perkuliahan WHERE mahasiswa_id = :mahasiswa_id AND tanggal_presensi = :tanggal_presensi AND pertemuan_ke = :pertemuan_ke';
            $paramsDup = [
                ':mahasiswa_id'     => (int) $mahasiswa_id,
                ':tanggal_presensi' => $tanggal_presensi,
                ':pertemuan_ke'     => $pertemuan_ke,
            ];
            if ($id !== '') {
                $sqlDup .= ' AND id != :exclude_id';
                $paramsDup[':exclude_id'] = (int) $id;
            }
            $stmtDup = $db->prepare($sqlDup . ' LIMIT 1');
            $stmtDup->execute($paramsDup);
            if ($stmtDup->fetch()) {
                throw new RuntimeException('Mahasiswa dengan NIM ini sudah terabsen pada tanggal dan pertemuan yang sama.');
            }

            $hasilUpload = uploadBerkas($_FILES['berkas'] ?? ['error' => UPLOAD_ERR_NO_FILE]);
            if (!$hasilUpload['ok']) {
                throw new RuntimeException($hasilUpload['pesan']);
            }
            $namaBerkas = $hasilUpload['nama'];

            if ($id !== '') {
                $sqlUpdate = "UPDATE presensi_perkuliahan SET mahasiswa_id = :mahasiswa_id, nama_mahasiswa = :nama_mahasiswa, tanggal_presensi = :tanggal_presensi, pertemuan_ke = :pertemuan_ke, status = :status, keterangan = :keterangan";
                $paramsUpdate = [
                    ':mahasiswa_id'     => (int) $mahasiswa_id,
                    ':nama_mahasiswa'   => $nama_mahasiswa,
                    ':tanggal_presensi' => $tanggal_presensi,
                    ':pertemuan_ke'     => $pertemuan_ke,
                    ':status'           => $status,
                    ':keterangan'       => $keterangan !== '' ? $keterangan : null,
                    ':id'               => (int) $id
                ];
                if ($namaBerkas !== null) {
                    $sqlUpdate .= ", berkas_pendukung = :berkas";
                    $paramsUpdate[':berkas'] = $namaBerkas;
                }
                $sqlUpdate .= " WHERE id = :id";
                $stmt = $db->prepare($sqlUpdate);
                $stmt->execute($paramsUpdate);
                if (!empty($_SESSION['notif_dibaca_ids'])) {
                    $_SESSION['notif_dibaca_ids'] = array_values(array_diff($_SESSION['notif_dibaca_ids'], [(int) $id]));
                }
                $_SESSION['success'] = "Data presensi berhasil diperbarui.";
            } else {
                $stmt = $db->prepare("INSERT INTO presensi_perkuliahan (mahasiswa_id, nama_mahasiswa, tanggal_presensi, pertemuan_ke, status, keterangan, berkas_pendukung) VALUES (:mahasiswa_id, :nama_mahasiswa, :tanggal_presensi, :pertemuan_ke, :status, :keterangan, :berkas)");
                $stmt->execute([
                    ':mahasiswa_id'     => (int) $mahasiswa_id,
                    ':nama_mahasiswa'   => $nama_mahasiswa,
                    ':tanggal_presensi' => $tanggal_presensi,
                    ':pertemuan_ke'     => $pertemuan_ke,
                    ':status'           => $status,
                    ':keterangan'       => $keterangan !== '' ? $keterangan : null,
                    ':berkas'           => $namaBerkas
                ]);
                $_SESSION['success'] = "Data presensi berhasil ditambahkan.";
            }
        }
        $halaman_saat_ini = basename($_SERVER['PHP_SELF']);
        header("Location: " . $halaman_saat_ini);
        exit;
    } catch (Throwable $e) {
        $error = "Gagal memproses data: " . $e->getMessage();
    }
}

// Ambil notifikasi presensi (Alpa, Sakit, Izin) & rekapitulasi kehadiran
$notif_list     = [];
$warnings_list  = [];
$all_warnings   = [];
$rekap_list     = [];
$students_list  = [];
$next_pertemuan = 1;

try {
    $stmtNotif = $db->query("SELECT id, mahasiswa_id, nama_mahasiswa, tanggal_presensi, pertemuan_ke, status, keterangan FROM presensi_perkuliahan WHERE status IN ('Alpa', 'Sakit', 'Izin') ORDER BY tanggal_presensi DESC, id DESC");
    $dibacaIds = $_SESSION['notif_dibaca_ids'] ?? [];
    foreach ($stmtNotif->fetchAll() as $item) {
        if (!in_array((int) $item['id'], $dibacaIds, true)) {
            $notif_list[] = $item;
        }
    }

    $stmtRekap = $db->query(
        "SELECT
            mahasiswa_id,
            MAX(nama_mahasiswa) AS nama_mahasiswa,
            COUNT(*) AS total_pertemuan,
            SUM(CASE WHEN status = 'Hadir' THEN 1 ELSE 0 END) AS total_hadir,
            SUM(CASE WHEN status = 'Izin'  THEN 1 ELSE 0 END) AS total_izin,
            SUM(CASE WHEN status = 'Sakit' THEN 1 ELSE 0 END) AS total_sakit,
            SUM(CASE WHEN status = 'Alpa'  THEN 1 ELSE 0 END) AS total_alpa
         FROM presensi_perkuliahan
         GROUP BY mahasiswa_id
         ORDER BY nama_mahasiswa ASC, mahasiswa_id ASC"
    );
    foreach ($stmtRekap->fetchAll() as $r) {
        $totalPertemuan = (int) $r['total_pertemuan'];
        $totalHadir     = (int) $r['total_hadir'];
        $persentase     = $totalPertemuan > 0 ? round(($totalHadir / $totalPertemuan) * 100, 1) : 0.0;
        $rowRekap = [
            'mahasiswa_id'    => (int) $r['mahasiswa_id'],
            'nama_mahasiswa'  => $r['nama_mahasiswa'],
            'total_pertemuan' => $totalPertemuan,
            'total_hadir'     => $totalHadir,
            'total_izin'      => (int) $r['total_izin'],
            'total_sakit'     => (int) $r['total_sakit'],
            'total_alpa'      => (int) $r['total_alpa'],
            'persentase'      => $persentase,
            'warning_uas'     => $persentase < 75.0,
        ];
        $rekap_list[] = $rowRekap;
        if ($rowRekap['warning_uas']) {
            $all_warnings[] = $rowRekap;
        }
        $students_list[] = [
            'mahasiswa_id'   => (int) $r['mahasiswa_id'],
            'nama_mahasiswa' => $r['nama_mahasiswa'],
        ];
    }

    $warnings_list  = peringatanBelumDibaca($rekap_list);
    $maxPertemuan   = (int) ($db->query('SELECT COALESCE(MAX(pertemuan_ke), 0) FROM presensi_perkuliahan')->fetchColumn() ?: 0);
    $next_pertemuan = max(min($maxPertemuan + 1, 16), 1);
} catch (PDOException $e) {
    // Abaikan jika gagal mengambil ringkasan awal
}

include 'includes/header.php';

$list_data = [];
try {
    if ($initialMode === 'hari_ini') {
        $stmt = $db->prepare("SELECT * FROM presensi_perkuliahan WHERE tanggal_presensi = :today ORDER BY nama_mahasiswa ASC, mahasiswa_id ASC, id DESC");
        $stmt->execute([':today' => $todayDate]);
    } else {
        $stmt = $db->query("SELECT * FROM presensi_perkuliahan ORDER BY nama_mahasiswa ASC, mahasiswa_id ASC, id DESC");
    }
    $list_data = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = "Gagal mengambil data: " . $e->getMessage();
}

$countHadir    = 0;
$countNonHadir = 0;
foreach ($list_data as $item) {
    if (($item['status'] ?? '') === 'Hadir') {
        $countHadir++;
    } else {
        $countNonHadir++;
    }
}
$countWarningUas = count($all_warnings);
?>

<!-- Notifikasi Toast Inline -->
<div id="jsNotifContainer" aria-live="polite"></div>
<?php if ($success): ?>
    <div id="alertNotifSuccess" role="status" class="notif-alert relative overflow-hidden flex items-center justify-between badge-hadir px-4 py-3 rounded-xl mb-5 text-sm shadow-sm transition-all duration-300 ease-out opacity-0 -translate-y-2">
        <div class="flex items-center gap-2.5">
            <i data-lucide="circle-check" class="w-5 h-5 shrink-0" aria-hidden="true"></i>
            <span class="font-medium"><?= htmlspecialchars($success); ?></span>
        </div>
        <button type="button" onclick="tutupNotifikasi(this.parentElement)" aria-label="Tutup notifikasi" class="font-bold text-lg leading-none ml-4 px-1">&times;</button>
        <div class="notif-progress absolute bottom-0 left-0 h-0.5 bg-current opacity-50 w-full transition-all duration-[5000ms] ease-linear"></div>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div id="alertNotifError" role="alert" class="notif-alert relative overflow-hidden flex items-center justify-between badge-alpa px-4 py-3 rounded-xl mb-5 text-sm shadow-sm transition-all duration-300 ease-out opacity-0 -translate-y-2">
        <div class="flex items-center gap-2.5">
            <i data-lucide="circle-alert" class="w-5 h-5 shrink-0" aria-hidden="true"></i>
            <span class="font-medium"><?= htmlspecialchars($error); ?></span>
        </div>
        <button type="button" onclick="tutupNotifikasi(this.parentElement)" aria-label="Tutup pesan kesalahan" class="font-bold text-lg leading-none ml-4 px-1">&times;</button>
        <div class="notif-progress absolute bottom-0 left-0 h-0.5 bg-current opacity-50 w-full transition-all duration-[5000ms] ease-linear"></div>
    </div>
<?php endif; ?>

<!-- Operational Session Strip (menyambung identitas visual login.php + data nyata database) -->
<section class="unim-hero rounded-2xl text-white p-5 sm:px-7 sm:py-6 mb-6 shadow-md">
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-5">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2 mb-2">
                <span class="font-mono-num text-[11px] uppercase tracking-[0.2em] text-[#9be870]">SIAKAD UNIM · Presensi</span>
                <span class="font-mono-num text-[11px] px-2 py-0.5 rounded-md bg-white/10 text-[#d8f5c4] border border-white/15">
                    <?= htmlspecialchars($profil['role']) ?>
                </span>
                <span id="badgeSesiBerikutnya" class="font-mono-num text-[11px] px-2 py-0.5 rounded-md bg-[#6dff2f]/15 text-[#b4ff8c] border border-[#6dff2f]/30">
                    Sesi berikutnya: Pertemuan <?= (int) $next_pertemuan ?>
                </span>
            </div>
            <h1 class="text-xl sm:text-2xl font-extrabold tracking-tight text-white">
                Selamat datang, <?= htmlspecialchars($profil['nama']) ?>
            </h1>
            <p class="text-xs sm:text-sm text-[#c7dec0] mt-1 max-w-2xl">
                Catat kehadiran perkuliahan harian, telusuri arsip pertemuan ke-1 sampai ke-16, dan pantau batas minimum 75% kehadiran UAS.
            </p>
        </div>

        <!-- Ringkasan Angka Nyata dari Database (R-17) -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 shrink-0">
            <div class="rounded-xl bg-black/30 border border-white/10 px-3.5 py-2.5">
                <div class="text-[11px] text-[#b4cfa9]">Data Tampil</div>
                <div id="statTotalBaris" class="font-mono-num text-xl font-extrabold text-white mt-0.5">
                    <?= $initialMode === 'rekap' ? count($rekap_list) : count($list_data) ?>
                </div>
            </div>
            <div class="rounded-xl bg-black/30 border border-white/10 px-3.5 py-2.5">
                <div class="text-[11px] text-[#b4cfa9]">Hadir</div>
                <div id="statTotalHadir" class="font-mono-num text-xl font-extrabold text-[#7dff45] mt-0.5">
                    <?= $countHadir ?>
                </div>
            </div>
            <div class="rounded-xl bg-black/30 border border-white/10 px-3.5 py-2.5">
                <div class="text-[11px] text-[#b4cfa9]">Izin / Sakit / Alpa</div>
                <div id="statTotalNonHadir" class="font-mono-num text-xl font-extrabold text-amber-300 mt-0.5">
                    <?= $countNonHadir ?>
                </div>
            </div>
            <button type="button" onclick="gantiModeTampilan('rekap')" title="Lihat daftar rekap kehadiran UAS"
                class="rounded-xl bg-black/30 hover:bg-black/45 border border-white/15 px-3.5 py-2.5 text-left transition">
                <div class="text-[11px] text-[#b4cfa9] flex items-center justify-between gap-1">
                    <span>Kurang 75%</span>
                    <i data-lucide="arrow-up-right" class="w-3.5 h-3.5 text-[#9be870]" aria-hidden="true"></i>
                </div>
                <div id="statWarningUas" class="font-mono-num text-xl font-extrabold <?= $countWarningUas > 0 ? 'text-red-300' : 'text-white' ?> mt-0.5">
                    <?= $countWarningUas ?>
                </div>
            </button>
        </div>
    </div>
</section>

<!-- Workspace Utama Presensi -->
<section class="u-surface rounded-2xl overflow-hidden relative" aria-labelledby="judulTabelMode">
    <!-- Indikator Loading Fetch (R-27) -->
    <div id="loadingBar" class="hidden h-1 w-full overflow-hidden bg-emerald-500/20" role="progressbar" aria-label="Memuat data presensi">
        <div class="h-full w-1/3 bg-[#3fd00f] animate-pulse"></div>
    </div>

    <!-- Header Card: Mode Tabs + Judul + Hierarki Tombol Aksi -->
    <div class="px-5 sm:px-6 py-4 border-b u-border flex flex-col xl:flex-row xl:items-center xl:justify-between gap-4">
        <div class="space-y-2.5">
            <!-- Segmented Switcher (sinkron dengan Sidebar) -->
            <div class="inline-flex flex-wrap items-center gap-1 p-1 rounded-xl u-subtle border" role="tablist" aria-label="Pilih tampilan presensi">
                <button type="button" role="tab" data-mode-tab="hari_ini" onclick="gantiModeTampilan('hari_ini')"
                    aria-selected="<?= $initialMode === 'hari_ini' ? 'true' : 'false' ?>"
                    class="min-h-[36px] px-3 py-1.5 rounded-lg text-xs font-semibold transition <?= $initialMode === 'hari_ini' ? 'u-btn-primary' : 'u-btn-ghost' ?>">
                    Hari Ini
                </button>
                <button type="button" role="tab" data-mode-tab="riwayat" onclick="gantiModeTampilan('riwayat')"
                    aria-selected="<?= $initialMode === 'riwayat' ? 'true' : 'false' ?>"
                    class="min-h-[36px] px-3 py-1.5 rounded-lg text-xs font-semibold transition <?= $initialMode === 'riwayat' ? 'u-btn-primary' : 'u-btn-ghost' ?>">
                    Riwayat &amp; Arsip
                </button>
                <button type="button" role="tab" data-mode-tab="rekap" onclick="gantiModeTampilan('rekap')"
                    aria-selected="<?= $initialMode === 'rekap' ? 'true' : 'false' ?>"
                    class="min-h-[36px] px-3 py-1.5 rounded-lg text-xs font-semibold transition <?= $initialMode === 'rekap' ? 'u-btn-primary' : 'u-btn-ghost' ?>">
                    Rekap UAS
                </button>
            </div>

            <div>
                <h2 id="judulTabelMode" class="text-base sm:text-lg font-bold u-ink-1">
                    <?= $initialMode === 'hari_ini' ? 'Presensi Perkuliahan Hari Ini (' . htmlspecialchars($todayDate) . ')' : ($initialMode === 'rekap' ? 'Rekapitulasi & Persentase Kehadiran Mahasiswa' : 'Riwayat & Arsip Presensi Perkuliahan') ?>
                </h2>
                <p id="totalDataText" class="text-xs u-ink-3 mt-0.5">
                    Total <?= $initialMode === 'rekap' ? count($rekap_list) . ' mahasiswa direkap' : count($list_data) . ' data presensi tercatat' ?>
                </p>
            </div>
        </div>

        <!-- Hierarki Tombol: 1 Aksen Utama (Absen Cepat) + Sekunder (Tambah Data, Cetak Laporan) -->
        <div class="flex flex-wrap items-center gap-2.5">
            <button type="button" onclick="bukaModalAbsenCepat()"
                class="min-h-[42px] u-btn-primary text-sm py-2 px-4 rounded-xl shadow-sm inline-flex items-center gap-2">
                <i data-lucide="square-check-big" class="w-4 h-4" aria-hidden="true"></i>
                <span>Absen Cepat</span>
            </button>
            <button type="button" onclick="bukaModalTambah()"
                class="min-h-[42px] u-btn-secondary text-sm py-2 px-4 rounded-xl inline-flex items-center gap-2">
                <i data-lucide="plus" class="w-4 h-4" aria-hidden="true"></i>
                <span>Tambah Data</span>
            </button>
            <a href="export.php?sort=nama_asc<?= $initialMode === 'hari_ini' ? '&tanggal=' . urlencode($todayDate) : '' ?>" id="btnCetakLaporan"
                class="min-h-[42px] u-btn-secondary text-sm py-2 px-4 rounded-xl inline-flex items-center gap-2">
                <i data-lucide="printer" class="w-4 h-4" aria-hidden="true"></i>
                <span>Cetak Laporan</span>
            </a>
        </div>
    </div>

    <!-- Toolbar Filter & Pencarian -->
    <div class="px-5 sm:px-6 py-3.5 u-subtle border-b flex flex-wrap items-center gap-2.5">
        <div class="relative flex-1 min-w-[210px]">
            <label for="filterSearch" class="sr-only">Cari mahasiswa, NIM, atau keterangan</label>
            <input type="text" id="filterSearch" placeholder="Cari nama mahasiswa, NIM, atau keterangan..."
                class="w-full min-h-[40px] u-input rounded-xl pl-9 pr-3 py-1.5 text-sm">
            <i data-lucide="search" class="w-4 h-4 u-ink-3 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true"></i>
        </div>

        <div class="<?= $initialMode === 'rekap' ? 'hidden' : '' ?>" id="wrapFilterTanggal">
            <label for="filterTanggal" class="sr-only">Filter Tanggal Presensi</label>
            <input type="date" id="filterTanggal" value="<?= $initialMode === 'hari_ini' ? htmlspecialchars($todayDate) : '' ?>"
                title="Filter Tanggal Presensi"
                class="min-h-[40px] u-input rounded-xl px-3 py-1.5 text-sm font-mono-num">
        </div>

        <div class="<?= $initialMode === 'rekap' ? 'hidden' : '' ?>" id="wrapFilterPertemuan">
            <label for="filterPertemuan" class="sr-only">Filter Pertemuan</label>
            <select id="filterPertemuan" class="min-h-[40px] u-input rounded-xl px-3 py-1.5 text-sm">
                <option value="">Semua Pertemuan</option>
                <?php for ($p = 1; $p <= 16; $p++): ?>
                    <option value="<?= $p ?>">Pertemuan <?= $p ?></option>
                <?php endfor; ?>
            </select>
        </div>

        <div class="<?= $initialMode === 'rekap' ? 'hidden' : '' ?>" id="wrapFilterStatus">
            <label for="filterStatus" class="sr-only">Filter Status Kehadiran</label>
            <select id="filterStatus" class="min-h-[40px] u-input rounded-xl px-3 py-1.5 text-sm">
                <option value="">Semua Status</option>
                <option value="Hadir">Hadir</option>
                <option value="Izin">Izin</option>
                <option value="Sakit">Sakit</option>
                <option value="Alpa">Alpa</option>
            </select>
        </div>

        <div class="<?= $initialMode === 'rekap' ? 'hidden' : '' ?>" id="wrapFilterSort">
            <label for="filterSort" class="sr-only">Urutkan Data</label>
            <select id="filterSort" class="min-h-[40px] u-input rounded-xl px-3 py-1.5 text-sm">
                <option value="nama_asc" selected>Urut: Nama (A ke Z)</option>
                <option value="nama_desc">Urut: Nama (Z ke A)</option>
                <option value="nim_asc">Urut: NIM (Terkecil)</option>
                <option value="nim_desc">Urut: NIM (Terbesar)</option>
                <option value="tanggal_desc">Urut: Tanggal Terbaru</option>
                <option value="tanggal_asc">Urut: Tanggal Terlama</option>
                <option value="pertemuan_asc">Urut: Pertemuan (1 ke 16)</option>
                <option value="pertemuan_desc">Urut: Pertemuan (16 ke 1)</option>
                <option value="terbaru">Urut: Input Terbaru</option>
            </select>
        </div>

        <button type="button" id="btnResetFilter" onclick="resetSemuaFilter()"
            class="hidden min-h-[40px] px-3 py-1.5 rounded-xl u-btn-secondary text-xs inline-flex items-center gap-1.5">
            <i data-lucide="rotate-ccw" class="w-3.5 h-3.5" aria-hidden="true"></i>
            <span>Reset Filter</span>
        </button>
    </div>

    <!-- Error State Panel (R-27) -->
    <div id="tableErrorState" class="hidden px-6 py-8 text-center border-b u-border">
        <div class="w-10 h-10 rounded-full badge-alpa mx-auto mb-3 flex items-center justify-center">
            <i data-lucide="wifi-off" class="w-5 h-5" aria-hidden="true"></i>
        </div>
        <p id="tableErrorMsg" class="text-sm font-semibold u-ink-1">Gagal memuat data presensi dari server.</p>
        <p class="text-xs u-ink-3 mt-1 mb-4">Periksa koneksi database Laragon Anda lalu muat ulang tabel.</p>
        <button type="button" onclick="muatDataPresensi().catch(err => tampilkanNotifikasi(err.message, 'error'))"
            class="min-h-[40px] px-4 py-2 rounded-xl u-btn-secondary text-xs">
            Muat Ulang Data
        </button>
    </div>

    <!-- Tabel Data Presensi Harian / Riwayat -->
    <div id="panelTabelPresensi" class="<?= $initialMode === 'rekap' ? 'hidden' : '' ?> overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead class="u-subtle border-b text-[11px] font-mono-num uppercase tracking-wider u-ink-3">
                <tr>
                    <th class="px-5 py-3.5 w-14">No</th>
                    <th class="px-5 py-3.5">
                        <button type="button" onclick="urutkanKolom('nama')" class="inline-flex items-center gap-1.5 font-semibold u-ink-2 hover:underline">
                            <span>Nama Mahasiswa</span>
                            <span id="sortIconNama" class="font-bold" style="color: var(--accent-text);">↑</span>
                        </button>
                    </th>
                    <th class="px-5 py-3.5">
                        <button type="button" onclick="urutkanKolom('nim')" class="inline-flex items-center gap-1.5 font-semibold u-ink-2 hover:underline">
                            <span>NIM</span>
                            <span id="sortIconNim" class="u-ink-3">↕</span>
                        </button>
                    </th>
                    <th class="px-5 py-3.5">
                        <button type="button" onclick="urutkanKolom('tanggal')" class="inline-flex items-center gap-1.5 font-semibold u-ink-2 hover:underline">
                            <span>Tanggal</span>
                            <span id="sortIconTanggal" class="u-ink-3">↕</span>
                        </button>
                    </th>
                    <th class="px-5 py-3.5">
                        <button type="button" onclick="urutkanKolom('pertemuan')" class="inline-flex items-center gap-1.5 font-semibold u-ink-2 hover:underline">
                            <span>Sesi</span>
                            <span id="sortIconPertemuan" class="u-ink-3">↕</span>
                        </button>
                    </th>
                    <th class="px-5 py-3.5">Status</th>
                    <th class="px-5 py-3.5">Keterangan</th>
                    <th class="px-5 py-3.5">Berkas</th>
                    <th class="px-5 py-3.5 text-right role-staff-only">Aksi</th>
                </tr>
            </thead>
            <tbody id="tabelPresensiBody" class="divide-y u-border text-sm">
                <?php if (!empty($list_data)): ?>
                    <?php $no = 1; foreach ($list_data as $row):
                        $statusClass = match ($row['status']) {
                            'Hadir' => 'badge-hadir',
                            'Izin'  => 'badge-izin',
                            'Sakit' => 'badge-sakit',
                            default => 'badge-alpa',
                        };
                    ?>
                    <tr class="u-row-hover transition-colors">
                        <td class="px-5 py-3.5 font-mono-num text-xs u-ink-3"><?= $no++ ?></td>
                        <td class="px-5 py-3.5 font-semibold u-ink-1"><?= htmlspecialchars($row['nama_mahasiswa']) ?></td>
                        <td class="px-5 py-3.5 font-mono-num text-xs u-ink-2"><?= htmlspecialchars((string) $row['mahasiswa_id']) ?></td>
                        <td class="px-5 py-3.5 font-mono-num text-xs u-ink-2"><?= htmlspecialchars($row['tanggal_presensi']) ?></td>
                        <td class="px-5 py-3.5 font-mono-num text-xs u-ink-2">Ke-<?= htmlspecialchars((string) $row['pertemuan_ke']) ?></td>
                        <td class="px-5 py-3.5">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-semibold <?= $statusClass ?>">
                                <?= htmlspecialchars($row['status']) ?>
                            </span>
                        </td>
                        <td class="px-5 py-3.5 u-ink-2 max-w-xs truncate"><?= htmlspecialchars($row['keterangan'] ?: '-') ?></td>
                        <td class="px-5 py-3.5 whitespace-nowrap">
                            <?php if (!empty($row['berkas_pendukung'])): ?>
                                <a href="uploads/<?= urlencode($row['berkas_pendukung']); ?>" target="_blank"
                                    class="text-xs font-semibold hover:underline" style="color: var(--accent-text);">Lihat Berkas</a>
                            <?php else: ?>
                                <span class="u-ink-3 text-xs">-</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-5 py-3.5 whitespace-nowrap text-right role-staff-only">
                            <button type="button" onclick="bukaModalEditById(<?= (int) $row['id'] ?>)"
                                class="min-h-[34px] px-2.5 py-1 rounded-lg u-btn-secondary text-xs inline-flex items-center gap-1.5">
                                <i data-lucide="pencil" class="w-3.5 h-3.5" aria-hidden="true"></i>
                                <span>Edit</span>
                            </button>
                            <button type="button"
                                onclick="konfirmasiHapus(<?= (int) $row['id'] ?>, <?= htmlspecialchars(json_encode($row['nama_mahasiswa']), ENT_QUOTES, 'UTF-8') ?>)"
                                class="min-h-[34px] px-2.5 py-1 rounded-lg u-btn-ghost u-danger-text text-xs inline-flex items-center gap-1.5 ml-1">
                                <i data-lucide="trash-2" class="w-3.5 h-3.5" aria-hidden="true"></i>
                                <span>Hapus</span>
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8" class="px-6 py-12 text-center">
                            <p class="text-sm font-semibold u-ink-1">
                                <?= $initialMode === 'hari_ini' ? 'Belum ada presensi yang dicatat untuk hari ini (' . htmlspecialchars($todayDate) . ').' : 'Belum ada data presensi yang tersimpan.' ?>
                            </p>
                            <p class="text-xs u-ink-3 mt-1 mb-4">
                                <?= $initialMode === 'hari_ini' ? 'Gunakan Absen Cepat untuk memuat seluruh mahasiswa kelas secara otomatis, atau buka Riwayat untuk melihat tanggal sebelumnya.' : 'Tambahkan data kehadiran pertama melalui tombol Tambah Data.' ?>
                            </p>
                            <div class="inline-flex flex-wrap justify-center gap-2">
                                <button type="button" onclick="bukaModalAbsenCepat()" class="role-staff-only min-h-[40px] px-4 py-2 rounded-xl u-btn-primary text-xs">
                                    Buka Absen Cepat
                                </button>
                                <?php if ($initialMode === 'hari_ini'): ?>
                                    <button type="button" onclick="gantiModeTampilan('riwayat')" class="min-h-[40px] px-4 py-2 rounded-xl u-btn-secondary text-xs">
                                        Lihat Riwayat Sebelumnya
                                    </button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Tabel Rekapitulasi Kehadiran (< 75% Syarat UAS) -->
    <div id="panelTabelRekap" class="<?= $initialMode === 'rekap' ? '' : 'hidden' ?> overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead class="u-subtle border-b text-[11px] font-mono-num uppercase tracking-wider u-ink-3">
                <tr>
                    <th class="px-5 py-3.5 w-14">No</th>
                    <th class="px-5 py-3.5">Nama Mahasiswa</th>
                    <th class="px-5 py-3.5">NIM</th>
                    <th class="px-5 py-3.5 text-center">Sesi</th>
                    <th class="px-5 py-3.5 text-center">Hadir</th>
                    <th class="px-5 py-3.5 text-center">Izin</th>
                    <th class="px-5 py-3.5 text-center">Sakit</th>
                    <th class="px-5 py-3.5 text-center">Alpa</th>
                    <th class="px-5 py-3.5 w-44">Persentase</th>
                    <th class="px-5 py-3.5">Status UAS</th>
                </tr>
            </thead>
            <tbody id="tabelRekapBody" class="divide-y u-border text-sm">
                <?php if (!empty($rekap_list)): ?>
                    <?php $no = 1; foreach ($rekap_list as $r):
                        $pct = (float) $r['persentase'];
                        $barWidth = max(0, min(100, $pct));
                    ?>
                        <tr class="u-row-hover transition-colors">
                            <td class="px-5 py-3.5 font-mono-num text-xs u-ink-3"><?= $no++ ?></td>
                            <td class="px-5 py-3.5 font-semibold u-ink-1"><?= htmlspecialchars($r['nama_mahasiswa']) ?></td>
                            <td class="px-5 py-3.5 font-mono-num text-xs u-ink-2"><?= htmlspecialchars((string) $r['mahasiswa_id']) ?></td>
                            <td class="px-5 py-3.5 font-mono-num text-xs text-center u-ink-2"><?= (int) $r['total_pertemuan'] ?></td>
                            <td class="px-5 py-3.5 font-mono-num text-xs text-center font-bold" style="color: var(--accent-text);"><?= (int) $r['total_hadir'] ?></td>
                            <td class="px-5 py-3.5 font-mono-num text-xs text-center u-ink-2"><?= (int) $r['total_izin'] ?></td>
                            <td class="px-5 py-3.5 font-mono-num text-xs text-center u-ink-2"><?= (int) $r['total_sakit'] ?></td>
                            <td class="px-5 py-3.5 font-mono-num text-xs text-center <?= (int) $r['total_alpa'] > 0 ? 'u-danger-text font-bold' : 'u-ink-2' ?>"><?= (int) $r['total_alpa'] ?></td>
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-2.5">
                                    <div class="flex-1 h-2 rounded-full u-subtle overflow-hidden">
                                        <div class="h-full rounded-full <?= $r['warning_uas'] ? 'bg-red-500' : 'bg-[#3fd00f]' ?>" style="width: <?= $barWidth ?>%"></div>
                                    </div>
                                    <span class="font-mono-num text-xs font-bold w-12 text-right <?= $r['warning_uas'] ? 'u-danger-text' : 'u-ink-1' ?>">
                                        <?= htmlspecialchars((string) $r['persentase']) ?>%
                                    </span>
                                </div>
                            </td>
                            <td class="px-5 py-3.5">
                                <?php if ($r['warning_uas']): ?>
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-semibold badge-alpa">
                                        Perhatian (&lt; 75%)
                                    </span>
                                <?php else: ?>
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-semibold badge-hadir">
                                        Memenuhi (&ge; 75%)
                                    </span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="10" class="px-6 py-12 text-center">
                            <p class="text-sm font-semibold u-ink-1">Belum ada data kehadiran untuk direkap.</p>
                            <p class="text-xs u-ink-3 mt-1">Rekapitulasi persentase kehadiran mahasiswa akan dihitung otomatis setelah presensi dicatat.</p>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<!-- MODAL TAMBAH / EDIT DATA (POST VIA JS) -->
<div id="modalForm" role="dialog" aria-modal="true" aria-labelledby="modalJudul"
    onclick="if(event.target===this) tutupModal()"
    class="fixed inset-0 bg-black/60 backdrop-blur-[2px] hidden items-center justify-center z-50 p-4">
    <div class="u-surface rounded-2xl w-full max-w-md p-6 max-h-[92vh] overflow-y-auto">
        <div class="flex justify-between items-center border-b u-border pb-3.5 mb-4">
            <h2 id="modalJudul" class="text-lg font-bold u-ink-1">Tambah Data Presensi</h2>
            <button type="button" onclick="tutupModal()" aria-label="Tutup form presensi"
                class="w-9 h-9 rounded-lg u-btn-ghost inline-flex items-center justify-center">
                <i data-lucide="x" class="w-4 h-4" aria-hidden="true"></i>
            </button>
        </div>

        <div id="modalError" role="alert" class="hidden badge-alpa text-xs rounded-xl px-3.5 py-2.5 mb-4 font-medium"></div>

        <form id="formPresensi" method="POST" action="" enctype="multipart/form-data" class="space-y-4">
            <input type="hidden" name="aksi" id="inputAksi" value="simpan">
            <input type="hidden" name="id" id="inputId">

            <div id="wrapMahasiswaTerdaftar">
                <label for="selectMahasiswaTerdaftar" class="block text-xs font-semibold uppercase tracking-wider u-ink-3 mb-1.5">Pilih Mahasiswa Terdaftar (Opsional)</label>
                <select id="selectMahasiswaTerdaftar" onchange="isiOtomatisMahasiswa(this.value)"
                    class="w-full min-h-[42px] u-input rounded-xl px-3 py-2 text-sm">
                    <option value="">Ketik manual atau pilih mahasiswa dari daftar</option>
                    <?php foreach ($students_list as $st): ?>
                        <option value="<?= (int) $st['mahasiswa_id'] ?>" data-nama="<?= htmlspecialchars($st['nama_mahasiswa']) ?>">
                            <?= htmlspecialchars($st['nama_mahasiswa']) ?> (<?= (int) $st['mahasiswa_id'] ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label for="inputMahasiswaId" class="block text-sm font-semibold u-ink-1 mb-1.5">NIM Mahasiswa</label>
                <input type="number" name="mahasiswa_id" id="inputMahasiswaId" min="1" placeholder="Contoh: 524041103" required
                    class="w-full min-h-[42px] u-input rounded-xl px-3.5 py-2 text-sm font-mono-num">
            </div>

            <div>
                <label for="inputNamaMahasiswa" class="block text-sm font-semibold u-ink-1 mb-1.5">Nama Lengkap Mahasiswa</label>
                <input type="text" name="nama_mahasiswa" id="inputNamaMahasiswa" maxlength="100" placeholder="Masukkan nama lengkap mahasiswa" required
                    class="w-full min-h-[42px] u-input rounded-xl px-3.5 py-2 text-sm">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="inputTanggalPresensi" class="block text-sm font-semibold u-ink-1 mb-1.5">Tanggal Presensi</label>
                    <input type="date" name="tanggal_presensi" id="inputTanggalPresensi" required
                        class="w-full min-h-[42px] u-input rounded-xl px-3.5 py-2 text-sm font-mono-num">
                </div>

                <div>
                    <label for="inputPertemuanKe" class="block text-sm font-semibold u-ink-1 mb-1.5">Pertemuan Ke (1-16)</label>
                    <input type="number" name="pertemuan_ke" id="inputPertemuanKe" min="1" max="16" value="1" required
                        class="w-full min-h-[42px] u-input rounded-xl px-3.5 py-2 text-sm font-mono-num">
                </div>
            </div>

            <div>
                <label for="inputStatus" class="block text-sm font-semibold u-ink-1 mb-1.5">Status Kehadiran</label>
                <select name="status" id="inputStatus" required
                    class="w-full min-h-[42px] u-input rounded-xl px-3.5 py-2 text-sm">
                    <option value="Hadir">Hadir</option>
                    <option value="Izin">Izin</option>
                    <option value="Sakit">Sakit</option>
                    <option value="Alpa">Alpa</option>
                </select>
            </div>

            <div>
                <label for="inputKeterangan" class="block text-sm font-semibold u-ink-1 mb-1.5">Keterangan Tambahan</label>
                <textarea name="keterangan" id="inputKeterangan" rows="2" maxlength="255" placeholder="Opsional: nomor surat izin, keterangan klinik, atau catatan kuliah"
                    class="w-full u-input rounded-xl px-3.5 py-2 text-sm"></textarea>
            </div>

            <div>
                <label for="inputBerkas" class="block text-sm font-semibold u-ink-1 mb-1.5">
                    Bukti Pendukung (PDF / JPG / PNG, Maks. 2MB)
                </label>
                <input type="file" name="berkas" id="inputBerkas" accept=".pdf,.jpg,.jpeg,.png"
                    class="w-full u-input rounded-xl px-3 py-2 text-sm">
            </div>

            <div class="flex justify-end gap-2.5 pt-3.5 border-t u-border">
                <button type="button" onclick="tutupModal()"
                    class="min-h-[44px] px-4 py-2 text-sm rounded-xl u-btn-secondary">
                    Batal
                </button>
                <button type="submit" id="btnSimpanPresensi"
                    class="min-h-[44px] px-5 py-2 text-sm rounded-xl u-btn-primary disabled:opacity-60">
                    Simpan Data
                </button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL ABSEN CEPAT MASSAL -->
<div id="modalAbsenCepat" role="dialog" aria-modal="true" aria-labelledby="judulAbsenCepat"
    onclick="if(event.target===this) tutupModalAbsenCepat()"
    class="fixed inset-0 bg-black/60 backdrop-blur-[2px] hidden items-center justify-center z-50 p-4">
    <div class="u-surface rounded-2xl w-full max-w-3xl p-6 max-h-[90vh] flex flex-col">
        <div class="flex justify-between items-start gap-3 border-b u-border pb-3.5 mb-4">
            <div>
                <h2 id="judulAbsenCepat" class="text-lg font-bold u-ink-1">Absen Cepat Mahasiswa</h2>
                <p class="text-xs u-ink-3 mt-0.5">Nama dan NIM disalin otomatis dari daftar kelas. Pilih pertemuan lalu sesuaikan status mahasiswa yang berhalangan.</p>
            </div>
            <button type="button" onclick="tutupModalAbsenCepat()" aria-label="Tutup dialog absen cepat"
                class="w-9 h-9 rounded-lg u-btn-ghost inline-flex items-center justify-center shrink-0">
                <i data-lucide="x" class="w-4 h-4" aria-hidden="true"></i>
            </button>
        </div>

        <div id="absenCepatError" role="alert" class="hidden badge-alpa text-xs rounded-xl px-3.5 py-2.5 mb-4 font-medium"></div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-4">
            <div>
                <label for="batchTanggal" class="block text-xs font-semibold u-ink-2 mb-1">Tanggal Presensi</label>
                <input type="date" id="batchTanggal" value="<?= htmlspecialchars($todayDate) ?>" required
                    class="w-full min-h-[42px] u-input rounded-xl px-3 py-2 text-sm font-mono-num">
            </div>
            <div>
                <label for="batchPertemuan" class="block text-xs font-semibold u-ink-2 mb-1">Pertemuan Ke (1-16)</label>
                <input type="number" id="batchPertemuan" min="1" max="16" value="<?= (int) $next_pertemuan ?>" required
                    class="w-full min-h-[42px] u-input rounded-xl px-3 py-2 text-sm font-mono-num">
            </div>
            <div class="flex items-end">
                <button type="button" onclick="setSemuaStatusBatch('Hadir')"
                    class="w-full min-h-[42px] px-3 py-2 text-xs rounded-xl u-btn-secondary">
                    Tandai Semua Hadir
                </button>
            </div>
        </div>

        <div class="overflow-y-auto border u-border rounded-xl flex-1">
            <table class="w-full text-left border-collapse text-sm">
                <thead class="u-subtle border-b u-border text-[11px] font-mono-num uppercase u-ink-3 sticky top-0 z-10">
                    <tr>
                        <th class="px-3 py-2.5 w-10 text-center">
                            <input type="checkbox" id="batchCheckAll" checked onchange="toggleCheckAllBatch(this.checked)"
                                aria-label="Pilih semua mahasiswa" class="w-4 h-4 rounded accent-[#1c6b10]">
                        </th>
                        <th class="px-3 py-2.5">NIM</th>
                        <th class="px-3 py-2.5">Nama Mahasiswa</th>
                        <th class="px-3 py-2.5 w-32">Status</th>
                        <th class="px-3 py-2.5">Keterangan</th>
                    </tr>
                </thead>
                <tbody id="batchStudentsBody" class="divide-y u-border"></tbody>
            </table>
        </div>

        <div class="flex justify-end gap-2.5 pt-4 mt-4 border-t u-border">
            <button type="button" onclick="tutupModalAbsenCepat()"
                class="min-h-[44px] px-4 py-2 text-sm rounded-xl u-btn-secondary">
                Batal
            </button>
            <button type="button" id="btnSimpanBatch" onclick="simpanAbsenCepat()"
                class="min-h-[44px] px-5 py-2 text-sm rounded-xl u-btn-primary disabled:opacity-60">
                Simpan Absen Cepat
            </button>
        </div>
    </div>
</div>

<!-- MODAL KONFIRMASI HAPUS -->
<div id="modalHapus" role="dialog" aria-modal="true" aria-labelledby="judulHapusPresensi"
    onclick="if(event.target===this) tutupModalHapus()"
    class="fixed inset-0 bg-black/60 backdrop-blur-[2px] hidden items-center justify-center z-50 p-4">
    <div class="u-surface rounded-2xl w-full max-w-sm p-6">
        <h3 id="judulHapusPresensi" class="text-lg font-bold u-ink-1 mb-2">Hapus Data Presensi</h3>
        <p class="text-sm u-ink-2 mb-5">
            Hapus catatan presensi milik <strong id="hapusNamaTarget" class="u-ink-1"></strong>? Tindakan ini tidak dapat dibatalkan.
        </p>
        <div class="flex justify-end gap-2.5">
            <button type="button" onclick="tutupModalHapus()"
                class="min-h-[44px] px-4 py-2 text-sm rounded-xl u-btn-secondary">
                Batal
            </button>
            <button type="button" id="btnKonfirmasiHapus" onclick="eksekusiHapus()"
                class="min-h-[44px] px-4 py-2 text-sm rounded-xl bg-red-600 text-white font-semibold hover:bg-red-700 transition disabled:opacity-60">
                Ya, Hapus
            </button>
        </div>
    </div>
</div>

<script>
const API_URL = 'api/presensi.php';
window.currentMode = <?= json_encode($initialMode); ?>;
window.todayDate = <?= json_encode($todayDate); ?>;
window.nextPertemuan = <?= (int) $next_pertemuan; ?>;
window.presensiData = <?= json_encode($list_data ?? [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
window.rekapData = <?= json_encode($rekap_list ?? [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
window.studentsData = <?= json_encode($students_list ?? [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;

const modal = document.getElementById('modalForm');
const modalJudul = document.getElementById('modalJudul');
const modalError = document.getElementById('modalError');
const formPresensi = document.getElementById('formPresensi');
const btnSimpanPresensi = document.getElementById('btnSimpanPresensi');
const inputId = document.getElementById('inputId');
const inputMahasiswaId = document.getElementById('inputMahasiswaId');
const inputNamaMahasiswa = document.getElementById('inputNamaMahasiswa');
const inputTanggalPresensi = document.getElementById('inputTanggalPresensi');
const inputPertemuanKe = document.getElementById('inputPertemuanKe');
const inputStatus = document.getElementById('inputStatus');
const inputKeterangan = document.getElementById('inputKeterangan');

const modalHapus = document.getElementById('modalHapus');
const hapusNamaTarget = document.getElementById('hapusNamaTarget');
const btnKonfirmasiHapus = document.getElementById('btnKonfirmasiHapus');
let hapusTargetId = null;

const filterSearch = document.getElementById('filterSearch');
const filterTanggal = document.getElementById('filterTanggal');
const filterPertemuan = document.getElementById('filterPertemuan');
const filterStatus = document.getElementById('filterStatus');
const filterSort = document.getElementById('filterSort');

function escapeHtml(value) {
    return String(value ?? '').replace(/[&<>"']/g, function (ch) {
        return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[ch];
    });
}

let notifAutoHideTimer = null;

function tutupNotifikasi(el) {
    if (!el) return;
    clearTimeout(notifAutoHideTimer);
    el.classList.remove('opacity-100', 'translate-y-0');
    el.classList.add('opacity-0', '-translate-y-2');
    setTimeout(() => { el.remove(); }, 280);
}

function jalankanAnimasiNotif(el) {
    if (!el) return;
    clearTimeout(notifAutoHideTimer);

    requestAnimationFrame(() => {
        requestAnimationFrame(() => {
            el.classList.remove('opacity-0', '-translate-y-2');
            el.classList.add('opacity-100', 'translate-y-0');
            const bar = el.querySelector('.notif-progress');
            if (bar) {
                bar.classList.remove('w-full');
                bar.classList.add('w-0');
            }
        });
    });

    notifAutoHideTimer = setTimeout(() => {
        tutupNotifikasi(el);
    }, 5000);
}

function tampilkanNotifikasi(pesan, tipe = 'success') {
    const container = document.getElementById('jsNotifContainer');
    if (!container) return;

    const isSuccess = tipe === 'success';
    const badgeClass = isSuccess ? 'badge-hadir' : 'badge-alpa';

    document.getElementById('alertNotifSuccess')?.remove();
    document.getElementById('alertNotifError')?.remove();

    container.innerHTML = `
        <div role="${isSuccess ? 'status' : 'alert'}" class="notif-alert relative overflow-hidden flex items-center justify-between px-4 py-3 rounded-xl mb-5 text-sm shadow-sm transition-all duration-300 ease-out opacity-0 -translate-y-2 ${badgeClass}">
            <div class="flex items-center gap-2.5">
                <i data-lucide="${isSuccess ? 'circle-check' : 'circle-alert'}" class="w-5 h-5 shrink-0" aria-hidden="true"></i>
                <span class="font-medium">${escapeHtml(pesan)}</span>
            </div>
            <button type="button" onclick="tutupNotifikasi(this.parentElement)" aria-label="Tutup notifikasi" class="font-bold text-lg leading-none ml-4 px-1">&times;</button>
            <div class="notif-progress absolute bottom-0 left-0 h-0.5 bg-current opacity-50 w-full transition-all duration-[5000ms] ease-linear"></div>
        </div>
    `;

    window.pasangIkon();
    jalankanAnimasiNotif(container.querySelector('.notif-alert'));
}

document.addEventListener('DOMContentLoaded', function () {
    const phpNotif = document.getElementById('alertNotifSuccess') || document.getElementById('alertNotifError');
    if (phpNotif) jalankanAnimasiNotif(phpNotif);
    sinkronTombolResetFilter();
});

function adaFilterAktif() {
    const q = filterSearch?.value.trim() || '';
    const st = filterStatus?.value || '';
    const pt = filterPertemuan?.value || '';
    const tg = filterTanggal?.value || '';
    if (window.currentMode === 'rekap') return q !== '';
    if (window.currentMode === 'hari_ini') return q !== '' || st !== '' || pt !== '';
    return q !== '' || st !== '' || pt !== '' || tg !== '';
}

function sinkronTombolResetFilter() {
    document.getElementById('btnResetFilter')?.classList.toggle('hidden', !adaFilterAktif());
}

function resetSemuaFilter() {
    if (filterSearch) filterSearch.value = '';
    if (filterPertemuan) filterPertemuan.value = '';
    if (filterStatus) filterStatus.value = '';
    if (filterTanggal) {
        filterTanggal.value = window.currentMode === 'hari_ini' ? window.todayDate : '';
    }
    sinkronTombolResetFilter();
    muatDataPresensi().catch(err => tampilkanNotifikasi(err.message, 'error'));
}

function perbaruiStatistikHero(rows, rekapRows) {
    const isRekap = window.currentMode === 'rekap';
    const totalEl = document.getElementById('statTotalBaris');
    const hadirEl = document.getElementById('statTotalHadir');
    const nonHadirEl = document.getElementById('statTotalNonHadir');
    const warnEl = document.getElementById('statWarningUas');
    const sesiEl = document.getElementById('badgeSesiBerikutnya');

    let hadir = 0, nonHadir = 0;
    if (isRekap) {
        (rekapRows || []).forEach(r => {
            hadir += Number(r.total_hadir || 0);
            nonHadir += Number(r.total_izin || 0) + Number(r.total_sakit || 0) + Number(r.total_alpa || 0);
        });
    } else {
        (rows || []).forEach(r => {
            if (r.status === 'Hadir') hadir++;
            else nonHadir++;
        });
    }

    const totalWarnings = (rekapRows || []).filter(r => Boolean(r.warning_uas)).length;

    if (totalEl) totalEl.textContent = isRekap ? (rekapRows || []).length : (rows || []).length;
    if (hadirEl) hadirEl.textContent = hadir;
    if (nonHadirEl) nonHadirEl.textContent = nonHadir;
    if (warnEl) {
        warnEl.textContent = totalWarnings;
        warnEl.classList.toggle('text-red-300', totalWarnings > 0);
        warnEl.classList.toggle('text-white', totalWarnings === 0);
    }
    if (sesiEl && window.nextPertemuan) {
        sesiEl.textContent = `Sesi berikutnya: Pertemuan ${Number(window.nextPertemuan)}`;
    }
}

function renderTabelPresensi(rows) {
    const tbody = document.getElementById('tabelPresensiBody');
    const totalText = document.getElementById('totalDataText');
    if (totalText && window.currentMode !== 'rekap') {
        totalText.textContent = `Total ${rows.length} data presensi tercatat`;
    }
    if (!tbody) return;

    if (!rows.length) {
        const filtered = adaFilterAktif();
        const title = filtered
            ? 'Tidak ada data presensi yang cocok dengan pencarian atau filter aktif.'
            : (window.currentMode === 'hari_ini'
                ? `Belum ada presensi yang dicatat untuk hari ini (${escapeHtml(window.todayDate)}).`
                : 'Belum ada data presensi yang tersimpan.');
        const subtitle = filtered
            ? 'Ubah kata kunci pencarian atau tekan Reset Filter untuk menampilkan seluruh catatan.'
            : (window.currentMode === 'hari_ini'
                ? 'Gunakan Absen Cepat untuk memuat seluruh mahasiswa kelas secara otomatis, atau buka Riwayat untuk melihat tanggal sebelumnya.'
                : 'Tambahkan data kehadiran pertama melalui tombol Tambah Data.');
        const actionHtml = filtered
            ? `<button type="button" onclick="resetSemuaFilter()" class="min-h-[40px] px-4 py-2 rounded-xl u-btn-secondary text-xs">Reset Filter</button>`
            : `<div class="inline-flex flex-wrap justify-center gap-2">
                 <button type="button" onclick="bukaModalAbsenCepat()" class="role-staff-only min-h-[40px] px-4 py-2 rounded-xl u-btn-primary text-xs">Buka Absen Cepat</button>
                 ${window.currentMode === 'hari_ini' ? '<button type="button" onclick="gantiModeTampilan(\'riwayat\')" class="min-h-[40px] px-4 py-2 rounded-xl u-btn-secondary text-xs">Lihat Riwayat Sebelumnya</button>' : ''}
               </div>`;

        tbody.innerHTML = `
            <tr>
                <td colspan="9" class="px-6 py-12 text-center">
                    <p class="text-sm font-semibold u-ink-1">${title}</p>
                    <p class="text-xs u-ink-3 mt-1 mb-4">${subtitle}</p>
                    ${actionHtml}
                </td>
            </tr>
        `;
        return;
    }

    tbody.innerHTML = rows.map(function (row, idx) {
        const statusClass = row.status === 'Hadir'
            ? 'badge-hadir'
            : (row.status === 'Izin'
                ? 'badge-izin'
                : (row.status === 'Sakit' ? 'badge-sakit' : 'badge-alpa'));
        const rowId = Number(row.id);

        return `
            <tr class="u-row-hover transition-colors">
                <td class="px-5 py-3.5 font-mono-num text-xs u-ink-3">${idx + 1}</td>
                <td class="px-5 py-3.5 font-semibold u-ink-1">${escapeHtml(row.nama_mahasiswa)}</td>
                <td class="px-5 py-3.5 font-mono-num text-xs u-ink-2">${escapeHtml(row.mahasiswa_id)}</td>
                <td class="px-5 py-3.5 font-mono-num text-xs u-ink-2">${escapeHtml(row.tanggal_presensi)}</td>
                <td class="px-5 py-3.5 font-mono-num text-xs u-ink-2">Ke-${escapeHtml(row.pertemuan_ke)}</td>
                <td class="px-5 py-3.5">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-semibold ${statusClass}">
                        ${escapeHtml(row.status)}
                    </span>
                </td>
                <td class="px-5 py-3.5 u-ink-2 max-w-xs truncate">${escapeHtml(row.keterangan || '-')}</td>
                <td class="px-5 py-3.5 whitespace-nowrap">
                    ${row.berkas_pendukung
                        ? `<a href="uploads/${encodeURIComponent(row.berkas_pendukung)}" target="_blank" class="text-xs font-semibold hover:underline" style="color: var(--accent-text);">Lihat Berkas</a>`
                        : '<span class="u-ink-3 text-xs">-</span>'}
                </td>
                <td class="px-5 py-3.5 whitespace-nowrap text-right role-staff-only">
                    <button type="button" onclick="bukaModalEditById(${rowId})" class="min-h-[34px] px-2.5 py-1 rounded-lg u-btn-secondary text-xs inline-flex items-center gap-1.5">
                        <i data-lucide="pencil" class="w-3.5 h-3.5" aria-hidden="true"></i>
                        <span>Edit</span>
                    </button>
                    <button type="button" data-nama="${escapeHtml(row.nama_mahasiswa)}" onclick="konfirmasiHapus(${rowId}, this.dataset.nama)" class="min-h-[34px] px-2.5 py-1 rounded-lg u-btn-ghost u-danger-text text-xs inline-flex items-center gap-1.5 ml-1">
                        <i data-lucide="trash-2" class="w-3.5 h-3.5" aria-hidden="true"></i>
                        <span>Hapus</span>
                    </button>
                </td>
            </tr>
        `;
    }).join('');
    window.pasangIkon();
}

function perbaruiIkonUrutan() {
    const sortVal = filterSort ? filterSort.value : 'nama_asc';
    const map = {
        nama: document.getElementById('sortIconNama'),
        nim: document.getElementById('sortIconNim'),
        tanggal: document.getElementById('sortIconTanggal'),
        pertemuan: document.getElementById('sortIconPertemuan'),
    };
    Object.values(map).forEach(el => {
        if (!el) return;
        el.textContent = '↕';
        el.style.color = '';
        el.className = 'u-ink-3';
    });

    const [kolom, arah] = sortVal.split('_');
    if (map[kolom]) {
        map[kolom].textContent = arah === 'asc' ? '↑' : '↓';
        map[kolom].className = 'font-bold';
        map[kolom].style.color = 'var(--accent-text)';
    }
}

function urutkanKolom(kolom) {
    if (!filterSort) return;
    const current = filterSort.value;
    if (kolom === 'tanggal') {
        filterSort.value = current === 'tanggal_desc' ? 'tanggal_asc' : 'tanggal_desc';
    } else {
        filterSort.value = current === `${kolom}_asc` ? `${kolom}_desc` : `${kolom}_asc`;
    }
    perbaruiIkonUrutan();
    muatDataPresensi().catch(err => tampilkanNotifikasi(err.message, 'error'));
}

function renderTabelRekap(rows) {
    const tbody = document.getElementById('tabelRekapBody');
    const totalText = document.getElementById('totalDataText');
    if (totalText && window.currentMode === 'rekap') {
        totalText.textContent = `Total ${rows.length} mahasiswa direkap`;
    }
    if (!tbody) return;

    if (!rows.length) {
        const filtered = adaFilterAktif();
        tbody.innerHTML = `
            <tr>
                <td colspan="10" class="px-6 py-12 text-center">
                    <p class="text-sm font-semibold u-ink-1">${filtered ? 'Tidak ada mahasiswa yang cocok dengan pencarian.' : 'Belum ada data kehadiran untuk direkap.'}</p>
                    <p class="text-xs u-ink-3 mt-1 mb-3">${filtered ? 'Kosongkan kolom pencarian untuk melihat seluruh rekapitulasi.' : 'Rekapitulasi persentase kehadiran akan dihitung otomatis setelah presensi dicatat.'}</p>
                    ${filtered ? '<button type="button" onclick="resetSemuaFilter()" class="min-h-[40px] px-4 py-2 rounded-xl u-btn-secondary text-xs">Reset Pencarian</button>' : ''}
                </td>
            </tr>
        `;
        return;
    }

    tbody.innerHTML = rows.map(function (r, idx) {
        const pct = Math.max(0, Math.min(100, Number(r.persentase) || 0));
        const pctClass = r.warning_uas ? 'u-danger-text' : 'u-ink-1';
        const barColor = r.warning_uas ? 'bg-red-500' : 'bg-[#3fd00f]';
        const alpaClass = Number(r.total_alpa) > 0 ? 'u-danger-text font-bold' : 'u-ink-2';
        const badgeHtml = r.warning_uas
            ? '<span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-semibold badge-alpa">Perhatian (&lt; 75%)</span>'
            : '<span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-semibold badge-hadir">Memenuhi (&ge; 75%)</span>';

        return `
            <tr class="u-row-hover transition-colors">
                <td class="px-5 py-3.5 font-mono-num text-xs u-ink-3">${idx + 1}</td>
                <td class="px-5 py-3.5 font-semibold u-ink-1">${escapeHtml(r.nama_mahasiswa)}</td>
                <td class="px-5 py-3.5 font-mono-num text-xs u-ink-2">${escapeHtml(r.mahasiswa_id)}</td>
                <td class="px-5 py-3.5 font-mono-num text-xs text-center u-ink-2">${Number(r.total_pertemuan)}</td>
                <td class="px-5 py-3.5 font-mono-num text-xs text-center font-bold" style="color: var(--accent-text);">${Number(r.total_hadir)}</td>
                <td class="px-5 py-3.5 font-mono-num text-xs text-center u-ink-2">${Number(r.total_izin)}</td>
                <td class="px-5 py-3.5 font-mono-num text-xs text-center u-ink-2">${Number(r.total_sakit)}</td>
                <td class="px-5 py-3.5 font-mono-num text-xs text-center ${alpaClass}">${Number(r.total_alpa)}</td>
                <td class="px-5 py-3.5">
                    <div class="flex items-center gap-2.5">
                        <div class="flex-1 h-2 rounded-full u-subtle overflow-hidden">
                            <div class="h-full rounded-full ${barColor}" style="width: ${pct}%"></div>
                        </div>
                        <span class="font-mono-num text-xs font-bold w-12 text-right ${pctClass}">${escapeHtml(r.persentase)}%</span>
                    </div>
                </td>
                <td class="px-5 py-3.5">${badgeHtml}</td>
            </tr>
        `;
    }).join('');
}

function perbaruiDropdownMahasiswa(students) {
    const select = document.getElementById('selectMahasiswaTerdaftar');
    if (!select) return;
    const current = select.value;
    select.innerHTML = '<option value="">Ketik manual atau pilih mahasiswa dari daftar</option>' +
        students.map(st => `<option value="${Number(st.mahasiswa_id)}" data-nama="${escapeHtml(st.nama_mahasiswa)}">${escapeHtml(st.nama_mahasiswa)} (${Number(st.mahasiswa_id)})</option>`).join('');
    if (current) select.value = current;
}

window.setModePresensi = function (mode) {
    window.currentMode = mode;
    const isRekap = mode === 'rekap';
    const judulEl = document.getElementById('judulTabelMode');

    document.getElementById('panelTabelPresensi')?.classList.toggle('hidden', isRekap);
    document.getElementById('panelTabelRekap')?.classList.toggle('hidden', !isRekap);
    document.getElementById('wrapFilterTanggal')?.classList.toggle('hidden', isRekap);
    document.getElementById('wrapFilterPertemuan')?.classList.toggle('hidden', isRekap);
    document.getElementById('wrapFilterStatus')?.classList.toggle('hidden', isRekap);
    document.getElementById('wrapFilterSort')?.classList.toggle('hidden', isRekap);

    if (mode === 'hari_ini') {
        if (filterTanggal) filterTanggal.value = window.todayDate;
        if (judulEl) judulEl.textContent = `Presensi Perkuliahan Hari Ini (${window.todayDate})`;
    } else if (mode === 'riwayat') {
        if (filterTanggal && filterTanggal.value === window.todayDate) {
            filterTanggal.value = '';
        }
        if (judulEl) judulEl.textContent = 'Riwayat & Arsip Presensi Perkuliahan';
    } else {
        if (judulEl) judulEl.textContent = 'Rekapitulasi & Persentase Kehadiran Mahasiswa';
    }

    sinkronTombolResetFilter();
    muatDataPresensi().catch(err => tampilkanNotifikasi(err.message, 'error'));
};

async function muatDataPresensi() {
    const loadingBar = document.getElementById('loadingBar');
    const errorPanel = document.getElementById('tableErrorState');
    const errorMsg = document.getElementById('tableErrorMsg');

    loadingBar?.classList.remove('hidden');
    sinkronTombolResetFilter();

    const params = new URLSearchParams();
    const mode = window.currentMode || 'hari_ini';
    const q = filterSearch.value.trim();
    const tanggal = filterTanggal ? filterTanggal.value : '';
    const pertemuan = filterPertemuan ? filterPertemuan.value : '';
    const status = filterStatus.value;
    const sort = filterSort ? filterSort.value : 'nama_asc';

    params.set('mode', mode);
    if (q) params.set('q', q);
    if (mode !== 'rekap') {
        if (tanggal) params.set('tanggal', tanggal);
        if (pertemuan) params.set('pertemuan', pertemuan);
        if (status) params.set('status', status);
        if (sort) params.set('sort', sort);
    }

    const btnCetak = document.getElementById('btnCetakLaporan');
    if (btnCetak) {
        const printParams = new URLSearchParams();
        if (q) printParams.set('q', q);
        if (tanggal) printParams.set('tanggal', tanggal);
        if (pertemuan) printParams.set('pertemuan', pertemuan);
        if (status) printParams.set('status', status);
        if (sort) printParams.set('sort', sort);
        if (mode === 'hari_ini' && !tanggal) printParams.set('mode', 'hari_ini');
        const qs = printParams.toString();
        btnCetak.href = qs ? `export.php?${qs}` : 'export.php';
    }

    try {
        const res = await fetch(`${API_URL}?${params.toString()}`, {
            headers: { 'Accept': 'application/json' }
        });
        const json = await res.json();
        if (!res.ok || !json.success) {
            throw new Error(json.message || 'Gagal memuat data presensi.');
        }

        errorPanel?.classList.add('hidden');

        if (json.today) window.todayDate = json.today;
        if (json.next_pertemuan) window.nextPertemuan = Number(json.next_pertemuan);
        window.presensiData = json.data || [];
        window.rekapData = json.rekap || [];
        window.studentsData = json.students || [];

        perbaruiDropdownMahasiswa(window.studentsData);
        renderTabelPresensi(window.presensiData);
        renderTabelRekap(window.rekapData);
        perbaruiStatistikHero(window.presensiData, window.rekapData);

        if (typeof window.sinkronNotifHeader === 'function') {
            window.sinkronNotifHeader(json.notifications || [], json.warnings || []);
        }
    } catch (err) {
        if (errorMsg) errorMsg.textContent = err.message || 'Gagal memuat data presensi dari server.';
        errorPanel?.classList.remove('hidden');
        throw err;
    } finally {
        loadingBar?.classList.add('hidden');
    }
}

function isiOtomatisMahasiswa(nim) {
    const select = document.getElementById('selectMahasiswaTerdaftar');
    if (!nim) return;
    const opt = select?.options[select.selectedIndex];
    inputMahasiswaId.value = nim;
    inputNamaMahasiswa.value = opt?.dataset?.nama || '';
}

function bukaModalTambah() {
    modalJudul.textContent = 'Tambah Data Presensi';
    modalError.classList.add('hidden');
    modalError.textContent = '';
    document.getElementById('wrapMahasiswaTerdaftar')?.classList.remove('hidden');
    const sel = document.getElementById('selectMahasiswaTerdaftar');
    if (sel) sel.value = '';

    inputId.value = '';
    inputMahasiswaId.value = '';
    inputNamaMahasiswa.value = '';
    inputTanggalPresensi.value = window.todayDate || new Date().toISOString().split('T')[0];
    inputPertemuanKe.value = String(window.nextPertemuan || 1);
    inputStatus.value = 'Hadir';
    inputKeterangan.value = '';
    const berkasEl = document.getElementById('inputBerkas');
    if (berkasEl) berkasEl.value = '';

    modal.classList.remove('hidden');
    modal.classList.add('flex');
    inputMahasiswaId.focus();
}

function bukaModalEdit(data) {
    modalJudul.textContent = 'Edit Data Presensi';
    modalError.classList.add('hidden');
    modalError.textContent = '';
    document.getElementById('wrapMahasiswaTerdaftar')?.classList.add('hidden');

    inputId.value = data.id;
    inputMahasiswaId.value = data.mahasiswa_id;
    inputNamaMahasiswa.value = data.nama_mahasiswa;
    inputTanggalPresensi.value = data.tanggal_presensi;
    inputPertemuanKe.value = data.pertemuan_ke ?? 1;
    inputStatus.value = data.status ?? 'Hadir';
    inputKeterangan.value = data.keterangan ?? '';
    const berkasEl = document.getElementById('inputBerkas');
    if (berkasEl) berkasEl.value = '';

    modal.classList.remove('hidden');
    modal.classList.add('flex');
    inputStatus.focus();
}

function bukaModalAbsenCepat() {
    const modalBatch = document.getElementById('modalAbsenCepat');
    const errEl = document.getElementById('absenCepatError');
    const tbody = document.getElementById('batchStudentsBody');
    const tanggalEl = document.getElementById('batchTanggal');
    const pertemuanEl = document.getElementById('batchPertemuan');

    if (errEl) {
        errEl.classList.add('hidden');
        errEl.textContent = '';
    }
    if (tanggalEl) tanggalEl.value = window.todayDate || new Date().toISOString().split('T')[0];
    if (pertemuanEl) pertemuanEl.value = String(window.nextPertemuan || 1);

    const students = window.studentsData || [];
    if (tbody) {
        if (!students.length) {
            tbody.innerHTML = '<tr><td colspan="5" class="px-4 py-8 text-center u-ink-3 text-xs">Belum ada mahasiswa terdaftar. Tambahkan minimal satu mahasiswa terlebih dahulu lewat tombol Tambah Data.</td></tr>';
        } else {
            tbody.innerHTML = students.map((st, i) => `
                <tr class="batch-row u-row-hover" data-nim="${Number(st.mahasiswa_id)}" data-nama="${escapeHtml(st.nama_mahasiswa)}">
                    <td class="px-3 py-2.5 text-center">
                        <input type="checkbox" class="batch-check w-4 h-4 rounded accent-[#1c6b10]" aria-label="Pilih ${escapeHtml(st.nama_mahasiswa)}" checked>
                    </td>
                    <td class="px-3 py-2.5 u-ink-2 font-mono-num text-xs">${Number(st.mahasiswa_id)}</td>
                    <td class="px-3 py-2.5 font-semibold u-ink-1">${escapeHtml(st.nama_mahasiswa)}</td>
                    <td class="px-3 py-2.5">
                        <label for="batchSt_${i}" class="sr-only">Status ${escapeHtml(st.nama_mahasiswa)}</label>
                        <select id="batchSt_${i}" class="batch-status w-full min-h-[36px] u-input rounded-lg px-2 py-1 text-xs">
                            <option value="Hadir" selected>Hadir</option>
                            <option value="Izin">Izin</option>
                            <option value="Sakit">Sakit</option>
                            <option value="Alpa">Alpa</option>
                        </select>
                    </td>
                    <td class="px-3 py-2.5">
                        <label for="batchKet_${i}" class="sr-only">Keterangan ${escapeHtml(st.nama_mahasiswa)}</label>
                        <input type="text" id="batchKet_${i}" class="batch-ket w-full min-h-[36px] u-input rounded-lg px-2.5 py-1 text-xs" placeholder="Catatan opsional">
                    </td>
                </tr>
            `).join('');
        }
    }

    const checkAll = document.getElementById('batchCheckAll');
    if (checkAll) checkAll.checked = true;
    modalBatch?.classList.remove('hidden');
    modalBatch?.classList.add('flex');
    pertemuanEl?.focus();
}

function tutupModalAbsenCepat() {
    const modalBatch = document.getElementById('modalAbsenCepat');
    modalBatch?.classList.add('hidden');
    modalBatch?.classList.remove('flex');
}

function toggleCheckAllBatch(checked) {
    document.querySelectorAll('.batch-check').forEach(cb => { cb.checked = checked; });
}

function setSemuaStatusBatch(status) {
    document.querySelectorAll('.batch-status').forEach(sel => { sel.value = status; });
}

async function simpanAbsenCepat() {
    const errEl = document.getElementById('absenCepatError');
    const btn = document.getElementById('btnSimpanBatch');
    const tanggal = document.getElementById('batchTanggal')?.value || '';
    const pertemuan = Number(document.getElementById('batchPertemuan')?.value || 1);

    const items = [];
    document.querySelectorAll('#batchStudentsBody .batch-row').forEach(row => {
        const checked = row.querySelector('.batch-check')?.checked;
        if (!checked) return;
        items.push({
            mahasiswa_id: row.dataset.nim,
            nama_mahasiswa: row.dataset.nama,
            status: row.querySelector('.batch-status')?.value || 'Hadir',
            keterangan: row.querySelector('.batch-ket')?.value?.trim() || '',
        });
    });

    if (errEl) {
        errEl.classList.add('hidden');
        errEl.textContent = '';
    }

    if (btn) {
        btn.disabled = true;
        btn.textContent = 'Menyimpan...';
    }

    try {
        const res = await fetch(API_URL, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                action: 'batch_create',
                tanggal_presensi: tanggal,
                pertemuan_ke: pertemuan,
                items: items
            })
        });
        const json = await res.json();
        if (!res.ok || !json.success) {
            throw new Error(json.message || 'Gagal menyimpan absen cepat.');
        }

        tutupModalAbsenCepat();
        await muatDataPresensi();
        tampilkanNotifikasi(json.message, 'success');
    } catch (err) {
        if (errEl) {
            errEl.textContent = err.message;
            errEl.classList.remove('hidden');
        }
    } finally {
        if (btn) {
            btn.disabled = false;
            btn.textContent = 'Simpan Absen Cepat';
        }
    }
}

function bukaModalEditById(id) {
    const row = (window.presensiData || []).find(item => Number(item.id) === Number(id));
    if (row) bukaModalEdit(row);
}

function tutupModal() {
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

function konfirmasiHapus(id, nama) {
    hapusTargetId = id;
    hapusNamaTarget.textContent = nama || 'mahasiswa ini';
    modalHapus.classList.remove('hidden');
    modalHapus.classList.add('flex');
    btnKonfirmasiHapus?.focus();
}

function tutupModalHapus() {
    hapusTargetId = null;
    modalHapus.classList.add('hidden');
    modalHapus.classList.remove('flex');
}

formPresensi.addEventListener('submit', async function (e) {
    const berkasInput = document.getElementById('inputBerkas');
    if (berkasInput && berkasInput.files && berkasInput.files.length > 0) {
        btnSimpanPresensi.disabled = true;
        btnSimpanPresensi.textContent = 'Mengunggah...';
        return;
    }

    e.preventDefault();
    modalError.classList.add('hidden');
    modalError.textContent = '';

    const id = inputId.value.trim();
    const payload = {
        action: id !== '' ? 'update' : 'create',
        id: id,
        mahasiswa_id: inputMahasiswaId.value.trim(),
        nama_mahasiswa: inputNamaMahasiswa.value.trim(),
        tanggal_presensi: inputTanggalPresensi.value,
        pertemuan_ke: Number(inputPertemuanKe.value),
        status: inputStatus.value,
        keterangan: inputKeterangan.value.trim()
    };

    btnSimpanPresensi.disabled = true;
    btnSimpanPresensi.textContent = 'Menyimpan...';

    try {
        const res = await fetch(API_URL, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify(payload)
        });
        const json = await res.json();
        if (!res.ok || !json.success) {
            throw new Error(json.message || 'Gagal menyimpan data presensi.');
        }

        tutupModal();
        await muatDataPresensi();
        tampilkanNotifikasi(json.message, 'success');
    } catch (err) {
        modalError.textContent = err.message;
        modalError.classList.remove('hidden');
    } finally {
        btnSimpanPresensi.disabled = false;
        btnSimpanPresensi.textContent = 'Simpan Data';
    }
});

async function eksekusiHapus() {
    if (!hapusTargetId) return;

    btnKonfirmasiHapus.disabled = true;
    btnKonfirmasiHapus.textContent = 'Menghapus...';

    try {
        const res = await fetch(API_URL, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                action: 'delete',
                id: hapusTargetId
            })
        });
        const json = await res.json();
        if (!res.ok || !json.success) {
            throw new Error(json.message || 'Gagal menghapus data presensi.');
        }

        tutupModalHapus();
        await muatDataPresensi();
        tampilkanNotifikasi(json.message, 'success');
    } catch (err) {
        tutupModalHapus();
        tampilkanNotifikasi(err.message, 'error');
    } finally {
        btnKonfirmasiHapus.disabled = false;
        btnKonfirmasiHapus.textContent = 'Ya, Hapus';
    }
}

let searchTimer = null;
filterSearch.addEventListener('input', function () {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
        muatDataPresensi().catch(err => tampilkanNotifikasi(err.message, 'error'));
    }, 250);
});

filterStatus.addEventListener('change', function () {
    muatDataPresensi().catch(err => tampilkanNotifikasi(err.message, 'error'));
});

filterTanggal?.addEventListener('change', function () {
    if (window.currentMode === 'hari_ini' && filterTanggal.value !== window.todayDate) {
        window.currentMode = 'riwayat';
        if (typeof setActiveSidebarMode === 'function') setActiveSidebarMode('riwayat');
        const judulEl = document.getElementById('judulTabelMode');
        if (judulEl) judulEl.textContent = 'Riwayat & Arsip Presensi Perkuliahan';
    }
    muatDataPresensi().catch(err => tampilkanNotifikasi(err.message, 'error'));
});

filterPertemuan?.addEventListener('change', function () {
    muatDataPresensi().catch(err => tampilkanNotifikasi(err.message, 'error'));
});

filterSort.addEventListener('change', function () {
    perbaruiIkonUrutan();
    muatDataPresensi().catch(err => tampilkanNotifikasi(err.message, 'error'));
});

if (typeof setActiveSidebarMode === 'function') {
    setActiveSidebarMode(window.currentMode);
}
</script>

<?php
include 'includes/footer.php';
?>

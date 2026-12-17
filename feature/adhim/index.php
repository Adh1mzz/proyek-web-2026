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

            // "Tandai dibaca" semua: peringatan kehadiran < 75% juga ditandai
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

            if ($id !== '') {
                // UPDATE data
                $stmt = $db->prepare("UPDATE presensi_perkuliahan SET mahasiswa_id = :mahasiswa_id, nama_mahasiswa = :nama_mahasiswa, tanggal_presensi = :tanggal_presensi, pertemuan_ke = :pertemuan_ke, status = :status, keterangan = :keterangan WHERE id = :id");
                $stmt->execute([
                    ':mahasiswa_id'     => (int) $mahasiswa_id,
                    ':nama_mahasiswa'   => $nama_mahasiswa,
                    ':tanggal_presensi' => $tanggal_presensi,
                    ':pertemuan_ke'     => $pertemuan_ke,
                    ':status'           => $status,
                    ':keterangan'       => $keterangan !== '' ? $keterangan : null,
                    ':id'               => (int) $id
                ]);
                if (!empty($_SESSION['notif_dibaca_ids'])) {
                    $_SESSION['notif_dibaca_ids'] = array_values(array_diff($_SESSION['notif_dibaca_ids'], [(int) $id]));
                }
                $_SESSION['success'] = "Data presensi berhasil diperbarui.";
            } else {
                // INSERT data baru
                $stmt = $db->prepare("INSERT INTO presensi_perkuliahan (mahasiswa_id, nama_mahasiswa, tanggal_presensi, pertemuan_ke, status, keterangan) VALUES (:mahasiswa_id, :nama_mahasiswa, :tanggal_presensi, :pertemuan_ke, :status, :keterangan)");
                $stmt->execute([
                    ':mahasiswa_id'     => (int) $mahasiswa_id,
                    ':nama_mahasiswa'   => $nama_mahasiswa,
                    ':tanggal_presensi' => $tanggal_presensi,
                    ':pertemuan_ke'     => $pertemuan_ke,
                    ':status'           => $status,
                    ':keterangan'       => $keterangan !== '' ? $keterangan : null
                ]);
                $_SESSION['success'] = "Data presensi berhasil ditambahkan.";
            }
        }
        // REDIRECT ke GET agar tidak muncul Confirm Form Resubmission saat F5
        $halaman_saat_ini = basename($_SERVER['PHP_SELF']);
        header("Location: " . $halaman_saat_ini);
        exit;
    } catch (Throwable $e) {
        $error = "Gagal memproses data: " . $e->getMessage();
    }
}

// Ambil notifikasi presensi yang perlu ditindaklanjuti (Alpa, Sakit, Izin) & peringatan kehadiran < 75%
$notif_list    = [];
$warnings_list = [];
$rekap_list    = [];
$students_list = [];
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
            $warnings_list[] = $rowRekap;
        }
        $students_list[] = [
            'mahasiswa_id'   => (int) $r['mahasiswa_id'],
            'nama_mahasiswa' => $r['nama_mahasiswa'],
        ];
    }

    $warnings_list = peringatanBelumDibaca($rekap_list);

    $maxPertemuan   = (int) ($db->query('SELECT COALESCE(MAX(pertemuan_ke), 0) FROM presensi_perkuliahan')->fetchColumn() ?: 0);
    $next_pertemuan = max(min($maxPertemuan + 1, 16), 1);
} catch (PDOException $e) {
    // Abaikan jika gagal mengambil notifikasi header
}

include 'includes/header.php';
?>

<!-- Ambil data tabel presensi_perkuliahan  -->
<?php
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
?>
<!-- Isi Content Halaman -->

<!-- Notifikasi -->
<div id="jsNotifContainer"></div>
<?php if ($success): ?>
    <div id="alertNotifSuccess" class="notif-alert relative overflow-hidden flex items-center justify-between bg-green-50 border border-green-200 text-green-800 px-4 py-3 rounded-lg mb-4 text-sm shadow-sm transition-all duration-300 ease-out opacity-0 -translate-y-2">
        <div class="flex items-center gap-2.5">
            <i data-lucide="circle-check" class="w-5 h-5 text-green-600 shrink-0"></i>
            <span><?= htmlspecialchars($success); ?></span>
        </div>
        <button type="button" onclick="tutupNotifikasi(this.parentElement)" class="text-green-600 hover:text-green-900 font-bold text-lg leading-none ml-4">&times;</button>
        <div class="notif-progress absolute bottom-0 left-0 h-0.5 bg-green-500/60 w-full transition-all duration-[5000ms] ease-linear"></div>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div id="alertNotifError" class="notif-alert relative overflow-hidden flex items-center justify-between bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-lg mb-4 text-sm shadow-sm transition-all duration-300 ease-out opacity-0 -translate-y-2">
        <div class="flex items-center gap-2.5">
            <i data-lucide="circle-alert" class="w-5 h-5 text-red-600 shrink-0"></i>
            <span><?= htmlspecialchars($error); ?></span>
        </div>
        <button type="button" onclick="tutupNotifikasi(this.parentElement)" class="text-red-600 hover:text-red-900 font-bold text-lg leading-none ml-4">&times;</button>
        <div class="notif-progress absolute bottom-0 left-0 h-0.5 bg-red-500/60 w-full transition-all duration-[5000ms] ease-linear"></div>
    </div>
<?php endif; ?>

<!-- Banner Selamat Datang -->
<div class="relative overflow-hidden rounded-2xl bg-gradient-to-r from-teal-700 via-teal-500 to-emerald-400 text-white px-7 py-6 mb-6 shadow-sm">
    <div class="pointer-events-none absolute -right-10 -top-12 w-48 h-48 rounded-full bg-white/15"></div>
    <div class="pointer-events-none absolute right-24 -bottom-16 w-36 h-36 rounded-full bg-white/10"></div>
    <div class="relative z-10">
        <h1 class="text-2xl font-bold tracking-tight">Selamat Datang, <?= htmlspecialchars($profil['nama']) ?>!</h1>
        <p class="text-sm text-teal-50 mt-1">Kelola Data Presensi Perkuliahan Mahasiswa UNIM dengan mudah melalui sistem ini.</p>
    </div>
</div>

<!-- Card Tabel Data Presensi -->
<div class="bg-white shadow-md rounded-xl border border-gray-100 overflow-hidden">
    <div class="px-6 py-4 border-b border-gray-100 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 id="judulTabelMode" class="text-base font-bold text-slate-800">
                <?= $initialMode === 'hari_ini' ? 'Presensi Perkuliahan Hari Ini (' . htmlspecialchars($todayDate) . ')' : ($initialMode === 'rekap' ? 'Rekapitulasi & Persentase Kehadiran Mahasiswa' : 'Riwayat & Arsip Presensi Perkuliahan') ?>
            </h2>
            <p id="totalDataText" class="text-xs text-slate-500 mt-0.5">
                Total <?= $initialMode === 'rekap' ? count($rekap_list) . ' mahasiswa direkap' : count($list_data) . ' data presensi tercatat' ?>
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <button type="button" onclick="bukaModalAbsenCepat()"
                    class="bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold py-2 px-4 rounded-lg shadow-sm transition inline-flex items-center gap-2">
                <i data-lucide="square-check-big" class="w-4 h-4"></i>
                Absen Cepat
            </button>
            <a href="includes/print.php?sort=nama_asc<?= $initialMode === 'hari_ini' ? '&tanggal=' . urlencode($todayDate) : '' ?>" id="btnCetakLaporan"
               class="bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold py-2 px-4 rounded-lg shadow-sm transition inline-flex items-center gap-2">
                <i data-lucide="printer" class="w-4 h-4"></i>
                Cetak Laporan
            </a>
            <button type="button" onclick="bukaModalTambah()"
                    class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold py-2 px-4 rounded-lg shadow-sm transition inline-flex items-center gap-2">
                <i data-lucide="plus" class="w-4 h-4"></i>
                Tambah Data
            </button>
        </div>
    </div>

    <!-- Filter & Pencarian (Read via JS Fetch) -->
    <div class="px-6 py-3 bg-slate-50/70 border-b border-gray-100 flex flex-wrap items-center gap-3">
        <div class="relative flex-1 min-w-[200px]">
            <input type="text" id="filterSearch" placeholder="Cari nama mahasiswa, NIM, atau keterangan..."
                class="w-full bg-white border border-gray-200 rounded-lg pl-9 pr-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500">
            <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
        </div>
        <input type="date" id="filterTanggal" value="<?= $initialMode === 'hari_ini' ? htmlspecialchars($todayDate) : '' ?>"
            title="Filter Tanggal Presensi"
            class="<?= $initialMode === 'rekap' ? 'hidden' : '' ?> bg-white border border-gray-200 rounded-lg px-3 py-1.5 text-sm text-slate-700 focus:outline-none focus:ring-2 focus:ring-teal-500">
        <select id="filterPertemuan"
            class="<?= $initialMode === 'rekap' ? 'hidden' : '' ?> bg-white border border-gray-200 rounded-lg px-3 py-1.5 text-sm text-slate-700 focus:outline-none focus:ring-2 focus:ring-teal-500">
            <option value="">Semua Pertemuan</option>
            <?php for ($p = 1; $p <= 16; $p++): ?>
                <option value="<?= $p ?>">Pertemuan <?= $p ?></option>
            <?php endfor; ?>
        </select>
        <select id="filterStatus"
            class="<?= $initialMode === 'rekap' ? 'hidden' : '' ?> bg-white border border-gray-200 rounded-lg px-3 py-1.5 text-sm text-slate-700 focus:outline-none focus:ring-2 focus:ring-teal-500">
            <option value="">Semua Status</option>
            <option value="Hadir">Hadir</option>
            <option value="Izin">Izin</option>
            <option value="Sakit">Sakit</option>
            <option value="Alpa">Alpa</option>
        </select>
        <select id="filterSort"
            class="<?= $initialMode === 'rekap' ? 'hidden' : '' ?> bg-white border border-gray-200 rounded-lg px-3 py-1.5 text-sm text-slate-700 focus:outline-none focus:ring-2 focus:ring-teal-500">
            <option value="nama_asc" selected>Urutkan: Nama (A–Z)</option>
            <option value="nama_desc">Urutkan: Nama (Z–A)</option>
            <option value="nim_asc">Urutkan: NIM (Terkecil)</option>
            <option value="nim_desc">Urutkan: NIM (Terbesar)</option>
            <option value="tanggal_desc">Urutkan: Tanggal Terbaru</option>
            <option value="tanggal_asc">Urutkan: Tanggal Terlama</option>
            <option value="pertemuan_asc">Urutkan: Pertemuan (1–16)</option>
            <option value="pertemuan_desc">Urutkan: Pertemuan (16–1)</option>
            <option value="terbaru">Urutkan: Input Terbaru</option>
        </select>
    </div>

    <!-- Tabel Data Presensi Harian / Riwayat -->
    <div id="panelTabelPresensi" class="<?= $initialMode === 'rekap' ? 'hidden' : '' ?> overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead class="bg-slate-50 border-b border-gray-200 text-slate-600 text-xs uppercase tracking-wider">
                <tr>
                    <th class="px-5 py-3">No</th>
                    <th class="px-5 py-3 cursor-pointer select-none hover:text-teal-700 transition-colors" onclick="urutkanKolom('nama')">
                        <span class="inline-flex items-center gap-1">Nama <span id="sortIconNama" class="text-teal-600 font-bold">↑</span></span>
                    </th>
                    <th class="px-5 py-3 cursor-pointer select-none hover:text-teal-700 transition-colors" onclick="urutkanKolom('nim')">
                        <span class="inline-flex items-center gap-1">NIM <span id="sortIconNim" class="text-slate-400">↕</span></span>
                    </th>
                    <th class="px-5 py-3 cursor-pointer select-none hover:text-teal-700 transition-colors" onclick="urutkanKolom('tanggal')">
                        <span class="inline-flex items-center gap-1">Tanggal Presensi <span id="sortIconTanggal" class="text-slate-400">↕</span></span>
                    </th>
                    <th class="px-5 py-3 cursor-pointer select-none hover:text-teal-700 transition-colors" onclick="urutkanKolom('pertemuan')">
                        <span class="inline-flex items-center gap-1">Pertemuan <span id="sortIconPertemuan" class="text-slate-400">↕</span></span>
                    </th>
                    <th class="px-5 py-3">Status</th>
                    <th class="px-5 py-3">Keterangan</th>
                    <th class="px-5 py-3">Aksi</th>
                </tr>
            </thead>
            <tbody id="tabelPresensiBody" class="divide-y divide-gray-200 text-sm text-gray-700">
                <?php
                if(!empty($list_data)):
                    $no = 1;
                    foreach($list_data as $row):
                        $statusClass = match ($row['status']) {
                            'Hadir' => 'bg-emerald-100 text-emerald-700',
                            'Izin'  => 'bg-blue-100 text-blue-700',
                            'Sakit' => 'bg-amber-100 text-amber-700',
                            default => 'bg-red-100 text-red-700',
                        };
                ?>
                <tr class="hover:bg-slate-50/80 transition-colors">
                    <td class="px-5 py-3 text-slate-500"><?=$no++?></td>
                    <td class="px-5 py-3 font-medium text-slate-800"><?=htmlspecialchars($row['nama_mahasiswa'])?></td>
                    <td class="px-5 py-3"><?=htmlspecialchars((string) $row['mahasiswa_id'])?></td>
                    <td class="px-5 py-3"><?=htmlspecialchars($row['tanggal_presensi'])?></td>
                    <td class="px-5 py-3">Pertemuan <?=htmlspecialchars((string) $row['pertemuan_ke'])?></td>
                    <td class="px-5 py-3">
                        <span class="inline-block px-2.5 py-0.5 rounded-full text-xs font-semibold <?= $statusClass ?>">
                            <?=htmlspecialchars($row['status'])?>
                        </span>
                    </td>
                    <td class="px-5 py-3 text-slate-600"><?=htmlspecialchars($row['keterangan'] ?? '-')?></td>
                    <td class="px-5 py-3 whitespace-nowrap">
                        <button type="button"
                            onclick="bukaModalEditById(<?= (int) $row['id'] ?>)"
                            class="text-blue-600 hover:underline font-medium">
                            <i data-lucide="pencil" class="w-3.5 h-3.5 inline"></i> Edit
                        </button>
                        <button type="button"
                            onclick="konfirmasiHapus(<?= (int) $row['id'] ?>, <?= htmlspecialchars(json_encode($row['nama_mahasiswa']), ENT_QUOTES, 'UTF-8') ?>)"
                            class="text-red-600 hover:text-red-800 hover:underline font-medium ml-3">
                            <i data-lucide="trash-2" class="w-3.5 h-3.5 inline"></i> Delete
                        </button>
                    </td>
                </tr>
                <?php endforeach;?>
                <?php else: ?>
                <tr>
                    <td colspan="8" class="px-5 py-8 text-center text-gray-500">
                        <?= $initialMode === 'hari_ini' ? 'Belum ada presensi dicatat hari ini. Klik "Absen Cepat" untuk mengisi daftar mahasiswa secara otomatis.' : 'Tidak ada data presensi.' ?>
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Tabel Rekapitulasi Kehadiran (< 75% Warning) -->
    <div id="panelTabelRekap" class="<?= $initialMode === 'rekap' ? '' : 'hidden' ?> overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead class="bg-slate-50 border-b border-gray-200 text-slate-600 text-xs uppercase tracking-wider">
                <tr>
                    <th class="px-5 py-3">No</th>
                    <th class="px-5 py-3">Nama Mahasiswa</th>
                    <th class="px-5 py-3">NIM</th>
                    <th class="px-5 py-3 text-center">Pertemuan</th>
                    <th class="px-5 py-3 text-center">Hadir</th>
                    <th class="px-5 py-3 text-center">Izin</th>
                    <th class="px-5 py-3 text-center">Sakit</th>
                    <th class="px-5 py-3 text-center">Alpa</th>
                    <th class="px-5 py-3 text-center">Persentase</th>
                    <th class="px-5 py-3">Syarat UAS</th>
                </tr>
            </thead>
            <tbody id="tabelRekapBody" class="divide-y divide-gray-200 text-sm text-gray-700">
                <?php if (!empty($rekap_list)): ?>
                    <?php $no = 1; foreach ($rekap_list as $r): ?>
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="px-5 py-3 text-slate-500"><?= $no++ ?></td>
                            <td class="px-5 py-3 font-medium text-slate-800"><?= htmlspecialchars($r['nama_mahasiswa']) ?></td>
                            <td class="px-5 py-3"><?= htmlspecialchars((string) $r['mahasiswa_id']) ?></td>
                            <td class="px-5 py-3 text-center"><?= (int) $r['total_pertemuan'] ?></td>
                            <td class="px-5 py-3 text-center font-semibold text-emerald-700"><?= (int) $r['total_hadir'] ?></td>
                            <td class="px-5 py-3 text-center text-blue-700"><?= (int) $r['total_izin'] ?></td>
                            <td class="px-5 py-3 text-center text-amber-700"><?= (int) $r['total_sakit'] ?></td>
                            <td class="px-5 py-3 text-center text-red-700"><?= (int) $r['total_alpa'] ?></td>
                            <td class="px-5 py-3 text-center font-bold <?= $r['warning_uas'] ? 'text-red-600' : 'text-emerald-700' ?>">
                                <?= htmlspecialchars((string) $r['persentase']) ?>%
                            </td>
                            <td class="px-5 py-3">
                                <?php if ($r['warning_uas']): ?>
                                    <span class="inline-block px-2.5 py-0.5 rounded-full text-xs font-semibold bg-red-100 text-red-700">
                                        Peringatan (&lt; 75%)
                                    </span>
                                <?php else: ?>
                                    <span class="inline-block px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-700">
                                        Memenuhi (&ge; 75%)
                                    </span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="10" class="px-5 py-8 text-center text-gray-500">Belum ada data rekapitulasi kehadiran.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- MODAL TAMBAH / EDIT DATA (POST VIA JS) -->
<div id="modalForm" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50">
    <div class="bg-white rounded-xl shadow-lg w-full max-w-md p-6">
        <div class="flex justify-between items-center border-b pb-3 mb-4">
            <h2 id="modalJudul" class="text-lg font-bold text-gray-800">Tambah Data Presensi</h2>
            <button type="button" onclick="tutupModal()" class="text-gray-400 hover:text-gray-700 text-xl">&times;</button>
        </div>

        <div id="modalError" class="hidden bg-red-50 border border-red-200 text-red-700 text-xs rounded-lg px-3 py-2 mb-3"></div>

        <form id="formPresensi" class="space-y-4">
            <!-- Kosong = Tambah, Berisi ID = Edit -->
            <input type="hidden" name="id" id="inputId">

            <div id="wrapMahasiswaTerdaftar">
                <label class="block text-sm font-medium text-gray-700 mb-1">Pilih Mahasiswa Terdaftar (Opsional)</label>
                <select id="selectMahasiswaTerdaftar" onchange="isiOtomatisMahasiswa(this.value)"
                    class="w-full border rounded-lg px-3 py-2 text-sm bg-slate-50 focus:outline-none focus:ring-2 focus:ring-teal-500">
                    <option value="">-- Ketik manual atau pilih dari daftar --</option>
                    <?php foreach ($students_list as $st): ?>
                        <option value="<?= (int) $st['mahasiswa_id'] ?>" data-nama="<?= htmlspecialchars($st['nama_mahasiswa']) ?>">
                            <?= htmlspecialchars($st['nama_mahasiswa']) ?> (<?= (int) $st['mahasiswa_id'] ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">NIM</label>
                <input type="number" name="mahasiswa_id" id="inputMahasiswaId" min="1" required
                    class="w-full border rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Nama Mahasiswa</label>
                <input type="text" name="nama_mahasiswa" id="inputNamaMahasiswa" maxlength="100" required
                    class="w-full border rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Tanggal Presensi</label>
                    <input type="date" name="tanggal_presensi" id="inputTanggalPresensi" required
                        class="w-full border rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Pertemuan Ke</label>
                    <input type="number" name="pertemuan_ke" id="inputPertemuanKe" min="1" max="16" value="1" required
                        class="w-full border rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                <select name="status" id="inputStatus" required
                    class="w-full border rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="Hadir">Hadir</option>
                    <option value="Izin">Izin</option>
                    <option value="Sakit">Sakit</option>
                    <option value="Alpa">Alpa</option>
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Keterangan</label>
                <textarea name="keterangan" id="inputKeterangan" rows="2" maxlength="255"
                    class="w-full border rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t">
                <button type="button" onclick="tutupModal()"
                    class="px-4 py-2 text-sm rounded-lg border text-gray-600 hover:bg-gray-100">
                    Batal
                </button>
                <button type="submit" id="btnSimpanPresensi"
                    class="px-4 py-2 text-sm rounded-lg bg-blue-600 text-white hover:bg-blue-700 disabled:opacity-60">
                    Simpan
                </button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL ABSEN CEPAT MASSAL (SALIN NAMA + NIM OTOMATIS) -->
<div id="modalAbsenCepat" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50 p-4">
    <div class="bg-white rounded-xl shadow-lg w-full max-w-3xl p-6 max-h-[90vh] flex flex-col">
        <div class="flex justify-between items-center border-b pb-3 mb-4">
            <div>
                <h2 class="text-lg font-bold text-gray-800">Absen Cepat Mahasiswa</h2>
                <p class="text-xs text-slate-500">Nama &amp; NIM terisi otomatis dari daftar kelas, tinggal pilih pertemuan, status, dan keterangan.</p>
            </div>
            <button type="button" onclick="tutupModalAbsenCepat()" class="text-gray-400 hover:text-gray-700 text-xl">&times;</button>
        </div>

        <div id="absenCepatError" class="hidden bg-red-50 border border-red-200 text-red-700 text-xs rounded-lg px-3 py-2 mb-3"></div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-4">
            <div>
                <label class="block text-xs font-medium text-gray-700 mb-1">Tanggal Presensi</label>
                <input type="date" id="batchTanggal" value="<?= htmlspecialchars($todayDate) ?>" required
                    class="w-full border rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500">
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-700 mb-1">Pertemuan Ke</label>
                <input type="number" id="batchPertemuan" min="1" max="16" value="<?= (int) $next_pertemuan ?>" required
                    class="w-full border rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500">
            </div>
            <div class="flex items-end gap-2">
                <button type="button" onclick="setSemuaStatusBatch('Hadir')"
                    class="w-full px-3 py-2 text-xs font-semibold rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100 transition">
                    Set Semua Hadir
                </button>
            </div>
        </div>

        <div class="overflow-y-auto border border-gray-200 rounded-lg flex-1">
            <table class="w-full text-left border-collapse text-sm">
                <thead class="bg-slate-50 border-b border-gray-200 text-xs uppercase text-slate-600 sticky top-0">
                    <tr>
                        <th class="px-3 py-2.5 w-10 text-center">
                            <input type="checkbox" id="batchCheckAll" checked onchange="toggleCheckAllBatch(this.checked)" class="rounded text-teal-600">
                        </th>
                        <th class="px-3 py-2.5">NIM</th>
                        <th class="px-3 py-2.5">Nama Mahasiswa</th>
                        <th class="px-3 py-2.5 w-32">Status</th>
                        <th class="px-3 py-2.5">Keterangan</th>
                    </tr>
                </thead>
                <tbody id="batchStudentsBody" class="divide-y divide-gray-100"></tbody>
            </table>
        </div>

        <div class="flex justify-end gap-2 pt-4 mt-4 border-t">
            <button type="button" onclick="tutupModalAbsenCepat()"
                class="px-4 py-2 text-sm rounded-lg border text-gray-600 hover:bg-gray-100">
                Batal
            </button>
            <button type="button" id="btnSimpanBatch" onclick="simpanAbsenCepat()"
                class="px-4 py-2 text-sm rounded-lg bg-teal-600 text-white hover:bg-teal-700 disabled:opacity-60 font-semibold">
                Simpan Absen Cepat
            </button>
        </div>
    </div>
</div>

<!-- MODAL KONFIRMASI HAPUS (POST VIA JS) -->
<div id="modalHapus" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50">
    <div class="bg-white rounded-xl shadow-lg w-full max-w-sm p-6">
        <h3 class="text-lg font-bold text-slate-800 mb-2">Hapus Data Presensi</h3>
        <p class="text-sm text-slate-600 mb-5">
            Yakin ingin menghapus data presensi milik <strong id="hapusNamaTarget" class="text-slate-800"></strong>?
        </p>
        <div class="flex justify-end gap-2">
            <button type="button" onclick="tutupModalHapus()"
                class="px-4 py-2 text-sm rounded-lg border text-gray-600 hover:bg-gray-100">
                Batal
            </button>
            <button type="button" id="btnKonfirmasiHapus" onclick="eksekusiHapus()"
                class="px-4 py-2 text-sm rounded-lg bg-red-600 text-white hover:bg-red-700 disabled:opacity-60">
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
    setTimeout(() => {
        el.remove();
    }, 300);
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
    const boxClass = isSuccess
        ? 'bg-green-50 border-green-200 text-green-800'
        : 'bg-red-50 border-red-200 text-red-800';
    const iconColor = isSuccess ? 'text-green-600' : 'text-red-600';
    const closeColor = isSuccess ? 'text-green-600 hover:text-green-900' : 'text-red-600 hover:text-red-900';
    const barColor = isSuccess ? 'bg-green-500/60' : 'bg-red-500/60';

    document.getElementById('alertNotifSuccess')?.remove();
    document.getElementById('alertNotifError')?.remove();

    container.innerHTML = `
        <div class="notif-alert relative overflow-hidden flex items-center justify-between border px-4 py-3 rounded-lg mb-4 text-sm shadow-sm transition-all duration-300 ease-out opacity-0 -translate-y-2 ${boxClass}">
            <div class="flex items-center gap-2.5">
                <i data-lucide="${isSuccess ? 'circle-check' : 'circle-alert'}" class="w-5 h-5 shrink-0 ${iconColor}"></i>
                <span>${escapeHtml(pesan)}</span>
            </div>
            <button type="button" onclick="tutupNotifikasi(this.parentElement)" class="font-bold text-lg leading-none ml-4 ${closeColor}">&times;</button>
            <div class="notif-progress absolute bottom-0 left-0 h-0.5 ${barColor} w-full transition-all duration-[5000ms] ease-linear"></div>
        </div>
    `;

    window.pasangIkon();
    jalankanAnimasiNotif(container.querySelector('.notif-alert'));
}

document.addEventListener('DOMContentLoaded', function () {
    const phpNotif = document.getElementById('alertNotifSuccess') || document.getElementById('alertNotifError');
    if (phpNotif) {
        jalankanAnimasiNotif(phpNotif);
    }
});

function renderTabelPresensi(rows) {
    const tbody = document.getElementById('tabelPresensiBody');
    const totalText = document.getElementById('totalDataText');
    if (totalText && window.currentMode !== 'rekap') {
        totalText.textContent = `Total ${rows.length} data presensi tercatat`;
    }
    if (!tbody) return;

    if (!rows.length) {
        const emptyMsg = window.currentMode === 'hari_ini'
            ? 'Belum ada presensi dicatat hari ini. Klik "Absen Cepat" untuk mengisi daftar mahasiswa secara otomatis.'
            : 'Tidak ada data presensi.';
        tbody.innerHTML = `
            <tr>
                <td colspan="8" class="px-5 py-8 text-center text-gray-500">${emptyMsg}</td>
            </tr>
        `;
        return;
    }

    tbody.innerHTML = rows.map(function (row, idx) {
        const statusClass = row.status === 'Hadir'
            ? 'bg-emerald-100 text-emerald-700'
            : (row.status === 'Izin'
                ? 'bg-blue-100 text-blue-700'
                : (row.status === 'Sakit' ? 'bg-amber-100 text-amber-700' : 'bg-red-100 text-red-700'));
        const rowId = Number(row.id);

        return `
            <tr class="hover:bg-slate-50/80 transition-colors">
                <td class="px-5 py-3 text-slate-500">${idx + 1}</td>
                <td class="px-5 py-3 font-medium text-slate-800">${escapeHtml(row.nama_mahasiswa)}</td>
                <td class="px-5 py-3">${escapeHtml(row.mahasiswa_id)}</td>
                <td class="px-5 py-3">${escapeHtml(row.tanggal_presensi)}</td>
                <td class="px-5 py-3">Pertemuan ${escapeHtml(row.pertemuan_ke)}</td>
                <td class="px-5 py-3">
                    <span class="inline-block px-2.5 py-0.5 rounded-full text-xs font-semibold ${statusClass}">
                        ${escapeHtml(row.status)}
                    </span>
                </td>
                <td class="px-5 py-3 text-slate-600">${escapeHtml(row.keterangan || '-')}</td>
                <td class="px-5 py-3 whitespace-nowrap">
                    <button type="button" onclick="bukaModalEditById(${rowId})" class="text-blue-600 hover:underline font-medium">
                        <i data-lucide="pencil" class="w-3.5 h-3.5 inline"></i> Edit
                    </button>
                    <button type="button" data-nama="${escapeHtml(row.nama_mahasiswa)}" onclick="konfirmasiHapus(${rowId}, this.dataset.nama)" class="text-red-600 hover:text-red-800 hover:underline font-medium ml-3">
                        <i data-lucide="trash-2" class="w-3.5 h-3.5 inline"></i> Delete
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
        el.className = 'text-slate-400';
    });

    const [kolom, arah] = sortVal.split('_');
    if (map[kolom]) {
        map[kolom].textContent = arah === 'asc' ? '↑' : '↓';
        map[kolom].className = 'text-teal-600 font-bold';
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
        tbody.innerHTML = `
            <tr>
                <td colspan="10" class="px-5 py-8 text-center text-gray-500">Belum ada data rekapitulasi kehadiran.</td>
            </tr>
        `;
        return;
    }

    tbody.innerHTML = rows.map(function (r, idx) {
        const pctClass = r.warning_uas ? 'text-red-600' : 'text-emerald-700';
        const badgeHtml = r.warning_uas
            ? '<span class="inline-block px-2.5 py-0.5 rounded-full text-xs font-semibold bg-red-100 text-red-700">Peringatan (&lt; 75%)</span>'
            : '<span class="inline-block px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-700">Memenuhi (&ge; 75%)</span>';

        return `
            <tr class="hover:bg-slate-50/80 transition-colors">
                <td class="px-5 py-3 text-slate-500">${idx + 1}</td>
                <td class="px-5 py-3 font-medium text-slate-800">${escapeHtml(r.nama_mahasiswa)}</td>
                <td class="px-5 py-3">${escapeHtml(r.mahasiswa_id)}</td>
                <td class="px-5 py-3 text-center">${Number(r.total_pertemuan)}</td>
                <td class="px-5 py-3 text-center font-semibold text-emerald-700">${Number(r.total_hadir)}</td>
                <td class="px-5 py-3 text-center text-blue-700">${Number(r.total_izin)}</td>
                <td class="px-5 py-3 text-center text-amber-700">${Number(r.total_sakit)}</td>
                <td class="px-5 py-3 text-center text-red-700">${Number(r.total_alpa)}</td>
                <td class="px-5 py-3 text-center font-bold ${pctClass}">${escapeHtml(r.persentase)}%</td>
                <td class="px-5 py-3">${badgeHtml}</td>
            </tr>
        `;
    }).join('');
}

function perbaruiDropdownMahasiswa(students) {
    const select = document.getElementById('selectMahasiswaTerdaftar');
    if (!select) return;
    const current = select.value;
    select.innerHTML = '<option value="">-- Ketik manual atau pilih dari daftar --</option>' +
        students.map(st => `<option value="${Number(st.mahasiswa_id)}" data-nama="${escapeHtml(st.nama_mahasiswa)}">${escapeHtml(st.nama_mahasiswa)} (${Number(st.mahasiswa_id)})</option>`).join('');
    if (current) select.value = current;
}

window.setModePresensi = function (mode) {
    window.currentMode = mode;
    const isRekap = mode === 'rekap';
    const judulEl = document.getElementById('judulTabelMode');

    document.getElementById('panelTabelPresensi')?.classList.toggle('hidden', isRekap);
    document.getElementById('panelTabelRekap')?.classList.toggle('hidden', !isRekap);
    filterTanggal?.classList.toggle('hidden', isRekap);
    filterPertemuan?.classList.toggle('hidden', isRekap);
    filterStatus?.classList.toggle('hidden', isRekap);
    filterSort?.classList.toggle('hidden', isRekap);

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

    muatDataPresensi().catch(err => tampilkanNotifikasi(err.message, 'error'));
};

async function muatDataPresensi() {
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
        btnCetak.href = qs ? `includes/print.php?${qs}` : 'includes/print.php';
    }

    const res = await fetch(`${API_URL}?${params.toString()}`, {
        headers: { 'Accept': 'application/json' }
    });
    const json = await res.json();
    if (!res.ok || !json.success) {
        throw new Error(json.message || 'Gagal memuat data presensi.');
    }

    if (json.today) window.todayDate = json.today;
    if (json.next_pertemuan) window.nextPertemuan = Number(json.next_pertemuan);
    window.presensiData = json.data || [];
    window.rekapData = json.rekap || [];
    window.studentsData = json.students || [];

    perbaruiDropdownMahasiswa(window.studentsData);
    renderTabelPresensi(window.presensiData);
    renderTabelRekap(window.rekapData);

    if (typeof window.sinkronNotifHeader === 'function') {
        window.sinkronNotifHeader(json.notifications || [], json.warnings || []);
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

    modal.classList.remove('hidden');
    modal.classList.add('flex');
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

    modal.classList.remove('hidden');
    modal.classList.add('flex');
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
            tbody.innerHTML = '<tr><td colspan="5" class="px-4 py-6 text-center text-slate-500">Belum ada mahasiswa terdaftar. Tambahkan 1 data dulu via Tambah Data.</td></tr>';
        } else {
            tbody.innerHTML = students.map(st => `
                <tr class="batch-row hover:bg-slate-50" data-nim="${Number(st.mahasiswa_id)}" data-nama="${escapeHtml(st.nama_mahasiswa)}">
                    <td class="px-3 py-2 text-center">
                        <input type="checkbox" class="batch-check rounded text-teal-600" checked>
                    </td>
                    <td class="px-3 py-2 text-slate-600 font-mono text-xs">${Number(st.mahasiswa_id)}</td>
                    <td class="px-3 py-2 font-medium text-slate-800">${escapeHtml(st.nama_mahasiswa)}</td>
                    <td class="px-3 py-2">
                        <select class="batch-status w-full border rounded-lg px-2 py-1 text-xs focus:outline-none focus:ring-2 focus:ring-teal-500">
                            <option value="Hadir" selected>Hadir</option>
                            <option value="Izin">Izin</option>
                            <option value="Sakit">Sakit</option>
                            <option value="Alpa">Alpa</option>
                        </select>
                    </td>
                    <td class="px-3 py-2">
                        <input type="text" class="batch-ket w-full border rounded-lg px-2 py-1 text-xs focus:outline-none focus:ring-2 focus:ring-teal-500" placeholder="Opsional...">
                    </td>
                </tr>
            `).join('');
        }
    }

    const checkAll = document.getElementById('batchCheckAll');
    if (checkAll) checkAll.checked = true;
    modalBatch?.classList.remove('hidden');
    modalBatch?.classList.add('flex');
}

function tutupModalAbsenCepat() {
    const modalBatch = document.getElementById('modalAbsenCepat');
    modalBatch?.classList.add('hidden');
    modalBatch?.classList.remove('flex');
}

function toggleCheckAllBatch(checked) {
    document.querySelectorAll('.batch-check').forEach(cb => {
        cb.checked = checked;
    });
}

function setSemuaStatusBatch(status) {
    document.querySelectorAll('.batch-status').forEach(sel => {
        sel.value = status;
    });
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
}

function tutupModalHapus() {
    hapusTargetId = null;
    modalHapus.classList.add('hidden');
    modalHapus.classList.remove('flex');
}

// Create & Update menggunakan POST data dengan JS (fetch)
formPresensi.addEventListener('submit', async function (e) {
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
        btnSimpanPresensi.textContent = 'Simpan';
    }
});

// Delete menggunakan POST data dengan JS (fetch)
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
// Footer
include 'includes/footer.php';
?>
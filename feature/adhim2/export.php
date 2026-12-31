<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Jakarta');

require_once __DIR__ . '/auth.php';
if (!user_login()) {
    header('Location: login.php');
    exit;
}
if (!punya_role(['admin', 'dosen'])) {
    http_response_code(403);
    exit('Akses ditolak.');
}
require_once __DIR__ . '/config/database.php';

const PRESENSI_STATUSES = ['Hadir', 'Izin', 'Sakit', 'Alpa'];

if (!function_exists('e')) {
    function e(?string $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

$type            = trim((string) ($_GET['type'] ?? 'pdf'));
$modeFilter      = trim((string) ($_GET['mode'] ?? ''));
$statusFilter    = trim((string) ($_GET['status'] ?? ''));
$tanggalFilter   = trim((string) ($_GET['tanggal'] ?? ''));
$pertemuanFilter = trim((string) ($_GET['pertemuan'] ?? ''));
$searchQuery     = trim((string) ($_GET['q'] ?? ''));

if ($modeFilter === 'hari_ini' && $tanggalFilter === '') {
    $tanggalFilter = date('Y-m-d');
}
if (!in_array($statusFilter, PRESENSI_STATUSES, true)) {
    $statusFilter = '';
}
if ($tanggalFilter !== '') {
    $dt = DateTime::createFromFormat('Y-m-d', $tanggalFilter);
    if (!$dt || $dt->format('Y-m-d') !== $tanggalFilter) {
        $tanggalFilter = '';
    }
}
if ($pertemuanFilter !== '' && (!ctype_digit($pertemuanFilter) || (int) $pertemuanFilter < 1 || (int) $pertemuanFilter > 16)) {
    $pertemuanFilter = '';
}

$conditions = [];
$params     = [];

if ($statusFilter !== '') {
    $conditions[]      = 'status = :status';
    $params[':status'] = $statusFilter;
}
if ($tanggalFilter !== '') {
    $conditions[]       = 'tanggal_presensi = :tanggal';
    $params[':tanggal'] = $tanggalFilter;
}
if ($pertemuanFilter !== '') {
    $conditions[]         = 'pertemuan_ke = :pertemuan';
    $params[':pertemuan'] = (int) $pertemuanFilter;
}
if ($searchQuery !== '') {
    $conditions[]  = '(nama_mahasiswa LIKE :q1 OR keterangan LIKE :q2 OR CAST(mahasiswa_id AS CHAR) LIKE :q3)';
    $likeValue     = '%' . $searchQuery . '%';
    $params[':q1'] = $likeValue;
    $params[':q2'] = $likeValue;
    $params[':q3'] = $likeValue;
}

$sortMap = [
    'nama_asc'       => 'nama_mahasiswa ASC, mahasiswa_id ASC, id DESC',
    'nama_desc'      => 'nama_mahasiswa DESC, mahasiswa_id ASC, id DESC',
    'nim_asc'        => 'mahasiswa_id ASC, tanggal_presensi DESC, id DESC',
    'nim_desc'       => 'mahasiswa_id DESC, tanggal_presensi DESC, id DESC',
    'tanggal_desc'   => 'tanggal_presensi DESC, pertemuan_ke DESC, nama_mahasiswa ASC',
    'tanggal_asc'    => 'tanggal_presensi ASC, pertemuan_ke ASC, nama_mahasiswa ASC',
    'pertemuan_asc'  => 'pertemuan_ke ASC, nama_mahasiswa ASC, id DESC',
    'pertemuan_desc' => 'pertemuan_ke DESC, nama_mahasiswa ASC, id DESC',
    'terbaru'        => 'id DESC',
];
$sortKey = trim((string) ($_GET['sort'] ?? 'nama_asc'));
$orderBy = $sortMap[$sortKey] ?? $sortMap['nama_asc'];

$sql = 'SELECT id, mahasiswa_id, nama_mahasiswa, tanggal_presensi, pertemuan_ke, keterangan, status, berkas_pendukung
        FROM presensi_perkuliahan';
if ($conditions !== []) {
    $sql .= ' WHERE ' . implode(' AND ', $conditions);
}
$sql .= ' ORDER BY ' . $orderBy;

$stmt = $db->prepare($sql);
$stmt->execute($params);
$records = $stmt->fetchAll();

if ($type === 'excel') {
    header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    header('Content-Disposition: attachment; filename=laporan_presensi.xls');
    echo "<table border='1'>
            <tr><th>No</th><th>NIM</th><th>Nama Mahasiswa</th><th>Tanggal Presensi</th><th>Pertemuan</th><th>Status</th><th>Keterangan</th><th>Berkas</th></tr>";
    foreach ($records as $i => $r) {
        echo '<tr>
                <td>' . ($i + 1) . '</td>
                <td>' . e((string) $r['mahasiswa_id']) . '</td>
                <td>' . e($r['nama_mahasiswa']) . '</td>
                <td>' . e($r['tanggal_presensi']) . '</td>
                <td>Pertemuan ' . e((string) $r['pertemuan_ke']) . '</td>
                <td>' . e($r['status']) . '</td>
                <td>' . e($r['keterangan'] ?: '-') . '</td>
                <td>' . e($r['berkas_pendukung'] ?: '-') . '</td>
              </tr>';
    }
    echo '</table>';
    exit;
}

$excelQuery = http_build_query(array_filter([
    'type'      => 'excel',
    'mode'      => $modeFilter,
    'status'    => $statusFilter,
    'tanggal'   => $tanggalFilter,
    'pertemuan' => $pertemuanFilter,
    'q'         => $searchQuery,
    'sort'      => $sortKey,
], static fn($v): bool => $v !== ''));
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Laporan Presensi Perkuliahan - UNIM</title>
  <link rel="icon" type="image/png" href="assets/logo-unim2.png">
  <style>
    body {
      font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
      color: #0f172a;
      margin: 2rem;
      line-height: 1.5;
    }
    .toolbar {
      display: flex;
      flex-wrap: wrap;
      gap: 0.75rem;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 1.5rem;
    }
    .btn {
      padding: 0.5rem 0.9rem;
      border-radius: 0.5rem;
      border: 1px solid #cbd5e1;
      background: #ffffff;
      color: #0f172a;
      font-size: 0.875rem;
      cursor: pointer;
      text-decoration: none;
      display: inline-flex;
      align-items: center;
      gap: 0.4rem;
    }
    .btn-primary {
      background: #1c6b10;
      border-color: #1c6b10;
      color: #ffffff;
      font-weight: 600;
    }
    .btn-excel {
      background: #0f766e;
      border-color: #0f766e;
      color: #ffffff;
      font-weight: 600;
    }
    .kop {
      display: flex;
      align-items: center;
      gap: 1.25rem;
      border-bottom: 3px double #0f172a;
      padding-bottom: 1rem;
      margin-bottom: 1.5rem;
    }
    .kop img {
      height: 56px;
      width: auto;
    }
    .kop h1 {
      margin: 0;
      font-size: 1.25rem;
    }
    .kop p {
      margin: 0.15rem 0 0;
      font-size: 0.875rem;
      color: #475569;
    }
    table {
      width: 100%;
      border-collapse: collapse;
      font-size: 0.875rem;
    }
    th, td {
      border: 1px solid #cbd5e1;
      padding: 0.5rem 0.65rem;
      text-align: left;
    }
    thead th {
      background: #f1f5f9;
    }
    .ttd {
      margin-top: 2.5rem;
      display: flex;
      justify-content: flex-end;
    }
    .ttd-box {
      width: 260px;
      text-align: center;
      font-size: 0.875rem;
    }
    .ttd-space {
      height: 64px;
    }
    @media print {
      body { margin: 1rem; }
      .toolbar { display: none; }
    }
  </style>
</head>
<body>
  <div class="toolbar">
    <div style="display:flex; gap:0.5rem; flex-wrap:wrap; align-items:center;">
      <button type="button" class="btn btn-primary" onclick="window.print()">Simpan PDF / Cetak</button>
      <a href="export.php?<?= e($excelQuery) ?>" class="btn btn-excel">Simpan ke Excel</a>
      <a href="index.php" class="btn">Kembali ke Dashboard</a>
    </div>
    <form method="GET" action="" style="display:flex; gap:0.5rem; align-items:center; flex-wrap:wrap;">
      <input type="hidden" name="sort" value="<?= e($sortKey) ?>">
      <input type="date" name="tanggal" value="<?= e($tanggalFilter) ?>" class="btn" title="Filter Tanggal">
      <select name="pertemuan" class="btn">
        <option value="">Semua Pertemuan</option>
        <?php for ($p = 1; $p <= 16; $p++): ?>
          <option value="<?= $p ?>" <?= $pertemuanFilter === (string) $p ? 'selected' : '' ?>>Pertemuan <?= $p ?></option>
        <?php endfor; ?>
      </select>
      <select name="status" class="btn">
        <option value="">Semua Status</option>
        <?php foreach (PRESENSI_STATUSES as $st): ?>
          <option value="<?= e($st) ?>" <?= $statusFilter === $st ? 'selected' : '' ?>><?= e($st) ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn">Filter</button>
      <a href="export.php" class="btn">Reset</a>
    </form>
  </div>

  <?php
    $filterLabels = [];
    if ($tanggalFilter !== '') {
        $filterLabels[] = 'Tanggal: ' . $tanggalFilter;
    }
    if ($pertemuanFilter !== '') {
        $filterLabels[] = 'Pertemuan: ' . $pertemuanFilter;
    }
    if ($statusFilter !== '') {
        $filterLabels[] = 'Status: ' . $statusFilter;
    }
    if ($searchQuery !== '') {
        $filterLabels[] = 'Pencarian: "' . $searchQuery . '"';
    }
  ?>
  <header class="kop">
    <img src="assets/logo-unim.png" alt="Logo Universitas Islam Majapahit (UNIM)">
    <div>
      <h1>UNIVERSITAS ISLAM MAJAPAHIT (UNIM)</h1>
      <p>Rekapitulasi Laporan Presensi Perkuliahan Mahasiswa</p>
      <p>
        Dicetak pada: <?= e(date('d-m-Y H:i')) ?> WIB | Total Data: <?= count($records) ?> catatan
        <?php if ($filterLabels !== []): ?>
          | <?= e(implode(' • ', $filterLabels)) ?>
        <?php endif; ?>
      </p>
    </div>
  </header>

  <table>
    <thead>
      <tr>
        <th>No</th>
        <th>NIM</th>
        <th>Nama Mahasiswa</th>
        <th>Tanggal Presensi</th>
        <th>Pertemuan Ke</th>
        <th>Status</th>
        <th>Keterangan</th>
        <th>Berkas</th>
      </tr>
    </thead>
    <tbody>
      <?php if ($records === []): ?>
        <tr>
          <td colspan="8" style="text-align:center;">Tidak ada data presensi untuk dicetak.</td>
        </tr>
      <?php else: ?>
        <?php foreach ($records as $idx => $row): ?>
          <tr>
            <td><?= $idx + 1 ?></td>
            <td><?= e((string) $row['mahasiswa_id']) ?></td>
            <td><?= e($row['nama_mahasiswa']) ?></td>
            <td><?= e($row['tanggal_presensi']) ?></td>
            <td>Pertemuan <?= e((string) $row['pertemuan_ke']) ?></td>
            <td><?= e($row['status']) ?></td>
            <td><?= e($row['keterangan'] ?? '-') ?></td>
            <td><?= e($row['berkas_pendukung'] ?: '-') ?></td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>

  <div class="ttd">
    <div class="ttd-box">
      <p>Mojokerto, <?= e(date('d F Y')) ?></p>
      <p>Dosen Pengampu / Akademik UNIM</p>
      <div class="ttd-space"></div>
      <p><strong>( ____________________ )</strong></p>
    </div>
  </div>
</body>
</html>

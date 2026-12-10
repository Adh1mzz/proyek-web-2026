<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Jakarta');

require_once __DIR__ . '/../config/database.php';

const PRESENSI_STATUSES = ['Hadir', 'Izin', 'Sakit', 'Alpa'];

if (!function_exists('e')) {
    function e(?string $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

$statusFilter    = trim((string) ($_GET['status'] ?? ''));
$pertemuanFilter = trim((string) ($_GET['pertemuan'] ?? ''));
$searchQuery     = trim((string) ($_GET['q'] ?? ''));

if (!in_array($statusFilter, PRESENSI_STATUSES, true)) {
    $statusFilter = '';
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

$sql = 'SELECT id, mahasiswa_id, nama_mahasiswa, tanggal_presensi, pertemuan_ke, keterangan, status
        FROM presensi_perkuliahan';
if ($conditions !== []) {
    $sql .= ' WHERE ' . implode(' AND ', $conditions);
}
$sql .= ' ORDER BY tanggal_presensi DESC, pertemuan_ke DESC, id DESC';

$records = [];
$stmt    = $db->prepare($sql);
$stmt->execute($params);
$records = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Laporan Presensi Perkuliahan - UNIM</title>
  <link rel="icon" type="image/png" href="../assets/logo-unim2.png">
  <style>
    body {
      font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
      color: #0f172a;
      margin: 2rem;
      line-height: 1.5;
    }
    .toolbar {
      display: flex;
      gap: 0.75rem;
      margin-bottom: 1.5rem;
    }
    .btn {
      padding: 0.5rem 1rem;
      border-radius: 0.5rem;
      border: 1px solid #cbd5e1;
      background: #ffffff;
      color: #0f172a;
      font-size: 0.875rem;
      cursor: pointer;
      text-decoration: none;
    }
    .btn-primary {
      background: #047857;
      border-color: #047857;
      color: #ffffff;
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
    <button type="button" class="btn btn-primary" onclick="window.print()">Cetak / Simpan PDF</button>
    <a href="../index.php" class="btn">Kembali ke Dashboard</a>
  </div>

  <header class="kop">
    <img src="../assets/logo-unim.png" alt="Logo Universitas Islam Majapahit (UNIM)">
    <div>
      <h1>UNIVERSITAS ISLAM MAJAPAHIT (UNIM)</h1>
      <p>Rekapitulasi Laporan Presensi Perkuliahan Mahasiswa</p>
      <p>Dicetak pada: <?= e(date('d-m-Y H:i')) ?> WIB | Total Data: <?= count($records) ?> catatan</p>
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
      </tr>
    </thead>
    <tbody>
      <?php if ($records === []): ?>
        <tr>
          <td colspan="7" style="text-align:center;">Tidak ada data presensi untuk dicetak.</td>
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

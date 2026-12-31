<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Jakarta');
session_start();
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../auth.php';
if (!user_login()) {
    http_response_code(401);
    exit(json_encode(['success' => false, 'message' => 'Silakan login terlebih dahulu.']));
}
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/notif.php';

const PRESENSI_STATUSES = ['Hadir', 'Izin', 'Sakit', 'Alpa'];

const SORT_OPTIONS = [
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

function jsonResponse(int $statusCode, array $payload): never
{
    http_response_code($statusCode);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function getUnreadNotifications(PDO $db): array
{
    $stmt = $db->query(
        "SELECT id, mahasiswa_id, nama_mahasiswa, tanggal_presensi, pertemuan_ke, status, keterangan
         FROM presensi_perkuliahan
         WHERE status IN ('Alpa', 'Sakit', 'Izin')
         ORDER BY tanggal_presensi DESC, id DESC"
    );

    $dibacaIds = $_SESSION['notif_dibaca_ids'] ?? [];
    $result    = [];

    foreach ($stmt->fetchAll() as $item) {
        if (!in_array((int) $item['id'], $dibacaIds, true)) {
            $result[] = $item;
        }
    }

    return $result;
}

function getRegisteredStudents(PDO $db): array
{
    $stmt = $db->query(
        'SELECT mahasiswa_id, MAX(nama_mahasiswa) AS nama_mahasiswa
         FROM presensi_perkuliahan
         GROUP BY mahasiswa_id
         ORDER BY nama_mahasiswa ASC, mahasiswa_id ASC'
    );
    return $stmt->fetchAll();
}

function getRekapKehadiran(PDO $db): array
{
    $stmt = $db->query(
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

    $rows = [];
    foreach ($stmt->fetchAll() as $row) {
        $totalPertemuan = (int) $row['total_pertemuan'];
        $totalHadir     = (int) $row['total_hadir'];
        $persentase     = $totalPertemuan > 0 ? round(($totalHadir / $totalPertemuan) * 100, 1) : 0.0;

        $rows[] = [
            'mahasiswa_id'    => (int) $row['mahasiswa_id'],
            'nama_mahasiswa'  => $row['nama_mahasiswa'],
            'total_pertemuan' => $totalPertemuan,
            'total_hadir'     => $totalHadir,
            'total_izin'      => (int) $row['total_izin'],
            'total_sakit'     => (int) $row['total_sakit'],
            'total_alpa'      => (int) $row['total_alpa'],
            'persentase'      => $persentase,
            'warning_uas'     => $persentase < 75.0,
        ];
    }

    return $rows;
}

function existsDuplicatePresensi(PDO $db, int $mahasiswaId, string $tanggalPresensi, int $pertemuanKe, ?int $excludeId = null): bool
{
    $sql = 'SELECT id FROM presensi_perkuliahan
            WHERE mahasiswa_id = :mahasiswa_id
              AND tanggal_presensi = :tanggal_presensi
              AND pertemuan_ke = :pertemuan_ke';
    $params = [
        ':mahasiswa_id'     => $mahasiswaId,
        ':tanggal_presensi' => $tanggalPresensi,
        ':pertemuan_ke'     => $pertemuanKe,
    ];
    if ($excludeId !== null) {
        $sql                 .= ' AND id != :exclude_id';
        $params[':exclude_id'] = $excludeId;
    }
    $sql .= ' LIMIT 1';

    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return (bool) $stmt->fetch();
}

function isValidDateYmd(string $value): bool
{
    $dt = DateTime::createFromFormat('Y-m-d', $value);
    return $dt !== false && $dt->format('Y-m-d') === $value;
}

function validatePresensiInput(array $input): array
{
    $mahasiswaId     = trim((string) ($input['mahasiswa_id'] ?? ''));
    $namaMahasiswa   = trim((string) ($input['nama_mahasiswa'] ?? ''));
    $tanggalPresensi = trim((string) ($input['tanggal_presensi'] ?? ''));
    $pertemuanKe     = (int) ($input['pertemuan_ke'] ?? 0);
    $status          = trim((string) ($input['status'] ?? 'Hadir'));
    $keterangan      = trim((string) ($input['keterangan'] ?? ''));

    if ($mahasiswaId === '' || !ctype_digit($mahasiswaId) || (int) $mahasiswaId <= 0) {
        throw new InvalidArgumentException('NIM / ID Mahasiswa wajib berupa angka positif.');
    }
    if ($namaMahasiswa === '' || mb_strlen($namaMahasiswa) > 100) {
        throw new InvalidArgumentException('Nama mahasiswa wajib diisi (maksimal 100 karakter).');
    }

    if (!isValidDateYmd($tanggalPresensi)) {
        throw new InvalidArgumentException('Tanggal presensi tidak valid (format YYYY-MM-DD).');
    }
    if ($pertemuanKe < 1 || $pertemuanKe > 16) {
        throw new InvalidArgumentException('Pertemuan ke harus bernilai antara 1 sampai 16.');
    }
    if (!in_array($status, PRESENSI_STATUSES, true)) {
        throw new InvalidArgumentException('Status kehadiran tidak valid.');
    }
    if (mb_strlen($keterangan) > 255) {
        throw new InvalidArgumentException('Keterangan maksimal 255 karakter.');
    }

    return [
        'mahasiswa_id'     => (int) $mahasiswaId,
        'nama_mahasiswa'   => $namaMahasiswa,
        'tanggal_presensi' => $tanggalPresensi,
        'pertemuan_ke'     => $pertemuanKe,
        'status'           => $status,
        'keterangan'       => $keterangan !== '' ? $keterangan : null,
    ];
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    if ($method === 'GET') {
        $mode            = trim((string) ($_GET['mode'] ?? 'hari_ini'));
        $statusFilter    = trim((string) ($_GET['status'] ?? ''));
        $tanggalFilter   = trim((string) ($_GET['tanggal'] ?? ''));
        $pertemuanFilter = trim((string) ($_GET['pertemuan'] ?? ''));
        $searchQuery     = trim((string) ($_GET['q'] ?? ''));
        $sortKey         = trim((string) ($_GET['sort'] ?? 'nama_asc'));
        $orderBy         = SORT_OPTIONS[$sortKey] ?? SORT_OPTIONS['nama_asc'];

        if (!in_array($mode, ['hari_ini', 'riwayat', 'rekap'], true)) {
            $mode = 'hari_ini';
        }
        if ($mode === 'hari_ini' && $tanggalFilter === '') {
            $tanggalFilter = date('Y-m-d');
        }

        $conditions = [];
        $params     = [];

        if ($statusFilter !== '' && in_array($statusFilter, PRESENSI_STATUSES, true)) {
            $conditions[]      = 'status = :status';
            $params[':status'] = $statusFilter;
        }
        if ($tanggalFilter !== '' && isValidDateYmd($tanggalFilter)) {
            $conditions[]       = 'tanggal_presensi = :tanggal';
            $params[':tanggal'] = $tanggalFilter;
        }
        if ($pertemuanFilter !== '' && ctype_digit($pertemuanFilter) && (int) $pertemuanFilter >= 1 && (int) $pertemuanFilter <= 16) {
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

        $sql = 'SELECT id, mahasiswa_id, nama_mahasiswa, tanggal_presensi, pertemuan_ke, keterangan, status, created_at
                FROM presensi_perkuliahan';
        if ($conditions !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }
        $sql .= ' ORDER BY ' . $orderBy;

        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        $rekap = getRekapKehadiran($db);
        if ($mode === 'rekap' && $searchQuery !== '') {
            $needle = mb_strtolower($searchQuery);
            $rekap  = array_values(array_filter($rekap, static function (array $item) use ($needle): bool {
                return str_contains(mb_strtolower($item['nama_mahasiswa']), $needle)
                    || str_contains((string) $item['mahasiswa_id'], $needle);
            }));
        }

        $maxPertemuan  = (int) ($db->query('SELECT COALESCE(MAX(pertemuan_ke), 0) FROM presensi_perkuliahan')->fetchColumn() ?: 0);
        $nextPertemuan = min($maxPertemuan + 1, 16);

        jsonResponse(200, [
            'success'        => true,
            'mode'           => $mode,
            'today'          => date('Y-m-d'),
            'next_pertemuan' => max($nextPertemuan, 1),
            'data'           => $stmt->fetchAll(),
            'rekap'          => $rekap,
            'students'       => getRegisteredStudents($db),
            'warnings'       => peringatanBelumDibaca(getRekapKehadiran($db)),
            'notifications'  => getUnreadNotifications($db),
        ]);
    }

    if ($method === 'POST') {
        $rawBody = file_get_contents('php://input');
        $decoded = $rawBody !== '' ? json_decode($rawBody, true) : null;
        $payload = is_array($decoded) ? $decoded : $_POST;

        $action = trim((string) ($payload['action'] ?? $payload['aksi'] ?? ''));
        $idRaw  = trim((string) ($payload['id'] ?? ''));

        if ($action === 'simpan' || $action === '') {
            $action = $idRaw !== '' ? 'update' : 'create';
        } elseif ($action === 'hapus') {
            $action = 'delete';
        }

        if (!punya_role($action === 'delete' ? ['admin'] : ['admin', 'dosen'])) {
            jsonResponse(403, ['success' => false, 'message' => 'Akses ditolak untuk role Anda.']);
        }

        if ($action === 'create') {
            $valid = validatePresensiInput($payload);
            if (existsDuplicatePresensi($db, $valid['mahasiswa_id'], $valid['tanggal_presensi'], $valid['pertemuan_ke'])) {
                jsonResponse(409, [
                    'success' => false,
                    'message' => 'Mahasiswa dengan NIM ini sudah terabsen pada tanggal dan pertemuan yang sama.',
                ]);
            }

            $stmt = $db->prepare(
                'INSERT INTO presensi_perkuliahan (mahasiswa_id, nama_mahasiswa, tanggal_presensi, pertemuan_ke, status, keterangan)
                 VALUES (:mahasiswa_id, :nama_mahasiswa, :tanggal_presensi, :pertemuan_ke, :status, :keterangan)'
            );
            $stmt->execute([
                ':mahasiswa_id'     => $valid['mahasiswa_id'],
                ':nama_mahasiswa'   => $valid['nama_mahasiswa'],
                ':tanggal_presensi' => $valid['tanggal_presensi'],
                ':pertemuan_ke'     => $valid['pertemuan_ke'],
                ':status'           => $valid['status'],
                ':keterangan'       => $valid['keterangan'],
            ]);

            $newId   = (int) $db->lastInsertId();
            $stmtRow = $db->prepare('SELECT * FROM presensi_perkuliahan WHERE id = :id');
            $stmtRow->execute([':id' => $newId]);

            jsonResponse(201, [
                'success'       => true,
                'message'       => 'Data presensi berhasil ditambahkan.',
                'data'          => $stmtRow->fetch(),
                'notifications' => getUnreadNotifications($db),
            ]);
        }

        if ($action === 'batch_create') {
            $tanggalPresensi = trim((string) ($payload['tanggal_presensi'] ?? date('Y-m-d')));
            $pertemuanKe     = (int) ($payload['pertemuan_ke'] ?? 1);
            $items           = $payload['items'] ?? [];

            if (!isValidDateYmd($tanggalPresensi)) {
                throw new InvalidArgumentException('Tanggal presensi tidak valid (format YYYY-MM-DD).');
            }
            if ($pertemuanKe < 1 || $pertemuanKe > 16) {
                throw new InvalidArgumentException('Pertemuan ke harus bernilai antara 1 sampai 16.');
            }
            if (!is_array($items) || $items === []) {
                throw new InvalidArgumentException('Pilih minimal satu mahasiswa untuk dicatat presensinya.');
            }

            $inserted = 0;
            $skipped  = 0;

            $db->beginTransaction();
            try {
                $stmtInsert = $db->prepare(
                    'INSERT INTO presensi_perkuliahan (mahasiswa_id, nama_mahasiswa, tanggal_presensi, pertemuan_ke, status, keterangan)
                     VALUES (:mahasiswa_id, :nama_mahasiswa, :tanggal_presensi, :pertemuan_ke, :status, :keterangan)'
                );

                foreach ($items as $item) {
                    if (!is_array($item)) {
                        continue;
                    }
                    $valid = validatePresensiInput([
                        'mahasiswa_id'     => $item['mahasiswa_id'] ?? '',
                        'nama_mahasiswa'   => $item['nama_mahasiswa'] ?? '',
                        'tanggal_presensi' => $tanggalPresensi,
                        'pertemuan_ke'     => $pertemuanKe,
                        'status'           => $item['status'] ?? 'Hadir',
                        'keterangan'       => $item['keterangan'] ?? '',
                    ]);

                    if (existsDuplicatePresensi($db, $valid['mahasiswa_id'], $valid['tanggal_presensi'], $valid['pertemuan_ke'])) {
                        $skipped++;
                        continue;
                    }

                    $stmtInsert->execute([
                        ':mahasiswa_id'     => $valid['mahasiswa_id'],
                        ':nama_mahasiswa'   => $valid['nama_mahasiswa'],
                        ':tanggal_presensi' => $valid['tanggal_presensi'],
                        ':pertemuan_ke'     => $valid['pertemuan_ke'],
                        ':status'           => $valid['status'],
                        ':keterangan'       => $valid['keterangan'],
                    ]);
                    $inserted++;
                }

                $db->commit();
            } catch (Throwable $e) {
                if ($db->inTransaction()) {
                    $db->rollBack();
                }
                throw $e;
            }

            $message = "Absen cepat selesai: {$inserted} mahasiswa berhasil dicatat";
            if ($skipped > 0) {
                $message .= " ({$skipped} dilewati karena sudah tercatat pada tanggal & pertemuan ini)";
            }
            $message .= '.';

            jsonResponse(201, [
                'success'       => true,
                'message'       => $message,
                'inserted'      => $inserted,
                'skipped'       => $skipped,
                'notifications' => getUnreadNotifications($db),
            ]);
        }

        if ($action === 'update') {
            $id = filter_var($idRaw, FILTER_VALIDATE_INT);
            if (!$id || $id <= 0) {
                throw new InvalidArgumentException('ID presensi tidak valid.');
            }

            $valid = validatePresensiInput($payload);
            $check = $db->prepare('SELECT id FROM presensi_perkuliahan WHERE id = :id');
            $check->execute([':id' => $id]);
            if (!$check->fetch()) {
                jsonResponse(404, [
                    'success' => false,
                    'message' => 'Data presensi tidak ditemukan.',
                ]);
            }

            if (existsDuplicatePresensi($db, $valid['mahasiswa_id'], $valid['tanggal_presensi'], $valid['pertemuan_ke'], $id)) {
                jsonResponse(409, [
                    'success' => false,
                    'message' => 'Gagal memperbarui: sudah ada presensi lain untuk NIM, tanggal, dan pertemuan yang sama.',
                ]);
            }

            $stmt = $db->prepare(
                'UPDATE presensi_perkuliahan
                 SET mahasiswa_id = :mahasiswa_id,
                     nama_mahasiswa = :nama_mahasiswa,
                     tanggal_presensi = :tanggal_presensi,
                     pertemuan_ke = :pertemuan_ke,
                     status = :status,
                     keterangan = :keterangan
                 WHERE id = :id'
            );
            $stmt->execute([
                ':mahasiswa_id'     => $valid['mahasiswa_id'],
                ':nama_mahasiswa'   => $valid['nama_mahasiswa'],
                ':tanggal_presensi' => $valid['tanggal_presensi'],
                ':pertemuan_ke'     => $valid['pertemuan_ke'],
                ':status'           => $valid['status'],
                ':keterangan'       => $valid['keterangan'],
                ':id'               => $id,
            ]);

            if (!empty($_SESSION['notif_dibaca_ids'])) {
                $_SESSION['notif_dibaca_ids'] = array_values(array_diff($_SESSION['notif_dibaca_ids'], [$id]));
            }

            $stmtRow = $db->prepare('SELECT * FROM presensi_perkuliahan WHERE id = :id');
            $stmtRow->execute([':id' => $id]);

            jsonResponse(200, [
                'success'       => true,
                'message'       => 'Data presensi berhasil diperbarui.',
                'data'          => $stmtRow->fetch(),
                'notifications' => getUnreadNotifications($db),
            ]);
        }

        if ($action === 'delete') {
            $id = filter_var($idRaw, FILTER_VALIDATE_INT);
            if (!$id || $id <= 0) {
                throw new InvalidArgumentException('ID presensi tidak valid.');
            }

            $check = $db->prepare('SELECT id FROM presensi_perkuliahan WHERE id = :id');
            $check->execute([':id' => $id]);
            if (!$check->fetch()) {
                jsonResponse(404, [
                    'success' => false,
                    'message' => 'Data presensi tidak ditemukan.',
                ]);
            }

            $stmt = $db->prepare('DELETE FROM presensi_perkuliahan WHERE id = :id');
            $stmt->execute([':id' => $id]);

            if (!empty($_SESSION['notif_dibaca_ids'])) {
                $_SESSION['notif_dibaca_ids'] = array_values(array_diff($_SESSION['notif_dibaca_ids'], [$id]));
            }

            jsonResponse(200, [
                'success'       => true,
                'message'       => 'Data presensi berhasil dihapus.',
                'notifications' => getUnreadNotifications($db),
            ]);
        }

        jsonResponse(400, [
            'success' => false,
            'message' => 'Aksi tidak dikenali.',
        ]);
    }

    jsonResponse(405, [
        'success' => false,
        'message' => 'Metode HTTP tidak diizinkan.',
    ]);
} catch (InvalidArgumentException $e) {
    jsonResponse(400, [
        'success' => false,
        'message' => $e->getMessage(),
    ]);
} catch (Throwable $e) {
    jsonResponse(500, [
        'success' => false,
        'message' => 'Terjadi kesalahan server: ' . $e->getMessage(),
    ]);
}

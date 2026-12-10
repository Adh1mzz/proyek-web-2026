<?php
session_start();
require_once 'config/database.php';

$error = null;
$success = $_SESSION['success'] ?? null;
unset($_SESSION['success']);

// Proses Simpan (Tambah / Edit) dan Hapus saat form disubmit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? 'simpan';

    try {
        if ($aksi === 'hapus') {
            $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
            if (!$id || $id <= 0) {
                throw new RuntimeException('ID presensi tidak valid.');
            }
            $stmt = $db->prepare("DELETE FROM presensi_perkuliahan WHERE id = :id");
            $stmt->execute([':id' => $id]);
            $_SESSION['success'] = "Data presensi berhasil dihapus.";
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

include 'includes/header.php';
?>

<!-- Ambil data tabel presensi_perkuliahan  -->
<?php
try {
    $stmt = $db->query("SELECT * FROM presensi_perkuliahan ORDER BY id DESC");
    $list_data = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = "Gagal mengambil data: " . $e->getMessage();
}
?>
<!-- Isi Content Halaman -->

<!-- Notifikasi -->
<?php if ($success): ?>
    <div class="bg-green-100 text-green-800 px-4 py-3 rounded mb-4 text-sm">
        <?= htmlspecialchars($success); ?>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="bg-red-100 text-red-800 px-4 py-3 rounded mb-4 text-sm">
        <?= htmlspecialchars($error); ?>
    </div>
<?php endif; ?>

<div class="flex justify-between items-center mb-6">
    <div>
        <h1 class="text-2xl font-bold">Selamat Datang di Dashboard Presensi Perkuliahan Mahasiswa UNIM</h1>
        <p class="text-sm">Kelola Data Presensi Perkuliahan Mahasiswa UNIM.</p>
    </div>
    <div class="flex items-center gap-2">
        <a href="includes/print.php"
           class="bg-emerald-700 hover:bg-emerald-800 text-white font-bold py-2 px-4 rounded transition inline-flex items-center">
            Cetak Laporan
        </a>
        <button type="button" onclick="bukaModalTambah()" 
                class="bg-blue-600 hover:bg-blue-700 text-white font-bold 
                py-2 px-4 rounded transition flex items-center">
            Tambah Data
        </button>
    </div>
</div>

<div class="bg-white shadow-md rounded-lg overflow-hidden">
    <table class="w-full text-left border-collapse">
        <thead class="bg-slate-50 border-b border-gray-200 text-gray-600 text-sm">
            <tr>
                <th class="px-4 py-2">No</th>
                <th class="px-4 py-2">Nama</th>
                <th class="px-4 py-2">NIM</th>
                <th class="px-4 py-2">Tanggal Presensi</th>
                <th class="px-4 py-2">Pertemuan</th>
                <th class="px-4 py-2">Status</th>
                <th class="px-4 py-2">Keterangan</th>
                <th class="px-4 py-2">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-200 text-sm text-gray-700">
            <?php
            if(!empty($list_data)):
                $no = 1;
                foreach($list_data as $row):
            ?>
            <tr class="hover:bg-gray-50 transition-colors">
                <td class="px-4 py-2"><?=$no++?></td>
                <td class="px-4 py-2"><?=htmlspecialchars($row['nama_mahasiswa'])?></td>
                <td class="px-4 py-2"><?=htmlspecialchars((string) $row['mahasiswa_id'])?></td>
                <td class="px-4 py-2"><?=htmlspecialchars($row['tanggal_presensi'])?></td>
                <td class="px-4 py-2">Pertemuan <?=htmlspecialchars((string) $row['pertemuan_ke'])?></td>
                <td class="px-4 py-2"><?=htmlspecialchars($row['status'])?></td>
                <td class="px-4 py-2"><?=htmlspecialchars($row['keterangan'] ?? '-')?></td>
                <td class="px-4 py-2 whitespace-nowrap">
                    <button type="button"
                        data-row="<?= htmlspecialchars(json_encode($row), ENT_QUOTES, 'UTF-8'); ?>"
                        onclick="bukaModalEdit(JSON.parse(this.dataset.row))"
                        class="text-blue-600 hover:underline font-medium">
                        Edit
                    </button>
                    <form method="POST" action="" class="inline" onsubmit="return confirm('Yakin ingin menghapus data presensi ini?');">
                        <input type="hidden" name="aksi" value="hapus">
                        <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                        <button type="submit" class="text-red-600 hover:text-red-800 hover:underline font-medium ml-2">
                            Delete
                        </button>
                    </form>
                </td>
            </tr>
            <?php endforeach;?>
            <?php else: ?>
            <tr>
                <td colspan="8" class="px-4 py-2 text-center text-gray-500">Tidak ada data presensi.</td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- MODAL TAMBAH / EDIT DATA -->
<div id="modalForm" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50">
    <div class="bg-white rounded-lg shadow-lg w-full max-w-md p-6">
        <div class="flex justify-between items-center border-b pb-3 mb-4">
            <h2 id="modalJudul" class="text-lg font-bold text-gray-800">Tambah Data Presensi</h2>
            <button type="button" onclick="tutupModal()" class="text-gray-400 hover:text-gray-700 text-xl">&times;</button>
        </div>

        <form method="POST" action="" class="space-y-4">
            <input type="hidden" name="aksi" value="simpan">
            <!-- Kosong = Tambah, Berisi ID = Edit -->
            <input type="hidden" name="id" id="inputId">

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">NIM</label>
                <input type="number" name="mahasiswa_id" id="inputMahasiswaId" required
                    class="w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Nama Mahasiswa</label>
                <input type="text" name="nama_mahasiswa" id="inputNamaMahasiswa" required
                    class="w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Tanggal Presensi</label>
                    <input type="date" name="tanggal_presensi" id="inputTanggalPresensi" required
                        class="w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Pertemuan Ke</label>
                    <input type="number" name="pertemuan_ke" id="inputPertemuanKe" min="1" max="16" value="1" required
                        class="w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                <select name="status" id="inputStatus" required
                    class="w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="Hadir">Hadir</option>
                    <option value="Izin">Izin</option>
                    <option value="Sakit">Sakit</option>
                    <option value="Alpa">Alpa</option>
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Keterangan</label>
                <textarea name="keterangan" id="inputKeterangan" rows="2"
                    class="w-full border rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t">
                <button type="button" onclick="tutupModal()"
                    class="px-4 py-2 text-sm rounded border text-gray-600 hover:bg-gray-100">
                    Batal
                </button>
                <button type="submit"
                    class="px-4 py-2 text-sm rounded bg-blue-600 text-white hover:bg-blue-700">
                    Simpan
                </button>
            </div>
        </form>
    </div>
</div>

<script>
const modal = document.getElementById('modalForm');
const modalJudul = document.getElementById('modalJudul');
const inputId = document.getElementById('inputId');
const inputMahasiswaId = document.getElementById('inputMahasiswaId');
const inputNamaMahasiswa = document.getElementById('inputNamaMahasiswa');
const inputTanggalPresensi = document.getElementById('inputTanggalPresensi');
const inputPertemuanKe = document.getElementById('inputPertemuanKe');
const inputStatus = document.getElementById('inputStatus');
const inputKeterangan = document.getElementById('inputKeterangan');

function bukaModalTambah() {
    modalJudul.textContent = 'Tambah Data Presensi';
    inputId.value = '';
    inputMahasiswaId.value = '';
    inputNamaMahasiswa.value = '';
    inputTanggalPresensi.value = new Date().toISOString().split('T')[0];
    inputPertemuanKe.value = '1';
    inputStatus.value = 'Hadir';
    inputKeterangan.value = '';

    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function bukaModalEdit(data) {
    modalJudul.textContent = 'Edit Data Presensi';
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

function tutupModal() {
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}
</script>

<?php
// Footer
include 'includes/footer.php';
?>
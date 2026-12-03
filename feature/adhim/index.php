<?php
require_once 'config/database.php';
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

<div class="flex justify-between items-center mb-6">
    <div>
        <h1 class="text-2xl font-bold">Selamat Datang di halaman Presensi Perkuliahan Mahasiswa UNIM</h1>
        <p class="text-sm">Kelola Data Presensi Perkuliahan Mahasiswa UNIM.</p>
    </div>
    <a href="#" class="bg-blue-600 hover:bg-blue-700 text-white font-bold 
            py-2 px-4 rounded transition flex item-center">
        Lihat Presensi
    </a>
</div>

<div class="bg-white shadow-md rounded-lg overflow-hidden">
    <table class="w-full text-left border-collapse">
        <thead class="bg-slate-50 border-b border-gray-200 text-gray-600 text-sm">
            <tr>
                <th class="px-4 py-2">No</th>
                <th class="px-4 py-2">Nama</th>
                <th class="px-4 py-2">NIM</th>
                <th class="px-4 py-2">Tanggal Presensi</th>
                <th class="px-4 py-2">Status</th>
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
                <td class="px-4 py-2"><?=$row['nama_mahasiswa']?></td>
                <td class="px-4 py-2"><?=$row['mahasiswa_id']?></td>
                <td class="px-4 py-2"><?=$row['tanggal_presensi']?></td>
                <td class="px-4 py-2"><?=$row['status']?></td>
                <td class="px-4 py-2">
                    <a href="#" class="text-blue-600 hover:text-blue-800">Edit</a>
                    <a href="#" class="text-red-600 hover:text-red-800 ml-2">Delete</a>
                </td>
            </tr>
            <?php endforeach;?>
            <?php else: ?>
            <tr>
                <td colspan="6" class="px-4 py-2 text-center text-gray-500">Tidak ada data presensi.</td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php
// Footer
include 'includes/footer.php';
?>
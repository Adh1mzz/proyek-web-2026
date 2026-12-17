<?php
date_default_timezone_set('Asia/Jakarta');
$profil = ['nama' => user_login()['nama'], 'role' => ucfirst(user_login()['role'])];
$namaParts   = preg_split('/\s+/', trim($profil['nama']));
$namaPendek  = $namaParts[0] ?? 'Admin';
$inisialNama = strtoupper(substr($namaPendek, 0, 1));
$notifList    = $notif_list ?? [];
$warningsList = $warnings_list ?? [];
$jumlahNotif  = count($notifList) + count($warningsList);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>UNIM - Presensi Perkuliahan</title>
  <link rel="icon" type="image/png" href="assets/logo-unim2.png">
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://unpkg.com/lucide@latest"></script>
  <script>
    window.pasangIkon = function () { if (window.lucide) lucide.createIcons(); };
    document.addEventListener('DOMContentLoaded', window.pasangIkon);
  </script>
  <style>
    body { animation: muncul .7s ease-out; }
    @keyframes muncul { from { opacity: 0; } to { opacity: 1; } }
    body[data-role="mahasiswa"] :is([onclick*="AbsenCepat"], [onclick*="bukaModalTambah"], [onclick*="bukaModalEdit"], [onclick*="konfirmasiHapus"]),
    body[data-role="dosen"] [onclick*="konfirmasiHapus"] { display: none !important; }
  </style>
</head>
<body class="bg-gray-100 font-sans" data-role="<?= htmlspecialchars(user_login()['role']) ?>">
<div class="flex h-screen overflow-hidden">
  <!-- Sidebar gaya NALA -->
  <aside id="sidebar" class="w-64 bg-[#1e2634] text-slate-200 flex flex-col shrink-0 transition-all duration-300 ease-in-out select-none">
    <!-- Brand Header -->
    <div class="px-4 py-4 border-b border-slate-700/60 flex items-center justify-between gap-2">
      <a href="index.php" class="flex items-center gap-3 min-w-0">
        <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-teal-400 to-emerald-600 p-1.5 flex items-center justify-center shrink-0 shadow-md">
          <img src="assets/logo-unim2.png" alt="Logo UNIM" class="w-full h-full object-contain">
        </div>
        <div class="sidebar-text min-w-0">
          <div class="text-sm font-extrabold tracking-[0.16em] text-white leading-tight truncate">SIAKAD UNIM</div>
          <div class="text-xs text-slate-400 mt-0.5 truncate">Informatika 2026</div>
        </div>
      </a>
      <button type="button" id="btnToggleSidebar" onclick="toggleSidebar()" title="Perkecil / Perlebar Sidebar"
        class="p-1.5 rounded-lg text-slate-400 hover:text-white hover:bg-slate-700/60 transition-all duration-200 active:scale-90 shrink-0">
        <i data-lucide="chevron-left" id="sidebarChevron" class="w-4 h-4 transition-transform duration-300"></i>
      </button>
    </div>

    <!-- Menu Utama -->
    <nav class="flex-1 px-3 py-5 space-y-1.5 overflow-y-auto">
      <div class="sidebar-text px-3 pb-1 text-[11px] font-semibold tracking-wider uppercase text-slate-400">
        MENU UTAMA
      </div>

      <!-- Active: Presensi Hari Ini -->
      <button type="button" id="navModeHariIni" onclick="gantiModeTampilan('hari_ini')" title="Presensi Hari Ini"
        class="nav-mode-btn w-full flex items-center gap-3 px-3 py-2.5 rounded-xl border-l-4 border-teal-400 bg-gradient-to-r from-teal-500/20 via-teal-500/10 to-transparent text-white font-semibold transition-all duration-200 text-left">
        <i data-lucide="calendar-check" class="w-5 h-5 text-teal-400 shrink-0"></i>
        <span class="sidebar-text text-sm truncate">Presensi Hari Ini</span>
      </button>

      <!-- Riwayat & Arsip Presensi -->
      <button type="button" id="navModeRiwayat" onclick="gantiModeTampilan('riwayat')" title="Riwayat & Arsip"
        class="nav-mode-btn w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-slate-300 hover:bg-slate-700/50 hover:text-white transition-all duration-200 text-left">
        <i data-lucide="history" class="w-5 h-5 text-teal-400 shrink-0"></i>
        <span class="sidebar-text text-sm font-medium truncate">Riwayat &amp; Arsip</span>
      </button>

      <!-- Rekap Kehadiran & Persentase -->
      <button type="button" id="navModeRekap" onclick="gantiModeTampilan('rekap')" title="Rekap Kehadiran"
        class="nav-mode-btn w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-slate-300 hover:bg-slate-700/50 hover:text-white transition-all duration-200 text-left">
        <i data-lucide="chart-column" class="w-5 h-5 text-teal-400 shrink-0"></i>
        <span class="sidebar-text text-sm font-medium truncate">Rekap Kehadiran</span>
      </button>

      <!-- Accordion: Data Kehadiran -->
      <div>
        <button type="button" onclick="toggleSubmenu('submenuKehadiran', 'chevronKehadiran')" title="Data Kehadiran"
          class="w-full flex items-center justify-between px-3 py-2.5 rounded-xl text-slate-300 hover:bg-slate-700/50 hover:text-white transition-all duration-200">
          <span class="flex items-center gap-3 min-w-0">
            <i data-lucide="clipboard-list" class="w-5 h-5 text-teal-400 shrink-0"></i>
            <span class="sidebar-text text-sm font-medium truncate">Data Kehadiran</span>
          </span>
          <i data-lucide="chevron-down" id="chevronKehadiran" class="sidebar-text w-4 h-4 text-slate-400 transition-transform duration-200 shrink-0"></i>
        </button>
        <div id="submenuKehadiran" class="sidebar-submenu hidden pl-10 pr-2 py-1 space-y-1">
          <button type="button" onclick="filterDariSidebar('')" class="w-full text-left text-xs text-slate-300 hover:text-teal-300 py-1.5 px-2 rounded-lg hover:bg-slate-700/40 transition flex items-center gap-2">
            <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span> Semua Status
          </button>
          <button type="button" onclick="filterDariSidebar('Hadir')" class="w-full text-left text-xs text-slate-300 hover:text-emerald-300 py-1.5 px-2 rounded-lg hover:bg-slate-700/40 transition flex items-center gap-2">
            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span> Hadir
          </button>
          <button type="button" onclick="filterDariSidebar('Izin')" class="w-full text-left text-xs text-slate-300 hover:text-blue-300 py-1.5 px-2 rounded-lg hover:bg-slate-700/40 transition flex items-center gap-2">
            <span class="w-1.5 h-1.5 rounded-full bg-blue-400"></span> Izin
          </button>
          <button type="button" onclick="filterDariSidebar('Sakit')" class="w-full text-left text-xs text-slate-300 hover:text-amber-300 py-1.5 px-2 rounded-lg hover:bg-slate-700/40 transition flex items-center gap-2">
            <span class="w-1.5 h-1.5 rounded-full bg-amber-400"></span> Sakit
          </button>
          <button type="button" onclick="filterDariSidebar('Alpa')" class="w-full text-left text-xs text-slate-300 hover:text-red-300 py-1.5 px-2 rounded-lg hover:bg-slate-700/40 transition flex items-center gap-2">
            <span class="w-1.5 h-1.5 rounded-full bg-red-400"></span> Alpa
          </button>
        </div>
      </div>

      <!-- Absen Cepat Hari Ini -->
      <button type="button" onclick="if (typeof bukaModalAbsenCepat === 'function') { bukaModalAbsenCepat(); } else { window.location.href = 'index.php'; }" title="Absen Cepat"
        class="w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-slate-300 hover:bg-slate-700/50 hover:text-white transition-all duration-200">
        <i data-lucide="user-check" class="w-5 h-5 text-teal-400 shrink-0"></i>
        <span class="sidebar-text text-sm font-medium truncate">Absen Cepat</span>
      </button>

      <!-- Accordion: Urutkan Data -->
      <div>
        <button type="button" onclick="toggleSubmenu('submenuUrutan', 'chevronUrutan')" title="Urutkan Data"
          class="w-full flex items-center justify-between px-3 py-2.5 rounded-xl text-slate-300 hover:bg-slate-700/50 hover:text-white transition-all duration-200">
          <span class="flex items-center gap-3 min-w-0">
            <i data-lucide="arrow-up-down" class="w-5 h-5 text-teal-400 shrink-0"></i>
            <span class="sidebar-text text-sm font-medium truncate">Urutkan Data</span>
          </span>
          <i data-lucide="chevron-down" id="chevronUrutan" class="sidebar-text w-4 h-4 text-slate-400 transition-transform duration-200 shrink-0"></i>
        </button>
        <div id="submenuUrutan" class="sidebar-submenu hidden pl-10 pr-2 py-1 space-y-1">
          <button type="button" onclick="urutDariSidebar('nama_asc')" class="w-full text-left text-xs text-slate-300 hover:text-teal-300 py-1.5 px-2 rounded-lg hover:bg-slate-700/40 transition">
            Abjad Nama (A–Z)
          </button>
          <button type="button" onclick="urutDariSidebar('nim_asc')" class="w-full text-left text-xs text-slate-300 hover:text-teal-300 py-1.5 px-2 rounded-lg hover:bg-slate-700/40 transition">
            NIM (Terkecil)
          </button>
          <button type="button" onclick="urutDariSidebar('tanggal_desc')" class="w-full text-left text-xs text-slate-300 hover:text-teal-300 py-1.5 px-2 rounded-lg hover:bg-slate-700/40 transition">
            Tanggal Terbaru
          </button>
          <button type="button" onclick="urutDariSidebar('pertemuan_asc')" class="w-full text-left text-xs text-slate-300 hover:text-teal-300 py-1.5 px-2 rounded-lg hover:bg-slate-700/40 transition">
            Pertemuan (1–16)
          </button>
        </div>
      </div>

      <!-- Cetak Laporan -->
      <a href="includes/print.php" title="Cetak Laporan"
        onclick="const btn=document.getElementById('btnCetakLaporan'); if(btn){ this.href=btn.href; }"
        class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-slate-300 hover:bg-slate-700/50 hover:text-white transition-all duration-200">
        <i data-lucide="printer" class="w-5 h-5 text-teal-400 shrink-0"></i>
        <span class="sidebar-text text-sm font-medium truncate">Cetak Laporan</span>
      </a>

      <!-- Accordion: Panduan -->
      <div>
        <button type="button" onclick="toggleSubmenu('submenuPanduan', 'chevronPanduan')" title="Panduan"
          class="w-full flex items-center justify-between px-3 py-2.5 rounded-xl text-slate-300 hover:bg-slate-700/50 hover:text-white transition-all duration-200">
          <span class="flex items-center gap-3 min-w-0">
            <i data-lucide="book-open" class="w-5 h-5 text-teal-400 shrink-0"></i>
            <span class="sidebar-text text-sm font-medium truncate">Panduan</span>
          </span>
          <i data-lucide="chevron-down" id="chevronPanduan" class="sidebar-text w-4 h-4 text-slate-400 transition-transform duration-200 shrink-0"></i>
        </button>
        <div id="submenuPanduan" class="sidebar-submenu hidden pl-10 pr-2 py-1.5">
          <div class="rounded-lg bg-slate-800/70 border border-slate-700/60 p-2.5 text-[11px] text-slate-300 space-y-1 leading-relaxed">
            <p><strong class="text-teal-300">Status:</strong> Hadir, Izin, Sakit, Alpa.</p>
            <p><strong class="text-teal-300">Pertemuan:</strong> 1 s/d 16 sesi kuliah.</p>
            <p><strong class="text-teal-300">Tips:</strong> Klik judul kolom tabel untuk urut cepat.</p>
          </div>
        </div>
      </div>
    </nav>

    <!-- Bottom Profile Card (gaya NALA) -->
    <div class="border-t border-slate-700/60 p-3.5">
      <button type="button" onclick="bukaModalProfil()" title="Edit Profil"
        class="w-full flex items-center gap-3 rounded-xl p-1.5 hover:bg-slate-700/50 transition-all duration-200 text-left">
        <span class="w-9 h-9 rounded-full bg-gradient-to-br from-teal-400 via-teal-500 to-emerald-600 text-white font-bold text-sm flex items-center justify-center shrink-0 shadow-sm">
          <?= htmlspecialchars($inisialNama) ?>
        </span>
        <div class="sidebar-text min-w-0">
          <p class="text-sm font-semibold text-white truncate leading-tight"><?= htmlspecialchars($profil['nama']) ?></p>
          <p class="text-xs text-slate-400 truncate mt-0.5"><?= htmlspecialchars($profil['role']) ?></p>
        </div>
      </button>
    </div>
  </aside>
  <div class="flex-1 flex flex-col overflow-y-auto">
    <header class="bg-white border-b border-gray-200/80 shadow-sm shrink-0 h-[72px] flex items-center px-8 justify-between relative z-30">
      <div>
        <div class="text-lg font-bold text-slate-800 leading-snug">Dashboard Mahasiswa</div>
        <div id="tanggalRealtime" class="text-xs text-slate-500 mt-0.5"><?= date('l, j F Y') ?></div>
      </div>

      <!-- Notifikasi & Profil Administrator -->
      <div class="flex items-center gap-3">
        <!-- Tombol & Dropdown Notifikasi -->
        <div class="relative" id="notifWrapper">
          <button type="button" id="btnNotif" onclick="toggleDropdown('notifDropdown', 'profilDropdown')"
            class="group relative p-2 rounded-full text-slate-600 hover:bg-teal-50 hover:text-teal-600 transition-all duration-200 active:scale-90 focus:outline-none"
            aria-label="Notifikasi" aria-expanded="false">
            <i data-lucide="bell" class="w-6 h-6 text-slate-600 group-hover:text-teal-600 transition-all duration-200 group-hover:scale-110"></i>
            <span id="notifBadge" class="<?= $jumlahNotif > 0 ? '' : 'hidden' ?> absolute top-1 right-1 min-w-[18px] h-[18px] px-1 bg-red-500 text-white text-[10px] font-bold rounded-full flex items-center justify-center leading-none transition-transform duration-200">
              <?= $jumlahNotif ?>
            </span>
          </button>

          <div id="notifDropdown" class="opacity-0 scale-95 -translate-y-1 pointer-events-none invisible transition-all duration-200 ease-out origin-top-right absolute right-0 mt-2 w-80 bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden z-40">
            <div class="flex items-center justify-between px-4 py-3 border-b border-gray-100">
              <span class="font-bold text-slate-800 text-sm">Notifikasi</span>
              <form id="formBacaSemuaNotif" method="POST" action="index.php" class="<?= $jumlahNotif > 0 ? '' : 'hidden' ?>">
                <input type="hidden" name="aksi" value="baca_notif">
                <button type="submit" class="text-xs text-teal-600 hover:underline font-medium">
                  Tandai dibaca
                </button>
              </form>
            </div>

            <div id="notifDropdownBody">
            <?php if ($jumlahNotif === 0): ?>
              <div class="py-10 px-4 text-center">
                <div class="w-9 h-9 rounded-full bg-slate-400/80 text-white flex items-center justify-center mx-auto mb-3">
                  <i data-lucide="check" class="w-5 h-5"></i>
                </div>
                <p class="text-sm text-slate-400">Tidak ada yang perlu ditindaklanjuti</p>
              </div>
            <?php else: ?>
              <div class="max-h-72 overflow-y-auto divide-y divide-gray-100">
                <?php foreach ($warningsList as $warn): ?>
                  <div class="px-4 py-3 bg-red-50/70 flex items-start gap-2.5">
                    <span class="text-[11px] font-bold px-2 py-0.5 rounded bg-red-100 text-red-700 shrink-0">
                      <?= htmlspecialchars((string) $warn['persentase']) ?>%
                    </span>
                    <div class="min-w-0">
                      <p class="text-xs font-semibold text-red-800">Kehadiran &lt; 75% (Syarat UAS)</p>
                      <p class="text-sm font-medium text-slate-800 truncate"><?= htmlspecialchars($warn['nama_mahasiswa']) ?></p>
                      <p class="text-xs text-slate-500">NIM <?= htmlspecialchars((string) $warn['mahasiswa_id']) ?> &bull; <?= (int) $warn['total_hadir'] ?>/<?= (int) $warn['total_pertemuan'] ?> Hadir</p>
                    </div>
                  </div>
                <?php endforeach; ?>
                <?php foreach ($notifList as $notif): ?>
                  <?php
                    $badgeClass = match ($notif['status']) {
                        'Alpa'  => 'bg-red-100 text-red-700',
                        'Sakit' => 'bg-amber-100 text-amber-700',
                        default => 'bg-blue-100 text-blue-700',
                    };
                  ?>
                  <div class="px-4 py-3 hover:bg-slate-50 flex items-start justify-between gap-2">
                    <div class="min-w-0">
                      <div class="flex items-center gap-2">
                        <span class="text-xs font-semibold px-2 py-0.5 rounded <?= $badgeClass ?>">
                          <?= htmlspecialchars($notif['status']) ?>
                        </span>
                        <span class="text-xs text-slate-400">Pertemuan <?= (int) $notif['pertemuan_ke'] ?></span>
                      </div>
                      <p class="text-sm font-medium text-slate-800 truncate mt-1">
                        <?= htmlspecialchars($notif['nama_mahasiswa']) ?>
                      </p>
                      <p class="text-xs text-slate-500">
                        NIM <?= htmlspecialchars((string) $notif['mahasiswa_id']) ?> &bull; <?= htmlspecialchars($notif['tanggal_presensi']) ?>
                      </p>
                      <?php if (!empty($notif['keterangan'])): ?>
                        <p class="text-xs text-slate-400 truncate mt-0.5"><?= htmlspecialchars($notif['keterangan']) ?></p>
                      <?php endif; ?>
                    </div>
                    <form method="POST" action="index.php" class="shrink-0">
                      <input type="hidden" name="aksi" value="baca_notif">
                      <input type="hidden" name="notif_id" value="<?= (int) $notif['id'] ?>">
                      <button type="submit" title="Tandai selesai" class="text-slate-400 hover:text-teal-600 p-1">
                        <i data-lucide="check" class="w-4 h-4"></i>
                      </button>
                    </form>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
            </div>
          </div>
        </div>

        <!-- Tombol & Dropdown Profil Administrator -->
        <div class="relative" id="profilWrapper">
          <button type="button" id="btnProfil" onclick="toggleDropdown('profilDropdown', 'notifDropdown')"
            class="flex items-center gap-2.5 bg-slate-100/90 hover:bg-slate-200/80 rounded-xl px-3 py-1.5 transition-all duration-200 active:scale-95 focus:outline-none"
            aria-expanded="false">
            <span class="w-8 h-8 rounded-full bg-gradient-to-br from-teal-400 via-teal-500 to-emerald-600 text-white font-semibold text-sm flex items-center justify-center relative shadow-sm">
              <?= htmlspecialchars($inisialNama) ?>
            </span>
            <span class="text-sm font-medium text-slate-700"><?= htmlspecialchars($namaPendek) ?></span>
            <i data-lucide="chevron-down" id="profilChevron" class="w-4 h-4 text-slate-500 transition-transform duration-200 ease-out"></i>
          </button>

          <div id="profilDropdown" class="opacity-0 scale-95 -translate-y-1 pointer-events-none invisible transition-all duration-200 ease-out origin-top-right absolute right-0 mt-2 w-64 bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden z-40">
            <div class="px-4 py-3 border-b border-gray-100 flex items-center gap-3">
              <div class="w-10 h-10 rounded-full bg-gradient-to-br from-teal-400 via-teal-500 to-emerald-600 text-white flex items-center justify-center shrink-0 shadow-sm">
                <i data-lucide="user" class="w-5 h-5"></i>
              </div>
              <div class="min-w-0">
                <p class="text-sm font-semibold text-slate-800 truncate"><?= htmlspecialchars($profil['nama']) ?></p>
                <p class="text-xs text-slate-500 truncate"><?= htmlspecialchars($profil['role']) ?></p>
              </div>
            </div>
            <div class="py-1">
              <button type="button" onclick="bukaModalProfil()"
                class="w-full px-4 py-2.5 text-left text-sm text-slate-700 hover:bg-slate-50 flex items-center gap-3 transition">
                <i data-lucide="user-pen" class="w-4 h-4 text-slate-500"></i>
                <span>Edit Profil</span>
              </button>
              <form method="POST" action="index.php" class="border-t border-gray-100">
                <input type="hidden" name="auth_aksi" value="logout">
                <button type="submit" class="w-full px-4 py-2.5 text-left text-sm text-red-600 hover:bg-red-50 flex items-center gap-3 transition">
                  <i data-lucide="log-out" class="w-4 h-4"></i><span>Logout</span>
                </button>
              </form>
            </div>
          </div>
        </div>
      </div>
    </header>

    <!-- MODAL EDIT PROFIL ADMINISTRATOR -->
    <div id="modalEditProfil" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50">
      <div class="bg-white rounded-xl shadow-lg w-full max-w-md p-6">
        <div class="flex justify-between items-center border-b pb-3 mb-4">
          <h2 class="text-lg font-bold text-gray-800">Edit Profil</h2>
          <button type="button" onclick="tutupModalProfil()" class="text-gray-400 hover:text-gray-700 text-xl">&times;</button>
        </div>

        <form method="POST" action="index.php" class="space-y-4">
          <input type="hidden" name="aksi" value="edit_profil">

          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Nama Lengkap</label>
            <input type="text" name="profil_nama" value="<?= htmlspecialchars($profil['nama']) ?>" required
              class="w-full border rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500">
          </div>

          <div class="flex justify-end gap-2 pt-3 border-t">
            <button type="button" onclick="tutupModalProfil()"
              class="px-4 py-2 text-sm rounded-lg border text-gray-600 hover:bg-gray-100">
              Batal
            </button>
            <button type="submit"
              class="px-4 py-2 text-sm rounded-lg bg-teal-600 text-white hover:bg-teal-700">
              Simpan Profil
            </button>
          </div>
        </form>
      </div>
    </div>

    <script>
      function toggleSidebar() {
        const sidebar = document.getElementById('sidebar');
        const chevron = document.getElementById('sidebarChevron');
        if (!sidebar) return;

        const isCollapsed = sidebar.classList.toggle('w-20');
        sidebar.classList.toggle('w-64', !isCollapsed);
        if (chevron) chevron.classList.toggle('rotate-180', isCollapsed);

        document.querySelectorAll('.sidebar-text').forEach(el => {
          el.classList.toggle('hidden', isCollapsed);
        });
        if (isCollapsed) {
          document.querySelectorAll('.sidebar-submenu').forEach(el => el.classList.add('hidden'));
        }
      }

      function toggleSubmenu(submenuId, chevronId) {
        const sidebar = document.getElementById('sidebar');
        if (sidebar?.classList.contains('w-20')) {
          toggleSidebar();
        }
        const submenu = document.getElementById(submenuId);
        const chevron = document.getElementById(chevronId);
        if (!submenu) return;
        const willOpen = submenu.classList.contains('hidden');
        submenu.classList.toggle('hidden', !willOpen);
        if (chevron) chevron.classList.toggle('rotate-180', willOpen);
      }

      function setActiveSidebarMode(mode) {
        const map = {
          hari_ini: document.getElementById('navModeHariIni'),
          riwayat: document.getElementById('navModeRiwayat'),
          rekap: document.getElementById('navModeRekap'),
        };
        const activeClasses = ['border-l-4', 'border-teal-400', 'bg-gradient-to-r', 'from-teal-500/20', 'via-teal-500/10', 'to-transparent', 'text-white', 'font-semibold'];
        const idleClasses = ['text-slate-300', 'hover:bg-slate-700/50', 'hover:text-white'];

        Object.entries(map).forEach(([key, btn]) => {
          if (!btn) return;
          if (key === mode) {
            btn.classList.remove(...idleClasses);
            btn.classList.add(...activeClasses);
          } else {
            btn.classList.remove(...activeClasses);
            btn.classList.add(...idleClasses);
          }
        });
      }

      function gantiModeTampilan(mode) {
        setActiveSidebarMode(mode);
        if (typeof window.setModePresensi === 'function') {
          window.setModePresensi(mode);
        } else {
          window.location.href = 'index.php?mode=' + encodeURIComponent(mode);
        }
      }

      function filterDariSidebar(status) {
        const selectStatus = document.getElementById('filterStatus');
        if (selectStatus && typeof window.setModePresensi === 'function') {
          selectStatus.value = status;
          if (window.currentMode === 'rekap') {
            setActiveSidebarMode('riwayat');
            window.setModePresensi('riwayat');
          } else if (typeof muatDataPresensi === 'function') {
            muatDataPresensi().catch(err => {
              if (typeof tampilkanNotifikasi === 'function') tampilkanNotifikasi(err.message, 'error');
            });
          }
        } else {
          window.location.href = 'index.php';
        }
      }

      function urutDariSidebar(sortKey) {
        const selectSort = document.getElementById('filterSort');
        if (selectSort && typeof muatDataPresensi === 'function') {
          selectSort.value = sortKey;
          if (typeof perbaruiIkonUrutan === 'function') perbaruiIkonUrutan();
          if (window.currentMode === 'rekap' && typeof window.setModePresensi === 'function') {
            setActiveSidebarMode('riwayat');
            window.setModePresensi('riwayat');
          } else {
            muatDataPresensi().catch(err => {
              if (typeof tampilkanNotifikasi === 'function') tampilkanNotifikasi(err.message, 'error');
            });
          }
        } else {
          window.location.href = 'index.php';
        }
      }

      function setDropdownOpen(el, open) {
        if (!el) return;
        if (open) {
          el.classList.remove('opacity-0', 'scale-95', '-translate-y-1', 'pointer-events-none', 'invisible');
          el.classList.add('opacity-100', 'scale-100', 'translate-y-0', 'pointer-events-auto', 'visible');
        } else {
          el.classList.add('opacity-0', 'scale-95', '-translate-y-1', 'pointer-events-none', 'invisible');
          el.classList.remove('opacity-100', 'scale-100', 'translate-y-0', 'pointer-events-auto', 'visible');
        }
        if (el.id === 'profilDropdown') {
          document.getElementById('profilChevron')?.classList.toggle('rotate-180', open);
          document.getElementById('btnProfil')?.setAttribute('aria-expanded', String(open));
        }
        if (el.id === 'notifDropdown') {
          document.getElementById('btnNotif')?.setAttribute('aria-expanded', String(open));
        }
      }

      function toggleDropdown(targetId, otherId) {
        const target = document.getElementById(targetId);
        const other = document.getElementById(otherId);
        const isClosed = target?.classList.contains('invisible');
        setDropdownOpen(other, false);
        setDropdownOpen(target, Boolean(isClosed));
      }

      function bukaModalProfil() {
        setDropdownOpen(document.getElementById('profilDropdown'), false);
        const modalProfil = document.getElementById('modalEditProfil');
        if (modalProfil) {
          modalProfil.classList.remove('hidden');
          modalProfil.classList.add('flex');
        }
      }

      function tutupModalProfil() {
        const modalProfil = document.getElementById('modalEditProfil');
        if (modalProfil) {
          modalProfil.classList.add('hidden');
          modalProfil.classList.remove('flex');
        }
      }

      document.addEventListener('click', function (e) {
        const notifWrapper = document.getElementById('notifWrapper');
        const profilWrapper = document.getElementById('profilWrapper');
        if (notifWrapper && !notifWrapper.contains(e.target)) {
          setDropdownOpen(document.getElementById('notifDropdown'), false);
        }
        if (profilWrapper && !profilWrapper.contains(e.target)) {
          setDropdownOpen(document.getElementById('profilDropdown'), false);
        }
      });

      function updateTanggalRealtime() {
        const el = document.getElementById('tanggalRealtime');
        if (!el) return;
        const now = new Date();
        const hari = new Intl.DateTimeFormat('en-GB', { weekday: 'long' }).format(now);
        const tanggal = new Intl.DateTimeFormat('en-GB', { day: 'numeric', month: 'long', year: 'numeric' }).format(now);
        el.textContent = `${hari}, ${tanggal}`;
      }
      updateTanggalRealtime();
      setInterval(updateTanggalRealtime, 1000);

      function escapeHeaderHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, function (ch) {
          return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[ch];
        });
      }

      window.sinkronNotifHeader = function (notifications, warnings) {
        const list = Array.isArray(notifications) ? notifications : [];
        const warnList = Array.isArray(warnings) ? warnings : [];
        const totalCount = list.length + warnList.length;
        const badge = document.getElementById('notifBadge');
        const btnSemua = document.getElementById('formBacaSemuaNotif');
        const body = document.getElementById('notifDropdownBody');

        if (badge) {
          badge.textContent = totalCount;
          badge.classList.toggle('hidden', totalCount === 0);
        }
        if (btnSemua) {
          btnSemua.classList.toggle('hidden', totalCount === 0);
        }
        if (!body) return;

        if (totalCount === 0) {
          body.innerHTML = `
            <div class="py-10 px-4 text-center">
              <div class="w-9 h-9 rounded-full bg-slate-400/80 text-white flex items-center justify-center mx-auto mb-3">
                <i data-lucide="check" class="w-5 h-5"></i>
              </div>
              <p class="text-sm text-slate-400">Tidak ada yang perlu ditindaklanjuti</p>
            </div>`;
          window.pasangIkon();
          return;
        }

        const warnHtml = warnList.map(function (warn) {
          return `
            <div class="px-4 py-3 bg-red-50/70 flex items-start gap-2.5">
              <span class="text-[11px] font-bold px-2 py-0.5 rounded bg-red-100 text-red-700 shrink-0">
                ${escapeHeaderHtml(warn.persentase)}%
              </span>
              <div class="min-w-0">
                <p class="text-xs font-semibold text-red-800">Kehadiran &lt; 75% (Syarat UAS)</p>
                <p class="text-sm font-medium text-slate-800 truncate">${escapeHeaderHtml(warn.nama_mahasiswa)}</p>
                <p class="text-xs text-slate-500">NIM ${escapeHeaderHtml(warn.mahasiswa_id)} &bull; ${Number(warn.total_hadir)}/${Number(warn.total_pertemuan)} Hadir</p>
              </div>
            </div>`;
        }).join('');

        const itemsHtml = list.map(function (notif) {
          const badgeClass = notif.status === 'Alpa'
            ? 'bg-red-100 text-red-700'
            : (notif.status === 'Sakit' ? 'bg-amber-100 text-amber-700' : 'bg-blue-100 text-blue-700');
          const ketHtml = notif.keterangan
            ? `<p class="text-xs text-slate-400 truncate mt-0.5">${escapeHeaderHtml(notif.keterangan)}</p>`
            : '';

          return `
            <div class="px-4 py-3 hover:bg-slate-50 flex items-start justify-between gap-2">
              <div class="min-w-0">
                <div class="flex items-center gap-2">
                  <span class="text-xs font-semibold px-2 py-0.5 rounded ${badgeClass}">${escapeHeaderHtml(notif.status)}</span>
                  <span class="text-xs text-slate-400">Pertemuan ${Number(notif.pertemuan_ke)}</span>
                </div>
                <p class="text-sm font-medium text-slate-800 truncate mt-1">${escapeHeaderHtml(notif.nama_mahasiswa)}</p>
                <p class="text-xs text-slate-500">NIM ${escapeHeaderHtml(notif.mahasiswa_id)} &bull; ${escapeHeaderHtml(notif.tanggal_presensi)}</p>
                ${ketHtml}
              </div>
              <form method="POST" action="index.php" class="shrink-0">
                <input type="hidden" name="aksi" value="baca_notif">
                <input type="hidden" name="notif_id" value="${Number(notif.id)}">
                <button type="submit" title="Tandai selesai" class="text-slate-400 hover:text-teal-600 p-1">
                  <i data-lucide="check" class="w-4 h-4"></i>
                </button>
              </form>
            </div>`;
        }).join('');

        body.innerHTML = `<div class="max-h-72 overflow-y-auto divide-y divide-gray-100">${warnHtml}${itemsHtml}</div>`;
        window.pasangIkon();
      };
    </script>

    <main class="px-8 py-6 flex-1">

<?php
date_default_timezone_set('Asia/Jakarta');
$userSession = user_login();
$roleRaw     = strtolower((string) ($userSession['role'] ?? 'mahasiswa'));
$profil      = [
    'nama' => (string) ($userSession['nama'] ?? 'Pengguna'),
    'role' => ucfirst($roleRaw),
];
$namaParts    = preg_split('/\s+/', trim($profil['nama']));
$namaPendek   = $namaParts[0] ?? 'User';
$inisialNama  = strtoupper(substr($namaPendek, 0, 1));
$notifList    = $notif_list ?? [];
$warningsList = $warnings_list ?? [];
$jumlahNotif  = count($notifList) + count($warningsList);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Presensi Perkuliahan - SIAKAD UNIM</title>
  <link rel="icon" type="image/png" href="assets/logo-unim2.png">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <script>
    (function () {
      try {
        var saved = localStorage.getItem('unimTheme');
        if (saved === 'dark') document.documentElement.dataset.theme = 'dark';
        else document.documentElement.dataset.theme = 'light';
        if (sessionStorage.getItem('masukDash')) {
          sessionStorage.removeItem('masukDash');
          document.documentElement.classList.add('masuk-dash');
        }
      } catch (e) {}
    })();
  </script>
  <script src="https://cdn.tailwindcss.com"></script>
  <script defer src="https://unpkg.com/lucide@latest"></script>
  <style>
    :root {
      --font-sans: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
      --font-mono: 'JetBrains Mono', ui-monospace, monospace;
      --lime: #6dff2f;
      --lime-deep: #3fd00f;
      --forest-950: #051008;
      --forest-900: #08180c;
      --forest-850: #0e2413;
      --forest-800: #15331c;

      /* Light academic workspace tokens */
      --bg-canvas: #f2f5f0;
      --bg-surface: #ffffff;
      --bg-subtle: #e9efe6;
      --bg-hover: #eff4ed;
      --bg-input: #ffffff;
      --ink-1: #0c1c10;
      --ink-2: #3b5240;
      --ink-3: #5b7360;
      --line: #d6e0d2;
      --line-strong: #bccbb7;
      --cta-bg: #1c6b10;
      --cta-bg-hover: #15530b;
      --cta-ink: #ffffff;
      --cta-ring: rgba(28, 107, 16, 0.25);
      --accent-text: #18600d;
      --accent-soft: #e3f3dc;
      --shadow-card: 0 1px 3px rgba(9, 24, 13, 0.05), 0 10px 26px -12px rgba(9, 24, 13, 0.08);
    }

    html[data-theme="dark"] {
      --bg-canvas: #040c06;
      --bg-surface: #0a180d;
      --bg-subtle: #0f2314;
      --bg-hover: #132b19;
      --bg-input: #071209;
      --ink-1: #edf6ea;
      --ink-2: #b5ccb0;
      --ink-3: #88a682;
      --line: rgba(109, 255, 47, 0.15);
      --line-strong: rgba(109, 255, 47, 0.28);
      --cta-bg: #6dff2f;
      --cta-bg-hover: #84ff4f;
      --cta-ink: #052008;
      --cta-ring: rgba(109, 255, 47, 0.26);
      --accent-text: #7dff45;
      --accent-soft: rgba(109, 255, 47, 0.13);
      --shadow-card: 0 16px 40px rgba(0, 0, 0, 0.45);
    }

    body {
      font-family: var(--font-sans);
      background-color: var(--bg-canvas);
      color: var(--ink-1);
      transition: background-color .25s ease, color .25s ease;
    }

    .font-mono-num {
      font-family: var(--font-mono);
      font-variant-numeric: tabular-nums;
    }

    /* Affordances & Keyboard Focus (R-32, R-39) */
    a[href], button:not(:disabled), select:not(:disabled), input[type="checkbox"]:not(:disabled), input[type="date"]:not(:disabled) {
      cursor: pointer;
    }
    button:disabled, select:disabled, input:disabled {
      cursor: not-allowed;
    }
    :is(a, button, input, select, textarea):focus-visible {
      outline: 2px solid var(--cta-bg);
      outline-offset: 2px;
    }
    #sidebar :is(a, button):focus-visible {
      outline: 2px solid var(--lime);
      outline-offset: 2px;
    }

    /* Surface utility classes mapped to theme tokens */
    .u-surface {
      background-color: var(--bg-surface);
      border: 1px solid var(--line);
      box-shadow: var(--shadow-card);
    }
    .u-topbar {
      background-color: var(--bg-surface);
      border-bottom: 1px solid var(--line);
    }
    .u-subtle {
      background-color: var(--bg-subtle);
      border-color: var(--line);
    }
    .u-input {
      background-color: var(--bg-input);
      border: 1px solid var(--line-strong);
      color: var(--ink-1);
    }
    .u-input::placeholder {
      color: var(--ink-3);
    }
    .u-input:focus {
      border-color: var(--cta-bg);
      box-shadow: 0 0 0 3px var(--cta-ring);
      outline: none;
    }
    .u-ink-1 { color: var(--ink-1); }
    .u-ink-2 { color: var(--ink-2); }
    .u-ink-3 { color: var(--ink-3); }
    .u-border { border-color: var(--line); }
    .u-danger-text { color: #b91c1c; }
    html[data-theme="dark"] .u-danger-text { color: #fca5a5; }

    .u-btn-primary {
      background-color: var(--cta-bg);
      color: var(--cta-ink);
      font-weight: 700;
      transition: background-color .18s ease, transform .15s ease, box-shadow .18s ease;
    }
    .u-btn-primary:hover:not(:disabled) {
      background-color: var(--cta-bg-hover);
      transform: translateY(-1px);
    }
    .u-btn-primary:active:not(:disabled) {
      transform: translateY(0) scale(0.98);
    }

    .u-btn-secondary {
      background-color: var(--bg-surface);
      color: var(--ink-1);
      border: 1px solid var(--line-strong);
      font-weight: 600;
      transition: background-color .18s ease, border-color .18s ease, transform .15s ease;
    }
    .u-btn-secondary:hover:not(:disabled) {
      background-color: var(--bg-hover);
    }
    .u-btn-secondary:active:not(:disabled) {
      transform: scale(0.98);
    }

    .u-btn-ghost {
      background-color: transparent;
      color: var(--ink-2);
      border: 1px solid transparent;
      font-weight: 600;
      transition: background-color .18s ease, color .18s ease;
    }
    .u-btn-ghost:hover:not(:disabled) {
      background-color: var(--bg-hover);
      color: var(--ink-1);
    }

    .u-row-hover:hover {
      background-color: var(--bg-hover);
    }

    /* Status badges readable in both light & dark modes (R-25) */
    .badge-hadir { background: #dcfce7; color: #14532d; border: 1px solid #bbf7d0; }
    .badge-izin  { background: #dbeafe; color: #1e3a8a; border: 1px solid #bfdbfe; }
    .badge-sakit { background: #fef3c7; color: #78350f; border: 1px solid #fde68a; }
    .badge-alpa  { background: #fee2e2; color: #7f1d1d; border: 1px solid #fecaca; }

    html[data-theme="dark"] .badge-hadir { background: rgba(74, 222, 128, 0.16); color: #86efac; border-color: rgba(74, 222, 128, 0.32); }
    html[data-theme="dark"] .badge-izin  { background: rgba(96, 165, 250, 0.16); color: #93c5fd; border-color: rgba(96, 165, 250, 0.32); }
    html[data-theme="dark"] .badge-sakit { background: rgba(251, 191, 36, 0.16); color: #fcd34d; border-color: rgba(251, 191, 36, 0.32); }
    html[data-theme="dark"] .badge-alpa  { background: rgba(248, 113, 113, 0.16); color: #fca5a5; border-color: rgba(248, 113, 113, 0.32); }

    /* Sidebar botanical identity aligned with login.php */
    .unim-sidebar {
      background: linear-gradient(180deg, #07150a 0%, #0a1c0e 55%, #051008 100%);
      border-right: 1px solid rgba(109, 255, 47, 0.16);
    }
    .unim-hero {
      background:
        radial-gradient(420px circle at 92% 18%, rgba(109, 255, 47, 0.20), transparent 68%),
        linear-gradient(132deg, #07150a 0%, #162c12 56%, #314b16 100%);
      border: 1px solid rgba(109, 255, 47, 0.25);
    }

    /* Role-based action visibility */
    body[data-role="mahasiswa"] :is([onclick*="AbsenCepat"], [onclick*="bukaModalTambah"], [onclick*="bukaModalEdit"], [onclick*="konfirmasiHapus"], .role-staff-only),
    body[data-role="dosen"] [onclick*="konfirmasiHapus"] {
      display: none !important;
    }

    /* Seamless transition after login.php */
    .masuk-dash body::before {
      content: "";
      position: fixed;
      inset: 0;
      z-index: 9999;
      pointer-events: none;
      background: radial-gradient(circle, #6dff2f, #07150a 72%);
      animation: dashSapu .85s cubic-bezier(.7, 0, .3, 1) forwards;
    }
    @keyframes dashSapu {
      from { clip-path: circle(150% at 50% 45%); }
      to   { clip-path: circle(0% at 50% 45%); }
    }
    .masuk-dash #sidebar { animation: dashSide .6s .25s cubic-bezier(.22, 1, .36, 1) both; }
    .masuk-dash main     { animation: dashMain .7s .32s cubic-bezier(.22, 1, .36, 1) both; }
    @keyframes dashSide { from { opacity: 0; transform: translateX(-28px); } }
    @keyframes dashMain { from { opacity: 0; transform: translateY(18px); } }

    @media (prefers-reduced-motion: reduce) {
      *, *::before, *::after {
        animation-duration: .01ms !important;
        animation-iteration-count: 1 !important;
        transition-duration: .01ms !important;
      }
    }
  </style>
  <script>
    window.pasangIkon = function () { if (window.lucide) lucide.createIcons(); };
    document.addEventListener('DOMContentLoaded', window.pasangIkon);
  </script>
</head>
<body data-role="<?= htmlspecialchars($roleRaw) ?>">
<div class="flex h-screen overflow-hidden relative">

  <!-- Mobile Sidebar Backdrop -->
  <div id="sidebarBackdrop" onclick="tutupSidebarMobile()" aria-hidden="true"
    class="fixed inset-0 bg-black/60 backdrop-blur-[1px] z-40 hidden lg:hidden opacity-0 transition-opacity duration-200"></div>

  <!-- Sidebar Botanical UNIM (selaras dengan login.php) -->
  <aside id="sidebar" aria-label="Navigasi Utama"
    class="unim-sidebar fixed inset-y-0 left-0 z-50 w-64 -translate-x-full lg:static lg:translate-x-0 text-slate-200 flex flex-col shrink-0 transition-all duration-300 ease-out select-none">

    <!-- Brand Header -->
    <div class="px-4 h-[72px] border-b border-[#6dff2f]/15 flex items-center justify-between gap-2 shrink-0">
      <a href="index.php" class="flex items-center gap-3 min-w-0">
        <div class="w-10 h-10 rounded-xl bg-[#102615] border border-[#6dff2f]/35 p-1.5 flex items-center justify-center shrink-0 shadow-sm">
          <img src="assets/logo-unim2.png" alt="Logo Universitas Islam Majapahit" width="28" height="28" class="w-7 h-7 object-contain">
        </div>
        <div class="sidebar-text min-w-0">
          <div class="text-sm font-extrabold tracking-[0.14em] text-white leading-tight truncate">SIAKAD UNIM</div>
          <div class="font-mono-num text-[11px] text-[#9ec98f] mt-0.5 truncate">Presensi · 2026</div>
        </div>
      </a>
      <button type="button" id="btnToggleSidebar" onclick="toggleSidebar()" aria-label="Perkecil atau perlebar sidebar" aria-expanded="true"
        class="hidden lg:inline-flex w-9 h-9 items-center justify-center rounded-lg text-[#9ec98f] hover:text-white hover:bg-white/10 transition-all duration-200 active:scale-90 shrink-0">
        <i data-lucide="panel-left-close" id="sidebarChevron" class="w-4 h-4 transition-transform duration-300" aria-hidden="true"></i>
      </button>
      <button type="button" onclick="tutupSidebarMobile()" aria-label="Tutup menu navigasi"
        class="lg:hidden inline-flex w-10 h-10 items-center justify-center rounded-lg text-[#9ec98f] hover:text-white hover:bg-white/10">
        <i data-lucide="x" class="w-5 h-5" aria-hidden="true"></i>
      </button>
    </div>

    <!-- Menu Utama -->
    <nav class="flex-1 px-3 py-5 space-y-1.5 overflow-y-auto" aria-label="Menu Presensi">
      <div class="sidebar-text px-3 pb-1.5 text-[10.5px] font-mono-num font-semibold tracking-[0.18em] uppercase text-[#88b47b]">
        Tampilan Data
      </div>

      <!-- Mode: Presensi Hari Ini -->
      <button type="button" id="navModeHariIni" onclick="gantiModeTampilan('hari_ini')" title="Presensi Hari Ini" aria-label="Presensi Hari Ini"
        class="nav-mode-btn w-full min-h-[44px] flex items-center gap-3 px-3 py-2.5 rounded-xl bg-[#6dff2f]/15 text-white font-semibold ring-1 ring-[#6dff2f]/40 transition-all duration-200 text-left">
        <i data-lucide="calendar-check-2" class="w-5 h-5 text-[#6dff2f] shrink-0" aria-hidden="true"></i>
        <span class="sidebar-text text-sm truncate">Presensi Hari Ini</span>
      </button>

      <!-- Mode: Riwayat & Arsip -->
      <button type="button" id="navModeRiwayat" onclick="gantiModeTampilan('riwayat')" title="Riwayat dan Arsip" aria-label="Riwayat dan Arsip"
        class="nav-mode-btn w-full min-h-[44px] flex items-center gap-3 px-3 py-2.5 rounded-xl text-[#c7dec0] hover:bg-white/5 hover:text-white transition-all duration-200 text-left">
        <i data-lucide="history" class="w-5 h-5 text-[#86e25b] shrink-0" aria-hidden="true"></i>
        <span class="sidebar-text text-sm font-medium truncate">Riwayat &amp; Arsip</span>
      </button>

      <!-- Mode: Rekap Kehadiran -->
      <button type="button" id="navModeRekap" onclick="gantiModeTampilan('rekap')" title="Rekap Kehadiran UAS" aria-label="Rekap Kehadiran UAS"
        class="nav-mode-btn w-full min-h-[44px] flex items-center gap-3 px-3 py-2.5 rounded-xl text-[#c7dec0] hover:bg-white/5 hover:text-white transition-all duration-200 text-left">
        <i data-lucide="chart-column" class="w-5 h-5 text-[#86e25b] shrink-0" aria-hidden="true"></i>
        <span class="sidebar-text text-sm font-medium truncate">Rekap Kehadiran</span>
      </button>

      <div class="sidebar-text pt-4 px-3 pb-1 text-[10.5px] font-mono-num font-semibold tracking-[0.18em] uppercase text-[#88b47b]">
        Aksi &amp; Filter
      </div>

      <!-- Absen Cepat -->
      <button type="button" onclick="tutupSidebarMobile(); if (typeof bukaModalAbsenCepat === 'function') { bukaModalAbsenCepat(); } else { window.location.href = 'index.php'; }"
        title="Absen Cepat" aria-label="Buka Absen Cepat"
        class="role-staff-only w-full min-h-[44px] flex items-center gap-3 px-3 py-2.5 rounded-xl text-[#c7dec0] hover:bg-white/5 hover:text-white transition-all duration-200 text-left">
        <i data-lucide="user-check" class="w-5 h-5 text-[#86e25b] shrink-0" aria-hidden="true"></i>
        <span class="sidebar-text text-sm font-medium truncate">Absen Cepat</span>
      </button>

      <!-- Accordion: Filter Status Kehadiran -->
      <div>
        <button type="button" onclick="toggleSubmenu('submenuKehadiran', 'chevronKehadiran')" title="Filter Status Kehadiran" aria-expanded="false" aria-controls="submenuKehadiran"
          class="w-full min-h-[44px] flex items-center justify-between px-3 py-2.5 rounded-xl text-[#c7dec0] hover:bg-white/5 hover:text-white transition-all duration-200">
          <span class="flex items-center gap-3 min-w-0">
            <i data-lucide="list-filter" class="w-5 h-5 text-[#86e25b] shrink-0" aria-hidden="true"></i>
            <span class="sidebar-text text-sm font-medium truncate">Filter Status</span>
          </span>
          <i data-lucide="chevron-down" id="chevronKehadiran" class="sidebar-text w-4 h-4 text-[#88b47b] transition-transform duration-200 shrink-0" aria-hidden="true"></i>
        </button>
        <div id="submenuKehadiran" class="sidebar-submenu hidden pl-10 pr-2 py-1 space-y-1">
          <button type="button" onclick="filterDariSidebar('')" class="w-full text-left text-xs text-[#c7dec0] hover:text-white py-2 px-2.5 rounded-lg hover:bg-white/5 transition flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-slate-400"></span> Semua Status
          </button>
          <button type="button" onclick="filterDariSidebar('Hadir')" class="w-full text-left text-xs text-[#c7dec0] hover:text-[#86efac] py-2 px-2.5 rounded-lg hover:bg-white/5 transition flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-emerald-400"></span> Hadir
          </button>
          <button type="button" onclick="filterDariSidebar('Izin')" class="w-full text-left text-xs text-[#c7dec0] hover:text-blue-300 py-2 px-2.5 rounded-lg hover:bg-white/5 transition flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-blue-400"></span> Izin
          </button>
          <button type="button" onclick="filterDariSidebar('Sakit')" class="w-full text-left text-xs text-[#c7dec0] hover:text-amber-300 py-2 px-2.5 rounded-lg hover:bg-white/5 transition flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-amber-400"></span> Sakit
          </button>
          <button type="button" onclick="filterDariSidebar('Alpa')" class="w-full text-left text-xs text-[#c7dec0] hover:text-red-300 py-2 px-2.5 rounded-lg hover:bg-white/5 transition flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-red-400"></span> Alpa
          </button>
        </div>
      </div>

      <!-- Cetak Laporan -->
      <a href="export.php" title="Cetak Laporan PDF"
        onclick="const btn=document.getElementById('btnCetakLaporan'); if(btn){ this.href=btn.href; }"
        class="min-h-[44px] flex items-center gap-3 px-3 py-2.5 rounded-xl text-[#c7dec0] hover:bg-white/5 hover:text-white transition-all duration-200">
        <i data-lucide="printer" class="w-5 h-5 text-[#86e25b] shrink-0" aria-hidden="true"></i>
        <span class="sidebar-text text-sm font-medium truncate">Cetak Laporan</span>
      </a>

      <!-- Accordion: Panduan -->
      <div>
        <button type="button" onclick="toggleSubmenu('submenuPanduan', 'chevronPanduan')" title="Aturan Kehadiran" aria-expanded="false" aria-controls="submenuPanduan"
          class="w-full min-h-[44px] flex items-center justify-between px-3 py-2.5 rounded-xl text-[#c7dec0] hover:bg-white/5 hover:text-white transition-all duration-200">
          <span class="flex items-center gap-3 min-w-0">
            <i data-lucide="book-open-check" class="w-5 h-5 text-[#86e25b] shrink-0" aria-hidden="true"></i>
            <span class="sidebar-text text-sm font-medium truncate">Aturan UAS</span>
          </span>
          <i data-lucide="chevron-down" id="chevronPanduan" class="sidebar-text w-4 h-4 text-[#88b47b] transition-transform duration-200 shrink-0" aria-hidden="true"></i>
        </button>
        <div id="submenuPanduan" class="sidebar-submenu hidden pl-4 pr-2 py-1.5">
          <div class="rounded-xl bg-[#0d2112] border border-[#6dff2f]/20 p-3 text-xs text-[#cde3c6] space-y-1.5 leading-relaxed">
            <p><strong class="text-[#6dff2f]">Syarat UAS:</strong> minimal kehadiran 75% dari pertemuan berjalan.</p>
            <p><strong class="text-[#6dff2f]">Rentang Sesi:</strong> pertemuan ke-1 sampai ke-16.</p>
          </div>
        </div>
      </div>
    </nav>

    <!-- Bottom Profile Card -->
    <div class="border-t border-[#6dff2f]/15 p-3">
      <button type="button" onclick="tutupSidebarMobile(); bukaModalProfil();" title="Edit Profil Pengguna"
        class="w-full min-h-[48px] flex items-center gap-3 rounded-xl p-2 hover:bg-white/5 transition-all duration-200 text-left">
        <span class="w-9 h-9 rounded-full bg-gradient-to-br from-[#8dff4f] to-[#2ea80d] text-[#052008] font-extrabold text-sm flex items-center justify-center shrink-0 shadow-sm">
          <?= htmlspecialchars($inisialNama) ?>
        </span>
        <div class="sidebar-text min-w-0 flex-1">
          <p class="text-sm font-semibold text-white truncate leading-tight"><?= htmlspecialchars($profil['nama']) ?></p>
          <p class="font-mono-num text-[11px] text-[#9ec98f] truncate mt-0.5"><?= htmlspecialchars($profil['role']) ?></p>
        </div>
      </button>
    </div>
  </aside>

  <!-- Main Content Column -->
  <div class="flex-1 flex flex-col min-w-0 overflow-y-auto">
    <header class="u-topbar shrink-0 h-[72px] flex items-center px-4 sm:px-8 justify-between gap-3 sticky top-0 z-30">
      <div class="flex items-center gap-3 min-w-0">
        <button type="button" id="btnMobileMenu" onclick="bukaSidebarMobile()" aria-label="Buka menu navigasi"
          class="lg:hidden w-11 h-11 rounded-xl u-btn-secondary inline-flex items-center justify-center shrink-0">
          <i data-lucide="menu" class="w-5 h-5" aria-hidden="true"></i>
        </button>
        <div class="min-w-0">
          <div class="text-base sm:text-lg font-bold u-ink-1 leading-snug truncate">Presensi Perkuliahan</div>
          <div id="tanggalRealtime" class="text-xs u-ink-3 mt-0.5 truncate"><?= date('d F Y') ?></div>
        </div>
      </div>

      <!-- Theme Toggle, Notifikasi & Profil -->
      <div class="flex items-center gap-2 sm:gap-2.5 shrink-0">
        <!-- Light / Dark Theme Toggle (R-21, R-34) -->
        <button type="button" id="btnTheme" onclick="toggleTheme()" aria-label="Ganti tema terang atau gelap" title="Ganti tema tampilan"
          class="w-11 h-11 rounded-xl u-btn-ghost inline-flex items-center justify-center">
          <i data-lucide="moon" id="iconThemeDark" class="w-5 h-5" aria-hidden="true"></i>
          <i data-lucide="sun" id="iconThemeLight" class="w-5 h-5 hidden" aria-hidden="true"></i>
        </button>

        <!-- Tombol & Dropdown Notifikasi -->
        <div class="relative" id="notifWrapper">
          <button type="button" id="btnNotif" onclick="toggleDropdown('notifDropdown', 'profilDropdown')"
            class="group relative w-11 h-11 rounded-xl u-btn-ghost inline-flex items-center justify-center active:scale-95"
            aria-label="Notifikasi kehadiran" aria-expanded="false" aria-controls="notifDropdown">
            <i data-lucide="bell" class="w-5 h-5 transition-transform duration-200 group-hover:scale-110" aria-hidden="true"></i>
            <span id="notifBadge" class="<?= $jumlahNotif > 0 ? '' : 'hidden' ?> font-mono-num absolute top-1.5 right-1.5 min-w-[18px] h-[18px] px-1 bg-red-600 text-white text-[10px] font-bold rounded-full flex items-center justify-center leading-none">
              <?= $jumlahNotif ?>
            </span>
          </button>

          <div id="notifDropdown" class="opacity-0 scale-95 -translate-y-1 pointer-events-none invisible transition-all duration-200 ease-out origin-top-right absolute right-0 mt-2 w-80 max-w-[calc(100vw-2rem)] u-surface rounded-2xl overflow-hidden z-40">
            <div class="flex items-center justify-between px-4 py-3 border-b u-border">
              <span class="font-bold u-ink-1 text-sm">Tindak Lanjut Presensi</span>
              <form id="formBacaSemuaNotif" method="POST" action="index.php" class="<?= $jumlahNotif > 0 ? '' : 'hidden' ?>">
                <input type="hidden" name="aksi" value="baca_notif">
                <button type="submit" class="text-xs font-semibold hover:underline" style="color: var(--accent-text);">
                  Tandai dibaca
                </button>
              </form>
            </div>

            <div id="notifDropdownBody">
            <?php if ($jumlahNotif === 0): ?>
              <div class="py-9 px-4 text-center">
                <div class="w-9 h-9 rounded-full mx-auto mb-2.5 flex items-center justify-center" style="background: var(--accent-soft); color: var(--accent-text);">
                  <i data-lucide="check" class="w-5 h-5" aria-hidden="true"></i>
                </div>
                <p class="text-sm font-medium u-ink-2">Semua kehadiran aman</p>
                <p class="text-xs u-ink-3 mt-0.5">Tidak ada catatan izin, sakit, alpa, atau kehadiran di bawah 75%.</p>
              </div>
            <?php else: ?>
              <div class="max-h-72 overflow-y-auto divide-y u-border">
                <?php foreach ($warningsList as $warn): ?>
                  <div class="px-4 py-3 bg-red-500/10 flex items-start gap-2.5">
                    <span class="font-mono-num text-[11px] font-bold px-2 py-0.5 rounded-md badge-alpa shrink-0">
                      <?= htmlspecialchars((string) $warn['persentase']) ?>%
                    </span>
                    <div class="min-w-0">
                      <p class="text-xs font-bold u-danger-text">Kehadiran di bawah 75% (Syarat UAS)</p>
                      <p class="text-sm font-semibold u-ink-1 truncate"><?= htmlspecialchars($warn['nama_mahasiswa']) ?></p>
                      <p class="font-mono-num text-xs u-ink-3">NIM <?= htmlspecialchars((string) $warn['mahasiswa_id']) ?> · <?= (int) $warn['total_hadir'] ?>/<?= (int) $warn['total_pertemuan'] ?> Hadir</p>
                    </div>
                  </div>
                <?php endforeach; ?>
                <?php foreach ($notifList as $notif): ?>
                  <?php
                    $badgeClass = match ($notif['status']) {
                        'Alpa'  => 'badge-alpa',
                        'Sakit' => 'badge-sakit',
                        default => 'badge-izin',
                    };
                  ?>
                  <div class="px-4 py-3 u-row-hover flex items-start justify-between gap-2">
                    <div class="min-w-0">
                      <div class="flex items-center gap-2">
                        <span class="text-[11px] font-semibold px-2 py-0.5 rounded-md <?= $badgeClass ?>">
                          <?= htmlspecialchars($notif['status']) ?>
                        </span>
                        <span class="font-mono-num text-xs u-ink-3">Sesi <?= (int) $notif['pertemuan_ke'] ?></span>
                      </div>
                      <p class="text-sm font-semibold u-ink-1 truncate mt-1">
                        <?= htmlspecialchars($notif['nama_mahasiswa']) ?>
                      </p>
                      <p class="font-mono-num text-xs u-ink-3">
                        <?= htmlspecialchars((string) $notif['mahasiswa_id']) ?> · <?= htmlspecialchars($notif['tanggal_presensi']) ?>
                      </p>
                      <?php if (!empty($notif['keterangan'])): ?>
                        <p class="text-xs u-ink-2 truncate mt-0.5"><?= htmlspecialchars($notif['keterangan']) ?></p>
                      <?php endif; ?>
                    </div>
                    <form method="POST" action="index.php" class="shrink-0">
                      <input type="hidden" name="aksi" value="baca_notif">
                      <input type="hidden" name="notif_id" value="<?= (int) $notif['id'] ?>">
                      <button type="submit" aria-label="Tandai notifikasi selesai" title="Tandai selesai"
                        class="w-8 h-8 rounded-lg u-btn-ghost inline-flex items-center justify-center">
                        <i data-lucide="check" class="w-4 h-4" aria-hidden="true"></i>
                      </button>
                    </form>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
            </div>
          </div>
        </div>

        <!-- Tombol & Dropdown Profil -->
        <div class="relative" id="profilWrapper">
          <button type="button" id="btnProfil" onclick="toggleDropdown('profilDropdown', 'notifDropdown')"
            class="min-h-[44px] flex items-center gap-2.5 u-btn-secondary rounded-xl px-2.5 sm:px-3 py-1.5"
            aria-expanded="false" aria-controls="profilDropdown">
            <span class="w-8 h-8 rounded-full bg-gradient-to-br from-[#8dff4f] to-[#2ea80d] text-[#052008] font-extrabold text-xs flex items-center justify-center shrink-0">
              <?= htmlspecialchars($inisialNama) ?>
            </span>
            <span class="hidden sm:inline text-sm font-semibold u-ink-1"><?= htmlspecialchars($namaPendek) ?></span>
            <i data-lucide="chevron-down" id="profilChevron" class="w-4 h-4 u-ink-3 transition-transform duration-200 ease-out" aria-hidden="true"></i>
          </button>

          <div id="profilDropdown" class="opacity-0 scale-95 -translate-y-1 pointer-events-none invisible transition-all duration-200 ease-out origin-top-right absolute right-0 mt-2 w-64 u-surface rounded-2xl overflow-hidden z-40">
            <div class="px-4 py-3.5 border-b u-border flex items-center gap-3">
              <div class="w-10 h-10 rounded-full bg-gradient-to-br from-[#8dff4f] to-[#2ea80d] text-[#052008] font-extrabold flex items-center justify-center shrink-0">
                <?= htmlspecialchars($inisialNama) ?>
              </div>
              <div class="min-w-0">
                <p class="text-sm font-bold u-ink-1 truncate"><?= htmlspecialchars($profil['nama']) ?></p>
                <p class="font-mono-num text-xs u-ink-3 truncate"><?= htmlspecialchars($profil['role']) ?></p>
              </div>
            </div>
            <div class="py-1.5">
              <button type="button" onclick="bukaModalProfil()"
                class="w-full min-h-[42px] px-4 py-2 text-left text-sm u-ink-1 u-row-hover flex items-center gap-3 transition">
                <i data-lucide="user-pen" class="w-4 h-4 u-ink-3" aria-hidden="true"></i>
                <span>Ubah Nama Profil</span>
              </button>
              <form method="POST" action="login.php" class="border-t u-border mt-1 pt-1">
                <input type="hidden" name="auth_aksi" value="logout">
                <button type="submit" class="w-full min-h-[42px] px-4 py-2 text-left text-sm u-danger-text hover:bg-red-500/10 flex items-center gap-3 transition font-medium">
                  <i data-lucide="log-out" class="w-4 h-4" aria-hidden="true"></i>
                  <span>Keluar Sesi</span>
                </button>
              </form>
            </div>
          </div>
        </div>
      </div>
    </header>

    <!-- MODAL EDIT PROFIL -->
    <div id="modalEditProfil" role="dialog" aria-modal="true" aria-labelledby="judulModalProfil"
      onclick="if(event.target===this) tutupModalProfil()"
      class="fixed inset-0 bg-black/60 backdrop-blur-[2px] hidden items-center justify-center z-50 p-4">
      <div class="u-surface rounded-2xl w-full max-w-md p-6">
        <div class="flex justify-between items-center border-b u-border pb-3.5 mb-4">
          <h2 id="judulModalProfil" class="text-lg font-bold u-ink-1">Ubah Nama Profil</h2>
          <button type="button" onclick="tutupModalProfil()" aria-label="Tutup dialog profil"
            class="w-9 h-9 rounded-lg u-btn-ghost inline-flex items-center justify-center">
            <i data-lucide="x" class="w-4 h-4" aria-hidden="true"></i>
          </button>
        </div>

        <form method="POST" action="index.php" class="space-y-4">
          <input type="hidden" name="aksi" value="edit_profil">

          <div>
            <label for="inputProfilNama" class="block text-sm font-semibold u-ink-1 mb-1.5">Nama Lengkap</label>
            <input type="text" id="inputProfilNama" name="profil_nama" value="<?= htmlspecialchars($profil['nama']) ?>" required
              class="w-full min-h-[44px] u-input rounded-xl px-3.5 py-2 text-sm">
          </div>

          <div class="flex justify-end gap-2.5 pt-3.5 border-t u-border">
            <button type="button" onclick="tutupModalProfil()"
              class="min-h-[44px] px-4 py-2 text-sm rounded-xl u-btn-secondary">
              Batal
            </button>
            <button type="submit"
              class="min-h-[44px] px-5 py-2 text-sm rounded-xl u-btn-primary">
              Simpan Perubahan
            </button>
          </div>
        </form>
      </div>
    </div>

    <script>
      function sinkronIkonTema() {
        const isDark = document.documentElement.dataset.theme === 'dark';
        document.getElementById('iconThemeDark')?.classList.toggle('hidden', isDark);
        document.getElementById('iconThemeLight')?.classList.toggle('hidden', !isDark);
      }
      sinkronIkonTema();

      function toggleTheme() {
        const next = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
        document.documentElement.dataset.theme = next;
        try { localStorage.setItem('unimTheme', next); } catch (e) {}
        sinkronIkonTema();
      }

      function bukaSidebarMobile() {
        const sidebar = document.getElementById('sidebar');
        const backdrop = document.getElementById('sidebarBackdrop');
        if (!sidebar || !backdrop) return;
        backdrop.classList.remove('hidden');
        requestAnimationFrame(() => backdrop.classList.replace('opacity-0', 'opacity-100'));
        sidebar.classList.remove('-translate-x-full');
      }

      function tutupSidebarMobile() {
        const sidebar = document.getElementById('sidebar');
        const backdrop = document.getElementById('sidebarBackdrop');
        if (!sidebar || !backdrop) return;
        sidebar.classList.add('-translate-x-full');
        backdrop.classList.replace('opacity-100', 'opacity-0');
        setTimeout(() => backdrop.classList.add('hidden'), 200);
      }

      function toggleSidebar() {
        const sidebar = document.getElementById('sidebar');
        const btn = document.getElementById('btnToggleSidebar');
        const chevron = document.getElementById('sidebarChevron');
        if (!sidebar) return;

        const isCollapsed = sidebar.classList.toggle('w-20');
        sidebar.classList.toggle('w-64', !isCollapsed);
        if (chevron) chevron.classList.toggle('rotate-180', isCollapsed);
        if (btn) btn.setAttribute('aria-expanded', String(!isCollapsed));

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
        const activeClasses = ['bg-[#6dff2f]/15', 'text-white', 'font-semibold', 'ring-1', 'ring-[#6dff2f]/40'];
        const idleClasses = ['text-[#c7dec0]', 'hover:bg-white/5', 'hover:text-white'];

        Object.entries(map).forEach(([key, btn]) => {
          if (!btn) return;
          const icon = btn.querySelector('svg, i');
          if (key === mode) {
            btn.classList.remove(...idleClasses);
            btn.classList.add(...activeClasses);
            icon?.classList.remove('text-[#86e25b]');
            icon?.classList.add('text-[#6dff2f]');
          } else {
            btn.classList.remove(...activeClasses);
            btn.classList.add(...idleClasses);
            icon?.classList.remove('text-[#6dff2f]');
            icon?.classList.add('text-[#86e25b]');
          }
        });

        document.querySelectorAll('[data-mode-tab]').forEach(tab => {
          const active = tab.dataset.modeTab === mode;
          tab.setAttribute('aria-selected', String(active));
          tab.classList.toggle('u-btn-primary', active);
          tab.classList.toggle('u-btn-ghost', !active);
        });
      }

      function gantiModeTampilan(mode) {
        tutupSidebarMobile();
        setActiveSidebarMode(mode);
        if (typeof window.setModePresensi === 'function') {
          window.setModePresensi(mode);
        } else {
          window.location.href = 'index.php?mode=' + encodeURIComponent(mode);
        }
      }

      function filterDariSidebar(status) {
        tutupSidebarMobile();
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
          document.getElementById('inputProfilNama')?.focus();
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

      document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape') return;
        setDropdownOpen(document.getElementById('notifDropdown'), false);
        setDropdownOpen(document.getElementById('profilDropdown'), false);
        tutupSidebarMobile();
        tutupModalProfil();
        if (typeof tutupModal === 'function') tutupModal();
        if (typeof tutupModalAbsenCepat === 'function') tutupModalAbsenCepat();
        if (typeof tutupModalHapus === 'function') tutupModalHapus();
      });

      function updateTanggalRealtime() {
        const el = document.getElementById('tanggalRealtime');
        if (!el) return;
        const now = new Date();
        const formatId = new Intl.DateTimeFormat('id-ID', {
          weekday: 'long',
          day: 'numeric',
          month: 'long',
          year: 'numeric'
        }).format(now);
        el.textContent = formatId;
      }
      updateTanggalRealtime();
      setInterval(updateTanggalRealtime, 30000);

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
            <div class="py-9 px-4 text-center">
              <div class="w-9 h-9 rounded-full mx-auto mb-2.5 flex items-center justify-center" style="background: var(--accent-soft); color: var(--accent-text);">
                <i data-lucide="check" class="w-5 h-5" aria-hidden="true"></i>
              </div>
              <p class="text-sm font-medium u-ink-2">Semua kehadiran aman</p>
              <p class="text-xs u-ink-3 mt-0.5">Tidak ada catatan izin, sakit, alpa, atau kehadiran di bawah 75%.</p>
            </div>`;
          window.pasangIkon();
          return;
        }

        const warnHtml = warnList.map(function (warn) {
          return `
            <div class="px-4 py-3 bg-red-500/10 flex items-start gap-2.5">
              <span class="font-mono-num text-[11px] font-bold px-2 py-0.5 rounded-md badge-alpa shrink-0">
                ${escapeHeaderHtml(warn.persentase)}%
              </span>
              <div class="min-w-0">
                <p class="text-xs font-bold text-red-700">Kehadiran di bawah 75% (Syarat UAS)</p>
                <p class="text-sm font-semibold u-ink-1 truncate">${escapeHeaderHtml(warn.nama_mahasiswa)}</p>
                <p class="font-mono-num text-xs u-ink-3">NIM ${escapeHeaderHtml(warn.mahasiswa_id)} · ${Number(warn.total_hadir)}/${Number(warn.total_pertemuan)} Hadir</p>
              </div>
            </div>`;
        }).join('');

        const itemsHtml = list.map(function (notif) {
          const badgeClass = notif.status === 'Alpa'
            ? 'badge-alpa'
            : (notif.status === 'Sakit' ? 'badge-sakit' : 'badge-izin');
          const ketHtml = notif.keterangan
            ? `<p class="text-xs u-ink-2 truncate mt-0.5">${escapeHeaderHtml(notif.keterangan)}</p>`
            : '';

          return `
            <div class="px-4 py-3 u-row-hover flex items-start justify-between gap-2">
              <div class="min-w-0">
                <div class="flex items-center gap-2">
                  <span class="text-[11px] font-semibold px-2 py-0.5 rounded-md ${badgeClass}">${escapeHeaderHtml(notif.status)}</span>
                  <span class="font-mono-num text-xs u-ink-3">Sesi ${Number(notif.pertemuan_ke)}</span>
                </div>
                <p class="text-sm font-semibold u-ink-1 truncate mt-1">${escapeHeaderHtml(notif.nama_mahasiswa)}</p>
                <p class="font-mono-num text-xs u-ink-3">${escapeHeaderHtml(notif.mahasiswa_id)} · ${escapeHeaderHtml(notif.tanggal_presensi)}</p>
                ${ketHtml}
              </div>
              <form method="POST" action="index.php" class="shrink-0">
                <input type="hidden" name="aksi" value="baca_notif">
                <input type="hidden" name="notif_id" value="${Number(notif.id)}">
                <button type="submit" aria-label="Tandai notifikasi selesai" title="Tandai selesai"
                  class="w-8 h-8 rounded-lg u-btn-ghost inline-flex items-center justify-center">
                  <i data-lucide="check" class="w-4 h-4" aria-hidden="true"></i>
                </button>
              </form>
            </div>`;
        }).join('');

        body.innerHTML = `<div class="max-h-72 overflow-y-auto divide-y u-border">${warnHtml}${itemsHtml}</div>`;
        window.pasangIkon();
      };
    </script>

    <main class="px-4 sm:px-8 py-6 flex-1">

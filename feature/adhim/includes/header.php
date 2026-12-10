<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Sistem Informasi Kampus - Presensi Perkuliahan</title>
  <link rel="icon" type="image/png" href="assets/logo-unim2.png">
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 font-sans">
<div class="flex h-screen overflow-hidden">
  <div class="w-64 bg-slate-800 text-white flex flex-col">
    <div class="p-4 border-b border-slate-700">
      <div class="bg-white rounded px-2.5 py-1.5 mb-2">
        <img src="assets/logo-unim.png" alt="Logo UNIM" class="h-8 w-auto mx-auto object-contain">
      </div>
      <div class="text-sm font-bold tracking-wide text-center text-slate-200">SIAKAD-UNIM</div>
    </div>
    <nav class="flex-1 p-4 space-y-2">
      <a href="index.php" class="block px-4 py-2 rounded bg-slate-700 text-white">
        Presensi Perkuliahan
      </a>
      <a href="includes/print.php" class="block px-4 py-2 rounded text-slate-200 hover:bg-slate-700 hover:text-white transition">
        Cetak Laporan
      </a>
      <!-- Link modul lain nantinya -->
    </nav>
  </div>
  <div class="flex-1 flex flex-col overflow-y-auto">
    <header class="bg-white shadow-sm h-16 flex items-center px-6 justify-between">
      <span class="font-semibold text-gray-700">Dashboard Presensi UNIM</span>
      <span class="font-semibold text-gray-700">Administrator</span>
    </header>
    <main class="p-6 flex-1">

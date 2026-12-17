<?php
require_once 'auth.php';
if (user_login()) { header('Location: index.php'); exit; }
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Login - SIAKAD UNIM</title>
<link rel="icon" href="assets/logo-unim2.png">
<script src="https://unpkg.com/lucide@latest"></script>
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{--x:50%;--y:50%;min-height:100vh;display:flex;flex-direction:column;align-items:center;justify-content:center;padding:32px 16px;font-family:Inter,system-ui,sans-serif;color:#fff;
 background:linear-gradient(150deg,#1b2233,#1c2638,#0d4a4c,#0a5c55);background-size:220% 220%;background-position:0 0}
body:hover{animation:geser 8s ease-in-out infinite alternate}
@keyframes geser{to{background-position:100% 100%}}
body::before{content:"";position:fixed;inset:0;pointer-events:none;opacity:0;transition:opacity .5s;background:radial-gradient(500px circle at var(--x) var(--y),rgba(45,212,191,.22),transparent 70%)}
body:hover::before{opacity:1}
main{position:relative;width:100%;max-width:400px;text-align:center;animation:naik .7s ease both}
@keyframes naik{from{opacity:0;transform:translateY(24px)}}
.logo{width:120px;height:120px;object-fit:contain;filter:drop-shadow(0 0 18px rgba(249,140,30,.55))}
h1{font-size:30px;letter-spacing:.16em;margin-top:16px}
.sub{font-style:italic;font-size:13px;color:#94a3b8;margin:8px 0 28px}
.card{text-align:left;padding:30px;border-radius:16px;background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.16);backdrop-filter:blur(12px)}
h2{font-size:19px;margin-bottom:8px}
label{display:block;font-size:13px;font-weight:600;margin:18px 0 8px}
.field{display:flex;align-items:center;gap:14px;padding:0 14px;border-radius:10px;border:1px solid rgba(255,255,255,.18);background:rgba(255,255,255,.06)}
.field:focus-within{border-color:#2dd4bf}
.field svg{width:18px;height:18px;color:#94a3b8;flex:none}
input{width:100%;padding:13px 0;background:none;border:0;outline:0;color:#fff;font-size:14px}
button.masuk{width:100%;margin-top:26px;padding:14px;border:0;border-radius:10px;color:#fff;font-weight:700;cursor:pointer;display:flex;gap:10px;justify-content:center;align-items:center;background:linear-gradient(90deg,#059e92,#19d0b8);transition:.2s}
button.masuk:hover{transform:translateY(-2px);box-shadow:0 8px 24px rgba(25,208,184,.35)}
button.masuk svg,.link svg{width:17px;height:17px}
.link{display:flex;gap:8px;justify-content:center;align-items:center;width:100%;background:none;border:0;color:#94a3b8;cursor:pointer;margin-top:16px;font-size:14px}
hr{border:0;border-top:1px solid rgba(255,255,255,.14);margin:22px 0}
.daftar{text-align:center;font-size:13px;color:#94a3b8}.daftar a{color:#2dd4bf;font-weight:600;cursor:pointer}
#pesan{min-height:18px;margin-top:12px;font-size:13px;text-align:center;color:#fca5a5}
footer{position:relative;margin-top:32px;font-size:13px;color:#7c93a0}
.goyang{animation:goyang .4s}@keyframes goyang{25%{transform:translateX(-10px)}75%{transform:translateX(10px)}}
main.keluar{animation:keluar .6s ease forwards}@keyframes keluar{to{opacity:0;transform:scale(.9) translateY(-30px)}}
#overlay{position:fixed;inset:0;display:flex;flex-direction:column;gap:16px;align-items:center;justify-content:center;background:#f3f4f6;color:#0f766e;font-weight:600;clip-path:circle(0 at 50% 60%);transition:clip-path .8s ease;pointer-events:none;z-index:9}
#overlay.buka{clip-path:circle(150% at 50% 60%)}
.putar{width:44px;height:44px;border-radius:50%;border:4px solid #99f6e4;border-top-color:#0d9488;animation:putar .8s linear infinite}@keyframes putar{to{transform:rotate(360deg)}}
</style>
</head>
<body>
<main id="kotak">
  <img class="logo" src="assets/logo-unim2.png" alt="Logo UNIM">
  <h1>SIAKAD UNIM</h1>
  <p class="sub">( Sistem Informasi Akademik Universitas Islam Majapahit )</p>
  <form class="card" id="formLogin">
    <h2>Masuk ke Akun</h2>
    <input type="hidden" name="auth_aksi" value="login">
    <label for="u">Username / NIM</label>
    <div class="field"><i data-lucide="user"></i><input id="u" name="username" placeholder="Masukkan username" autocomplete="username" required></div>
    <label for="p">Password</label>
    <div class="field"><i data-lucide="lock"></i><input id="p" type="password" name="password" placeholder="Masukkan password" autocomplete="current-password" required></div>
    <button class="masuk" id="btn"><i data-lucide="log-in"></i> Masuk</button>
    <p id="pesan" role="alert"></p>
    <button type="button" class="link" onclick="info('Hubungi admin untuk reset password.')"><i data-lucide="key-round"></i> Lupa Password?</button>
    <hr>
    <p class="daftar">Belum punya akun? <a onclick="info('Pendaftaran belum tersedia (akun masih simulasi).')">Daftar (Khusus Mahasiswa)</a></p>
  </form>
</main>
<footer>&copy; 2026 Universitas Islam Majapahit. All rights reserved.</footer>
<div id="overlay"><div class="putar"></div>Membuka dashboard presensi…</div>
<script>
if (window.lucide) lucide.createIcons();
document.addEventListener('mousemove', e => {
  document.body.style.setProperty('--x', e.clientX + 'px');
  document.body.style.setProperty('--y', e.clientY + 'px');
});
function info(t) { document.getElementById('pesan').textContent = t; }
formLogin.addEventListener('submit', async e => {
  e.preventDefault();
  btn.disabled = true; info('');
  try {
    const res = await fetch('login.php', { method: 'POST', body: new FormData(formLogin) });
    const json = await res.json();
    if (!json.success) throw new Error(json.message);
    kotak.classList.add('keluar');
    overlay.classList.add('buka');
    setTimeout(() => location.replace('index.php'), 1100);
  } catch (err) {
    info(err.message);
    btn.disabled = false;
    formLogin.classList.remove('goyang'); void formLogin.offsetWidth; formLogin.classList.add('goyang');
  }
});
</script>
</body>
</html>

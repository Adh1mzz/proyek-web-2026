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
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500&family=Plus+Jakarta+Sans:wght@400;500;700;800&display=swap" rel="stylesheet">
<script defer src="https://unpkg.com/lucide@latest"></script>
<style>
*{box-sizing:border-box;margin:0;padding:0}
:root{--g:#6dff2f;--g2:#3fd00f;--mono:'JetBrains Mono',ui-monospace,monospace}
body{--x:50%;--y:50%;min-height:100vh;display:flex;flex-direction:column;align-items:center;justify-content:center;padding:28px 16px;font-family:'Plus Jakarta Sans',system-ui,sans-serif;color:#fff;background:#020b05;overflow-x:hidden}
.bg{position:fixed;inset:0;z-index:-1;pointer-events:none;
 background:radial-gradient(520px circle at var(--x) var(--y),rgba(109,255,47,.20),transparent 70%),radial-gradient(ellipse 70% 55% at 50% 105%,rgba(63,208,15,.42),transparent 70%),repeating-linear-gradient(90deg,rgba(109,255,47,.06) 0 1px,transparent 1px 7px)}
.bg::after{content:"";position:absolute;inset:0;background:radial-gradient(ellipse at 50% 45%,transparent 30%,#020b05 95%)}
.judul{text-align:center;margin-bottom:22px;animation:naik .7s cubic-bezier(.22,1,.36,1) both}
.judul img{width:76px;height:76px;object-fit:contain;filter:drop-shadow(0 0 16px rgba(249,140,30,.5))}
.judul small{display:block;font:500 10.5px var(--mono);letter-spacing:.28em;color:#8ab67e;margin:10px 0 6px}
.judul h1{font-size:38px;line-height:1.02;font-weight:800;letter-spacing:-.02em}.judul h1 span{display:block;color:var(--g);text-shadow:0 0 28px rgba(109,255,47,.55)}
@keyframes naik{from{opacity:0;transform:translateY(20px)}}
.card{position:relative;width:min(368px,100%);padding:26px;border-radius:22px;overflow:hidden;border:2px solid rgba(109,255,47,.22);background:linear-gradient(180deg,#566d1f 0%,#1f3413 42%,#07150a 100%);box-shadow:0 30px 80px rgba(0,0,0,.6);display:grid;animation:naik .8s .08s cubic-bezier(.22,1,.36,1) both;transition:box-shadow .75s ease,border-color .75s ease,opacity .28s ease,transform .28s ease}
.card.keluar{opacity:0;transform:translateY(-6px) scale(.985)}
.card::before{content:"";position:absolute;inset:0;pointer-events:none;opacity:0;transition:opacity .85s cubic-bezier(.22,1,.36,1);background:radial-gradient(circle at 50% 27%,rgba(80,220,30,.38),transparent 54%),#07140a}
.card.proses::before{opacity:.86}.card.sukses::before{opacity:1}
.card>section{grid-area:1/1;position:relative;padding-top:34px}
.brand{position:absolute;z-index:3;top:26px;left:26px;display:flex;align-items:center;gap:8px;font:500 10px var(--mono);letter-spacing:.2em;color:#d6efc0}.brand img{width:20px;height:20px;object-fit:contain}
.card.sukses{border-color:var(--g);box-shadow:0 0 0 1px rgba(109,255,47,.42),0 0 24px 3px rgba(109,255,47,.5),0 0 80px rgba(109,255,47,.25),inset 0 0 30px rgba(109,255,47,.12)}
/* ===== SVG rounded border trace ===== */
.trace-svg{position:absolute;inset:0;width:100%;height:100%;z-index:4;pointer-events:none;overflow:visible}
.trace-glow,.trace-core{fill:none;stroke-linecap:round;opacity:0}
.trace-glow{stroke:var(--g);stroke-width:5;filter:blur(4px);stroke-dasharray:26 100;stroke-dashoffset:26}
.trace-core{stroke:#dcffc4;stroke-width:2.5;stroke-dasharray:26 100;stroke-dashoffset:26}
.card.lari .trace-glow,.card.lari .trace-core{animation:lintas 1.15s cubic-bezier(.4,0,.2,1) forwards}
.card.sukses .trace-glow,.card.sukses .trace-core{opacity:0;transition:opacity .45s ease}
@keyframes lintas{0%{opacity:0;stroke-dashoffset:26}12%{opacity:1}82%{opacity:1}100%{opacity:0;stroke-dashoffset:-100}}
.lbl{display:flex;justify-content:space-between;align-items:center;font-size:12px;color:#a8ec6e;margin:14px 0 7px}
.link-btn{background:none;border:0;padding:2px 4px;border-radius:6px;font:inherit;font-size:12px;color:var(--g);cursor:pointer;transition:color .2s,opacity .2s}
.link-btn:hover{text-decoration:underline;opacity:.92}
.link-btn:focus-visible,.eye:focus-visible,#btn:focus-visible,.go:focus-visible{outline:2px solid var(--g);outline-offset:3px}
h2{font-size:23px;margin:14px 0 6px}.desc{font-size:12.5px;color:#c3d8a7;margin-bottom:12px}
.field{display:flex;align-items:center;gap:10px;padding:0 12px;height:44px;border-radius:12px;background:rgba(2,10,5,.78);border:1.5px solid rgba(109,255,47,.18);transition:border-color .22s ease,box-shadow .22s ease}
.field:focus-within{border-color:var(--g);box-shadow:0 0 0 3px rgba(109,255,47,.16)}
.field>svg{width:16px;height:16px;color:#8cb876;flex:none}
.field input{flex:1;min-width:0;background:none;border:0;outline:0;color:#fff;font:inherit;font-size:13.5px}.field input::placeholder{color:#77926c}
.ok{display:none;width:18px;height:18px;border-radius:50%;background:var(--g2);align-items:center;justify-content:center;flex:none}.ok svg{width:11px;height:11px;color:#04210a;stroke-width:3.5}
.field.valid .ok{display:flex}.eye{background:none;border:0;cursor:pointer;display:flex;padding:6px;border-radius:8px;color:#99bf88;transition:color .2s}.eye:hover{color:#fff}
/* ===== tombol Masuk (track + pill button + smooth spring) ===== */
.track{position:relative;height:76px;margin-top:20px;border-radius:999px;background:linear-gradient(180deg,rgba(0,0,0,.55),rgba(2,12,5,.78));border:1px solid rgba(109,255,47,.22);display:flex;align-items:center;justify-content:center;overflow:hidden;box-shadow:inset 0 2px 14px rgba(0,0,0,.6)}
.ghost,.ring,.tether{position:absolute;left:50%;top:50%;opacity:0;transition:opacity .28s ease;pointer-events:none}
.ghost{width:120px;height:44px;margin:-22px 0 0 -60px;border:1.5px dashed rgba(109,255,47,.72);border-radius:999px}
.ring{width:11px;height:11px;margin:-5.5px 0 0 -5.5px;border:2px solid var(--g);border-radius:50%;background:#06130a;box-shadow:0 0 10px var(--g);z-index:1}
.tether{height:3px;margin-top:-1.5px;transform-origin:0 50%;background:linear-gradient(90deg,rgba(109,255,47,.55),var(--g));box-shadow:0 0 12px var(--g);border-radius:999px}
.track.away .ghost,.track.away .ring,.track.away .tether{opacity:1}
#btn{--bx:0px;--by:0px;--br:0deg;--bs:1;position:relative;z-index:2;width:120px;height:44px;border-radius:999px;border:1px solid rgba(255,255,255,.16);cursor:pointer;font:700 14px 'Plus Jakarta Sans',sans-serif;color:#eef2ea;background:linear-gradient(180deg,#5b6264,#34393b);box-shadow:0 0 16px rgba(109,255,47,.22),0 6px 14px rgba(0,0,0,.5);display:flex;align-items:center;justify-content:center;transform:translate3d(var(--bx),var(--by),0) rotate(var(--br)) scale(var(--bs));will-change:transform;transition:background .35s ease,box-shadow .35s ease,color .35s ease,border-color .35s ease}
#btn.siap{color:#052008;border-color:rgba(255,255,255,.35);background:linear-gradient(180deg,#b2ff72,#5fd91f);box-shadow:0 0 26px rgba(109,255,47,.62),0 6px 14px rgba(0,0,0,.4)}
#btn.siap:active{filter:brightness(.96)}
.sp{display:none;width:17px;height:17px;border-radius:50%;border:2.5px solid rgba(5,32,8,.25);border-top-color:#052008;animation:spin .75s linear infinite}
#btn.muat .sp{display:block}#btn.muat #btnTxt{display:none}@keyframes spin{to{transform:rotate(360deg)}}
.hint{display:flex;gap:8px;align-items:center;justify-content:center;margin-top:12px;font-size:11.5px;color:#b2cc98;min-height:16px;transition:color .25s ease}
.hint i{width:6px;height:6px;border-radius:50%;background:#8a9a80;transition:background .3s ease,box-shadow .3s ease}.hint.siap i{background:var(--g);box-shadow:0 0 8px var(--g)}.hint.siap{color:#d7f5bd}.hint.err{color:#ff9d9d}.hint.err i{background:#ff6b6b}
.keys{text-align:center;margin-top:10px;font-size:11px;color:#8cb07d}.keys kbd{font:500 10px var(--mono);padding:2px 6px;border-radius:5px;background:rgba(255,255,255,.12);color:#d7f1be}
.foot{margin-top:16px;padding-top:14px;border-top:1px solid rgba(109,255,47,.14);text-align:center;font-size:12.5px;color:#b2cc98}
.v-form{transition:opacity .55s cubic-bezier(.22,1,.36,1),filter .55s ease,transform .55s cubic-bezier(.22,1,.36,1)}
.card.proses .v-form{opacity:0;filter:blur(7px);transform:scale(.97);pointer-events:none}
/* ===== layar sukses ===== */
.v-ok{text-align:center;pointer-events:none;display:flex;flex-direction:column;justify-content:center}.card.sukses .v-ok{pointer-events:auto}
.cw{position:relative;width:88px;height:88px;margin:16px auto 16px}
.centang{position:relative;width:88px;height:88px;border-radius:50%;display:flex;align-items:center;justify-content:center;background:radial-gradient(circle at 35% 28%,#c8ff8f,#4fd717 70%);box-shadow:0 0 48px rgba(109,255,47,.62);opacity:0;transform:scale(.4);filter:blur(6px)}
.centang svg{width:38px;height:38px;color:#07260c;stroke-width:3.5}
.card.chk .centang{animation:muncul .75s cubic-bezier(.2,1.3,.36,1) forwards}
@keyframes muncul{to{opacity:1;transform:scale(1);filter:blur(0)}}
.rg{position:absolute;inset:-6px;border-radius:50%;border:1.5px solid rgba(109,255,47,.55);opacity:0}.card.boom .rg{animation:riak 1.3s cubic-bezier(.22,1,.36,1) forwards}.card.boom .rg+.rg{animation-delay:.22s}
@keyframes riak{from{opacity:.8;transform:scale(1)}to{opacity:0;transform:scale(2.25)}}
.st{opacity:0;transform:translateY(10px);transition:opacity .6s cubic-bezier(.22,1,.36,1),transform .6s cubic-bezier(.22,1,.36,1)}.st.on{opacity:1;transform:none}
.v-ok h3{font-size:25px;font-weight:800}.v-ok p{font-size:12.5px;color:#c3d8a7;margin-top:5px}.v-ok p b{color:var(--g)}
.info{margin:18px 0 14px;border-radius:12px;background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.09);text-align:left}
.info div{display:flex;justify-content:space-between;gap:10px;padding:11px 14px;font-size:12px;color:#a3bb97}.info div+div{border-top:1px solid rgba(255,255,255,.07)}.info b{color:#fff;font-weight:700;text-align:right}
.go{width:100%;height:46px;border:0;border-radius:999px;cursor:pointer;font:700 14px 'Plus Jakarta Sans',sans-serif;color:#052008;background:linear-gradient(180deg,#a8ff6a,var(--g2));box-shadow:0 0 28px rgba(109,255,47,.42);display:flex;align-items:center;justify-content:center;gap:8px;transition:transform .2s cubic-bezier(.22,1,.36,1),filter .2s ease}.go:hover{filter:brightness(1.06);transform:translateY(-1px)}.go:active{transform:scale(.98)}.go svg{width:16px;height:16px}
.redir{margin-top:12px;font-size:11.5px;color:#8cb07d}
.goyang{animation:goyang .38s ease}@keyframes goyang{25%{transform:translateX(-8px)}75%{transform:translateX(8px)}}
#fx{position:fixed;inset:0;pointer-events:none;z-index:5}
footer{margin-top:22px;font-size:12px;color:#7ca871}
@media(prefers-reduced-motion:reduce){*,*::before,*::after{animation-duration:.01ms!important;animation-iteration-count:1!important;transition-duration:.01ms!important}}
</style>
</head>
<body>
<div class="bg" aria-hidden="true"></div><canvas id="fx" aria-hidden="true"></canvas>
<header class="judul">
  <img src="assets/logo-unim2.png" alt="Logo Universitas Islam Majapahit" width="76" height="76" fetchpriority="high">
  <small>SISTEM INFORMASI AKADEMIK</small>
  <h1>SIAKAD<span>UNIM</span></h1>
</header>

<main class="card" id="card">
  <div class="brand"><img src="assets/logo-unim2.png" alt="" width="20" height="20">UNIVERSITAS ISLAM MAJAPAHIT</div>
  <svg class="trace-svg" aria-hidden="true">
    <rect class="trace-glow" id="traceGlow" x="1.5" y="1.5" width="365" height="470" rx="21" ry="21" pathLength="100"/>
    <rect class="trace-core" id="traceCore" x="1.5" y="1.5" width="365" height="470" rx="21" ry="21" pathLength="100"/>
  </svg>
  <section class="v-form">
    <h2>Selamat datang</h2>
    <p class="desc">Isi username dan password, lalu klik Masuk untuk melanjutkan.</p>
    <form id="formLogin" novalidate>
      <input type="hidden" name="auth_aksi" value="login">
      <div class="lbl"><label for="u">Username</label></div>
      <div class="field" id="fu"><i data-lucide="user" aria-hidden="true"></i><input id="u" name="username" placeholder="Masukkan username" autocomplete="username"><span class="ok" aria-hidden="true"><i data-lucide="check"></i></span></div>
      <div class="lbl"><label for="p">Password</label><button type="button" class="link-btn" onclick="pesan('Hubungi admin untuk reset password.')">Lupa password?</button></div>
      <div class="field" id="fp"><i data-lucide="lock" aria-hidden="true"></i><input id="p" type="password" name="password" placeholder="Masukkan password" autocomplete="current-password"><button type="button" class="eye" id="eye" aria-label="Tampilkan password"><i data-lucide="eye-off" aria-hidden="true"></i></button><span class="ok" aria-hidden="true"><i data-lucide="check"></i></span></div>
      <div class="track" id="track">
        <div class="ghost" aria-hidden="true"></div><div class="tether" id="tether" aria-hidden="true"></div><div class="ring" aria-hidden="true"></div>
        <button type="submit" id="btn"><span class="sp" aria-hidden="true"></span><span id="btnTxt">Masuk</span></button>
      </div>
      <div class="hint" id="hint" role="status" aria-live="polite"><i></i><span id="hintTxt">Isi kedua kolom agar tombol tenang.</span></div>
      <div class="keys"><kbd>Tab</kbd> fokus tombol · <kbd>Enter</kbd> kirim</div>
    </form>
    <div class="foot">Baru di sini? <button type="button" class="link-btn" onclick="pesan('Pendaftaran belum tersedia (akun masih simulasi).')">Daftar (Khusus Mahasiswa)</button></div>
  </section>

  <section class="v-ok" aria-live="polite">
    <div class="cw"><span class="rg" aria-hidden="true"></span><span class="rg" aria-hidden="true"></span><div class="centang" aria-hidden="true"><i data-lucide="check"></i></div></div>
    <h3 class="st" id="s1">Berhasil masuk!</h3>
    <p class="st" id="s2">Masuk sebagai <b id="okNama"></b> · <span id="okRole"></span></p>
    <div class="info st" id="s3">
      <div><span>Login terakhir</span><b id="okWaktu"></b></div>
      <div><span>Perangkat</span><b id="okDev"></b></div>
    </div>
    <button type="button" class="go st" id="s4">Buka dashboard <i data-lucide="arrow-right" aria-hidden="true"></i></button>
    <div class="redir st" id="s5"></div>
  </section>
</main>
<footer>&copy; 2026 Universitas Islam Majapahit. All rights reserved.</footer>

<script>
const $ = id => document.getElementById(id);
const initIcons = () => { if (window.lucide) lucide.createIcons(); };
document.addEventListener('DOMContentLoaded', initIcons);
initIcons();

const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const finePointer = window.matchMedia('(hover: hover) and (pointer: fine)').matches;

if (!reducedMotion && finePointer) {
  document.addEventListener('pointermove', e => {
    document.body.style.setProperty('--x', e.clientX + 'px');
    document.body.style.setProperty('--y', e.clientY + 'px');
  });
}

function syncTraceRect() {
  const card = $('card');
  if (!card) return;
  const w = Math.max(card.clientWidth - 3, 20);
  const h = Math.max(card.clientHeight - 3, 20);
  ['traceGlow', 'traceCore'].forEach(id => {
    const r = $(id);
    if (!r) return;
    r.setAttribute('width', w);
    r.setAttribute('height', h);
  });
}
syncTraceRect();
if (window.ResizeObserver) {
  new ResizeObserver(syncTraceRect).observe($('card'));
}

/* ---------- validasi + tombol pegas smooth yang menghindar ---------- */
const valid = () => $('u').value.trim() !== '' && $('p').value !== '';
const clamp = (v, min, max) => Math.max(min, Math.min(max, v));
let tx = 0, ty = 0, tr = 0, ts = 1;
let bx = 0, by = 0, br = 0, bs = 1;
let vx = 0, vy = 0, vr = 0, vs = 0;
let dodge = 0, sibuk = false, hovered = false, balikTimer, rafBtn = 0, lastDodge = 0;

function hint(t, kelas = '') { $('hintTxt').textContent = t; $('hint').className = 'hint ' + kelas; }
function pesan(t) { hint(t, 'err'); }

function syncTether(x, y) {
  const dist = Math.hypot(x, y);
  $('tether').style.width = dist.toFixed(1) + 'px';
  $('tether').style.transform = `rotate(${Math.atan2(y, x).toFixed(4)}rad)`;
  $('track').classList.toggle('away', dist > 2.5);
}

function tickSpring() {
  const k = 0.17, d = 0.72;
  vx = (vx + (tx - bx) * k) * d;
  vy = (vy + (ty - by) * k) * d;
  vr = (vr + (tr - br) * k) * d;
  vs = (vs + (ts - bs) * 0.22) * 0.7;

  bx += vx; by += vy; br += vr; bs += vs;

  const btn = $('btn');
  btn.style.setProperty('--bx', bx.toFixed(2) + 'px');
  btn.style.setProperty('--by', by.toFixed(2) + 'px');
  btn.style.setProperty('--br', br.toFixed(2) + 'deg');
  btn.style.setProperty('--bs', bs.toFixed(3));
  syncTether(bx, by);

  const settled =
    Math.abs(tx - bx) < 0.08 && Math.abs(vx) < 0.08 &&
    Math.abs(ty - by) < 0.08 && Math.abs(vy) < 0.08 &&
    Math.abs(tr - br) < 0.05 && Math.abs(vr) < 0.05 &&
    Math.abs(ts - bs) < 0.002 && Math.abs(vs) < 0.002;

  if (settled) {
    bx = tx; by = ty; br = tr; bs = ts;
    vx = vy = vr = vs = 0;
    btn.style.setProperty('--bx', bx + 'px');
    btn.style.setProperty('--by', by + 'px');
    btn.style.setProperty('--br', br + 'deg');
    btn.style.setProperty('--bs', bs);
    syncTether(bx, by);
    rafBtn = 0;
    return;
  }
  rafBtn = requestAnimationFrame(tickSpring);
}

function kickSpring() {
  if (reducedMotion) {
    bx = tx; by = ty; br = tr; bs = ts;
    const btn = $('btn');
    btn.style.setProperty('--bx', bx + 'px');
    btn.style.setProperty('--by', by + 'px');
    btn.style.setProperty('--br', br + 'deg');
    btn.style.setProperty('--bs', bs);
    syncTether(bx, by);
    return;
  }
  if (!rafBtn) rafBtn = requestAnimationFrame(tickSpring);
}

function pulang() {
  tx = 0; ty = 0; tr = 0;
  ts = valid() && hovered && !sibuk ? 1.05 : 1;
  kickSpring();
}

function sinkron() {
  $('fu').classList.toggle('valid', $('u').value.trim() !== '');
  $('fp').classList.toggle('valid', $('p').value !== '');
  const ok = valid();
  $('btn').classList.toggle('siap', ok);
  if (ok) {
    clearTimeout(balikTimer);
    pulang();
    hint('Tertangkap. Klik saja.', 'siap');
  } else if (!sibuk) {
    ts = 1;
    hint(dodge >= 4 ? 'Hampir, tombolnya mulai lelah.' : 'Isi kedua kolom agar tombol tenang.');
  }
}
['u', 'p'].forEach(i => $(i).addEventListener('input', sinkron));

$('eye').onclick = () => {
  const show = $('p').type === 'password';
  $('p').type = show ? 'text' : 'password';
  $('eye').setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
  $('eye').innerHTML = `<i data-lucide="${show ? 'eye' : 'eye-off'}" aria-hidden="true"></i>`;
  initIcons();
};

function menghindar(e) {
  if (valid() || sibuk || reducedMotion) return;
  if (e.pointerType && e.pointerType !== 'mouse') return;

  const btnRect = $('btn').getBoundingClientRect();
  const trackRect = $('track').getBoundingClientRect();
  const hw = btnRect.width / 2, hh = btnRect.height / 2;
  const cx = btnRect.left + hw, cy = btnRect.top + hh;
  const dx = cx - e.clientX, dy = cy - e.clientY;

  const ex = Math.max(Math.abs(dx) - hw, 0);
  const ey = Math.max(Math.abs(dy) - hh, 0);
  const edgeDist = Math.hypot(ex, ey);

  if (edgeDist > 26) return;

  const now = performance.now();
  if (now - lastDodge < 130 && Math.hypot(tx - bx, ty - by) > 14) return;
  lastDodge = now;

  const maxX = Math.max((trackRect.width - btnRect.width) / 2 - 12, 24);
  const maxY = Math.max((trackRect.height - btnRect.height) / 2 - 7, 4);
  const arah = dx === 0 ? (tx >= 0 ? -1 : 1) : Math.sign(dx);
  const langkah = Math.min(maxX, 86);
  let nx = tx + arah * langkah;

  if (Math.abs(nx) > maxX) {
    if (Math.abs(tx) >= maxX - 8 && Math.sign(tx) === arah) {
      nx = -arah * (maxX * 0.88);
    } else {
      nx = arah * maxX;
    }
  }

  const spill = Math.max(0, Math.abs(tx + arah * langkah) - maxX);
  const ny = clamp((dy === 0 ? (ty >= 0 ? -1 : 1) : Math.sign(dy)) * Math.min(maxY, 5 + spill * 0.14), -maxY, maxY);

  tx = nx;
  ty = ny;
  tr = clamp(tx * 0.048, -5.5, 5.5);
  ts = 1;
  kickSpring();

  if (++dodge === 4) hint('Hampir, tombolnya mulai lelah.');
  clearTimeout(balikTimer);
  balikTimer = setTimeout(pulang, 750);
}

$('track').addEventListener('pointermove', menghindar);
$('track').addEventListener('pointerdown', menghindar);
$('track').addEventListener('pointerleave', () => {
  if (!valid() && !sibuk) {
    clearTimeout(balikTimer);
    balikTimer = setTimeout(pulang, 320);
  }
});
$('btn').addEventListener('pointerenter', () => {
  hovered = true;
  if (valid() && !sibuk) { ts = 1.05; kickSpring(); }
});
$('btn').addEventListener('pointerleave', () => {
  hovered = false;
  ts = 1;
  kickSpring();
});

/* ---------- kirim login ---------- */
$('formLogin').addEventListener('submit', async e => {
  e.preventDefault();
  if (sibuk) return;
  if (!valid()) { pesan('Lengkapi dulu username dan password.'); kocok(); return; }
  sibuk = true; ts = 1; kickSpring();
  $('btn').classList.add('muat');
  hint('Mengantar Anda masuk…', 'siap');
  try {
    const res = await fetch('login.php', { method: 'POST', body: new FormData($('formLogin')) });
    const j = await res.json();
    await new Promise(r => setTimeout(r, 700));
    if (!j.success) throw new Error(j.message);
    berhasil(j);
  } catch (err) {
    sibuk = false; $('btn').classList.remove('muat');
    pesan(err.message || 'Gagal terhubung ke server.'); kocok();
  }
});
function kocok() { const c = $('card'); c.classList.remove('goyang'); void c.offsetWidth; c.classList.add('goyang'); }

/* ---------- layar sukses (urutan halus sesuai video referensi) ---------- */
function perangkat() {
  const u = navigator.userAgent;
  const os = /Windows/.test(u) ? 'Windows' : /Android/.test(u) ? 'Android' : /iPhone|iPad/.test(u) ? 'iOS' : /Mac/.test(u) ? 'macOS' : /Linux/.test(u) ? 'Linux' : 'Perangkat';
  const br = /Edg\//.test(u) ? 'Edge' : /OPR\//.test(u) ? 'Opera' : /Chrome\//.test(u) ? 'Chrome' : /Firefox\//.test(u) ? 'Firefox' : /Safari\//.test(u) ? 'Safari' : 'Browser';
  return os + ' · ' + br;
}
function berhasil(j) {
  $('okNama').textContent = j.nama;
  $('okRole').textContent = j.role.charAt(0).toUpperCase() + j.role.slice(1);
  $('okDev').textContent = perangkat();
  $('okWaktu').textContent = 'Hari ini, ' + new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }).replace('.', ':');
  const c = $('card');
  syncTraceRect();
  c.classList.add('proses');
  setTimeout(() => { c.classList.add('lari', 'chk'); if (!reducedMotion) FX.percik(c); }, 380);
  setTimeout(() => c.classList.add('sukses'), 1120);
  setTimeout(() => { c.classList.add('boom'); if (!reducedMotion) FX.confetti(document.querySelector('.centang')); }, 1340);
  ['s1', 's2', 's3', 's4', 's5'].forEach((id, i) => setTimeout(() => $(id).classList.add('on'), 1400 + i * 140));

  let s = 3, redirected = false;
  const ke = () => {
    if (redirected) return;
    redirected = true;
    sessionStorage.setItem('masukDash', '1');
    c.classList.add('keluar');
    setTimeout(() => location.replace('index.php'), reducedMotion ? 10 : 240);
  };
  $('s4').onclick = ke;
  $('s5').textContent = `Mengalihkan dalam ${s} dtk…`;
  setTimeout(() => {
    const iv = setInterval(() => {
      s--;
      if (s <= 0) { clearInterval(iv); ke(); }
      else $('s5').textContent = `Mengalihkan dalam ${s} dtk…`;
    }, 1000);
  }, 2200);
}

/* ---------- efek: percikan putih + confetti beraneka bentuk ---------- */
const FX = (() => {
  const cv = $('fx'), g = cv.getContext('2d'); let P = [], jalan = false;
  const warna = ['#ff9f1c', '#ff5ea8', '#3ec6ff', '#6dff2f', '#b388ff', '#ffd23f', '#2de2c8'];
  const siapkan = () => { cv.width = innerWidth; cv.height = innerHeight; if (!jalan) { jalan = true; loop(); } };
  function percik(card) {
    siapkan(); const r = card.getBoundingClientRect(); let n = 0;
    const iv = setInterval(() => {
      for (let i = 0; i < 4; i++) {
        const sisi = Math.random() * 4 | 0, f = Math.random();
        const x = sisi < 2 ? r.left + f * r.width : (sisi == 2 ? r.left : r.right), y = sisi < 2 ? (sisi ? r.bottom : r.top) : r.top + f * r.height;
        const a = Math.atan2(y - (r.top + r.height / 2), x - (r.left + r.width / 2));
        P.push({ k: 's', x, y, vx: Math.cos(a) * .45, vy: Math.sin(a) * .45 - .12, r: .8 + Math.random() * 1.4, life: 1, d: .01 + Math.random() * .01 });
      }
      if (++n > 45) clearInterval(iv);
    }, 75);
  }
  function confetti(el) {
    siapkan(); const r = el.getBoundingClientRect(), ox = r.left + r.width / 2, oy = r.top + r.height / 2;
    for (let i = 0; i < 85; i++) {
      const a = Math.random() * 6.283, v = 2 + Math.random() * 5.2;
      P.push({ k: ['r', 'r', 'z', 'o', 't'][Math.random() * 5 | 0], x: ox, y: oy, vx: Math.cos(a) * v, vy: Math.sin(a) * v - 2.1, w: 5 + Math.random() * 6, h: 2.5 + Math.random() * 3, rot: Math.random() * 6, vr: (Math.random() - .5) * .28, c: warna[Math.random() * warna.length | 0], life: 1, d: .006 + Math.random() * .004 });
    }
  }
  function loop() {
    g.clearRect(0, 0, cv.width, cv.height);
    P = P.filter(p => p.life > 0);
    P.forEach(p => {
      p.life -= p.d; p.x += p.vx; p.y += p.vy;
      g.save(); g.globalAlpha = Math.min(1, p.life * 1.5);
      if (p.k === 's') { g.fillStyle = '#fff'; g.shadowColor = '#6dff2f'; g.shadowBlur = 7; g.globalAlpha *= .5 + .5 * Math.sin(p.life * 36); g.beginPath(); g.arc(p.x, p.y, p.r, 0, 6.283); g.fill(); }
      else {
        p.vy += .07; p.vx *= .988; p.vy *= .992; p.rot += p.vr;
        g.translate(p.x, p.y); g.rotate(p.rot); g.fillStyle = g.strokeStyle = p.c;
        if (p.k === 'r') g.fillRect(-p.w / 2, -p.h / 2, p.w, p.h);
        else if (p.k === 'o') { g.beginPath(); g.arc(0, 0, p.h, 0, 6.283); g.fill(); }
        else if (p.k === 't') { g.beginPath(); g.moveTo(0, -p.h); g.lineTo(p.h * 1.2, p.h); g.lineTo(-p.h * 1.2, p.h); g.fill(); }
        else { g.lineWidth = 1.8; g.beginPath(); for (let x = -7; x <= 7; x++) g.lineTo(x, Math.sin(x * .9) * 3); g.stroke(); }
      }
      g.restore();
    });
    if (P.length) requestAnimationFrame(loop); else jalan = false;
  }
  return { percik, confetti };
})();
</script>
</body>
</html>

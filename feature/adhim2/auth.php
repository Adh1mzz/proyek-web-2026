<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
header('Cache-Control: no-store'); // tombol Back tidak menampilkan dashboard setelah logout

$AKUN_SIMULASI = [
    'admin'     => ['password' => '12345', 'nama' => 'Admin Demo',     'role' => 'admin'],
    'dosen'     => ['password' => '12345', 'nama' => 'Dosen Pengampu', 'role' => 'dosen'],
    'mahasiswa' => ['password' => '12345', 'nama' => 'Mahasiswa Uji',  'role' => 'mahasiswa'],
];

function user_login(): ?array { return $_SESSION['user'] ?? null; }
function punya_role(array $roles): bool
{
    $user = user_login();
    return $user !== null && in_array($user['role'], $roles, true);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['auth_aksi'])) {
    if ($_POST['auth_aksi'] === 'login') {
        $username = strtolower(trim($_POST['username'] ?? ''));
        $akun = $AKUN_SIMULASI[$username] ?? null;
        $ok = $akun !== null && $akun['password'] === ($_POST['password'] ?? '');
        if ($ok) {
            session_regenerate_id(true);
            $_SESSION['user'] = ['username' => $username, 'nama' => $akun['nama'], 'role' => $akun['role']];
            $_SESSION['success'] = 'Login berhasil sebagai ' . strtoupper($akun['role']) . '.';
            $_SESSION['baru_login'] = true;
        }
        header('Content-Type: application/json');
        echo json_encode([
            'success' => $ok,
            'message' => $ok ? 'Berhasil' : 'Username atau password salah.',
            'nama'    => $ok ? $akun['nama'] : null,
            'role'    => $ok ? $akun['role'] : null,
        ]);
        exit;
    }
    if ($_POST['auth_aksi'] === 'logout') {
        unset($_SESSION['user']);
        session_regenerate_id(true);
        header('Location: login.php');
        exit;
    }
}

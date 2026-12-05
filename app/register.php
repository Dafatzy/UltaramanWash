<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

function register_redirect(string $type, string $message, string $slide = 'register'): void
{
    $_SESSION['auth_flash'] = [
        'type' => $type,
        'message' => $message,
    ];
    header('Location: /login.php?slide=' . rawurlencode($slide));
    exit;
}

// Register.php adalah endpoint POST. Tampilan form tetap berada di login.php
// agar animasi slide tetap berlangsung dalam satu halaman.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /login.php?slide=register');
    exit;
}

if (!empty($_SESSION['user'])) {
    header('Location: /dashboard.php');
    exit;
}

$sessionToken = (string)($_SESSION['auth_csrf'] ?? '');
$postedToken = (string)($_POST['csrf_token'] ?? '');
if ($sessionToken === '' || !hash_equals($sessionToken, $postedToken)) {
    register_redirect('error', 'Sesi formulir sudah berakhir. Silakan coba daftar kembali.');
}

$rawName = trim((string)($_POST['name'] ?? ''));
$name = preg_replace('/\s+/u', ' ', $rawName);
if (!is_string($name)) {
    $name = '';
}
$username = trim((string)($_POST['username'] ?? ''));
$password = (string)($_POST['password'] ?? '');
$passwordConfirmation = (string)($_POST['password_confirmation'] ?? '');

if ($name === '' || strlen($name) > 400) {
    register_redirect('error', 'Nama lengkap wajib diisi dan maksimal 100 karakter.');
}

if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/D', $username)) {
    register_redirect('error', 'Username harus 3–50 karakter dan hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.');
}

if (strlen($password) < 8 || strlen($password) > 72) {
    register_redirect('error', 'Password harus terdiri dari 8–72 karakter.');
}

if (!hash_equals($password, $passwordConfirmation)) {
    register_redirect('error', 'Konfirmasi password tidak sama. Periksa kembali kedua kolom password.');
}

try {
    $check = $pdo->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
    $check->execute([$username]);
    if ($check->fetch()) {
        register_redirect('error', 'Username tersebut sudah digunakan. Silakan pilih username lain.');
    }

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    $insert = $pdo->prepare(
        'INSERT INTO users (name, username, password, role) VALUES (?, ?, ?, ?)'
    );
    $insert->execute([$name, $username, $passwordHash, 'washer']);
    $_SESSION['auth_csrf'] = bin2hex(random_bytes(32));

    register_redirect('success', 'Pendaftaran berhasil! Silakan masuk menggunakan username dan password yang baru dibuat.', 'login');
} catch (PDOException $exception) {
    // Menangani kondisi dua pendaftaran memakai username yang sama hampir bersamaan.
    if ($exception->getCode() === '23000') {
        register_redirect('error', 'Username tersebut sudah digunakan. Silakan pilih username lain.');
    }

    error_log('UltramanWash registration error: ' . $exception->getMessage());
    register_redirect('error', 'Pendaftaran belum dapat diproses karena gangguan database. Silakan coba kembali.');
}

<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

// Helper escape sudah tersedia pada includes/auth.php.
$error = '';
$authFlash = $_SESSION['auth_flash'] ?? null;
unset($_SESSION['auth_flash']);

// Token CSRF dipakai oleh form login dan register.
if (empty($_SESSION['auth_csrf'])) {
    $_SESSION['auth_csrf'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['auth_csrf'];

$showRegister = (($_GET['slide'] ?? '') === 'register')
    || (($authFlash['type'] ?? '') === 'error');

if (!empty($_SESSION['user'])) {
    header('Location: /dashboard.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = (string)($_POST['password'] ?? '');
    $postedToken = (string)($_POST['csrf_token'] ?? '');

    if (!hash_equals($csrfToken, $postedToken)) {
        $error = 'Sesi formulir tidak valid. Muat ulang halaman lalu coba kembali.';
    } else {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ? LIMIT 1');
        $stmt->execute([$username]);
        $account = $stmt->fetch();

        if ($account) {
            $storedPassword = (string)$account['password'];
            $passwordIsValid = password_verify($password, $storedPassword);

            // Kompatibilitas untuk akun demo lama yang password-nya masih plaintext.
            // Setelah login berhasil, password lama langsung diubah menjadi hash.
            if (!$passwordIsValid && hash_equals($storedPassword, $password)) {
                $passwordIsValid = true;
                $newHash = password_hash($password, PASSWORD_DEFAULT);
                $upgrade = $pdo->prepare('UPDATE users SET password = ? WHERE id = ?');
                $upgrade->execute([$newHash, $account['id']]);
            }

            if ($passwordIsValid) {
                session_regenerate_id(true);
                $_SESSION['user'] = [
                    'id' => $account['id'],
                    'name' => $account['name'],
                    'username' => $account['username'],
                    'role' => $account['role'],
                ];

                // Token autentikasi diperbarui setelah login berhasil.
                $_SESSION['auth_csrf'] = bin2hex(random_bytes(32));
                header('Location: /dashboard.php');
                exit;
            }
        }

        $error = 'Username atau password salah. Periksa kembali data masuk Anda.';
    }
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#111214">
    <meta name="description" content="Akses sistem manajemen UltramanWash.">
    <title>Masuk · UltramanWash</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="/assets/css/login.css" rel="stylesheet">
</head>

<body class="uw-login-body">
    <div class="uw-backdrop" aria-hidden="true"></div>
    <main class="uw-page">
        <section
            class="uw-auth-card<?= $showRegister ? ' is-register' : '' ?>"
            id="authCard"
            aria-label="Autentikasi UltramanWash"
        >
            <div class="uw-form-viewport">
                <div class="uw-form-track">
                    <!-- PANEL LOGIN -->
                    <section
                        class="uw-form-pane uw-login-pane"
                        id="loginPane"
                        aria-labelledby="loginTitle"
                        aria-hidden="<?= $showRegister ? 'true' : 'false' ?>"
                    >
                        <div class="uw-form-inner">
                            <div class="uw-mobile-brand">
                                <span class="uw-mobile-emblem">U</span>
                                <span>ULTRAMAN<strong>WASH</strong></span>
                            </div>

                            <header class="uw-form-heading">
                                <span class="uw-eyebrow">MEMBER ACCESS</span>
                                <h1 id="loginTitle">Welcome Back!</h1>
                                <p>Sign in to access your dashboard</p>
                            </header>

                            <?php if ($error !== ''): ?>
                                <div class="uw-error" role="alert">
                                    <span class="uw-error-mark">!</span>
                                    <span><?= e($error) ?></span>
                                </div>
                            <?php endif; ?>

                            <?php if (($authFlash['type'] ?? '') === 'success'): ?>
                                <div class="uw-notice uw-notice-success" role="status">
                                    <?= e($authFlash['message'] ?? 'Pendaftaran berhasil. Silakan masuk.') ?>
                                </div>
                            <?php endif; ?>

                            <form class="uw-login-form" id="loginForm" method="post" action="/login.php" autocomplete="on">
                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                <input type="hidden" name="form_action" value="login">

                                <label class="uw-input-wrap" for="username">
                                    <svg viewBox="0 0 24 24" aria-hidden="true">
                                        <rect x="3.5" y="5.5" width="17" height="13" rx="2" />
                                        <path d="m5 7 7 5 7-5" />
                                    </svg>
                                    <input id="username" name="username" type="text" placeholder="Username" autocomplete="username" value="<?= e($_POST['username'] ?? '') ?>" required autofocus>
                                </label>

                                <label class="uw-input-wrap" for="password">
                                    <svg viewBox="0 0 24 24" aria-hidden="true">
                                        <rect x="4.5" y="10" width="15" height="10" rx="2" />
                                        <path d="M8 10V7a4 4 0 0 1 8 0v3" />
                                    </svg>
                                    <input id="password" name="password" type="password" placeholder="Password" autocomplete="current-password" required>
                                    <button class="uw-password-toggle" type="button" data-password-target="password" aria-label="Tampilkan password" aria-pressed="false">
                                        <svg viewBox="0 0 24 24" aria-hidden="true">
                                            <path d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6Z" />
                                            <circle cx="12" cy="12" r="2.7" />
                                            <path class="uw-eye-slash" d="m4 4 16 16" />
                                        </svg>
                                    </button>
                                </label>

                                <div class="uw-form-meta">
                                    <span class="uw-secure-note"><span class="uw-dot"></span> Akses petugas UltramanWash</span>
                                    <span class="uw-role-note">Admin · Kasir · Washer</span>
                                </div>

                                <button class="uw-submit" type="submit" id="loginSubmit">
                                    <span class="uw-submit-text">SIGN IN</span>
                                    <span class="uw-submit-spinner" aria-hidden="true"></span>
                                    <svg viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M14 4h5a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1h-5" />
                                        <path d="m10 8 4 4-4 4m4-4H3" />
                                    </svg>
                                </button>
                            </form>

                            <div class="uw-divider"><span></span><small>SECURE STAFF SIGN IN</small><span></span></div>
                            <p class="uw-footnote">Masuk menggunakan akun UltramanWash yang sudah terdaftar.</p>
                            <button class="uw-mobile-switch" type="button" data-slide="register">Belum memiliki akun? <strong>Daftar sekarang</strong></button>
                        </div>
                    </section>

                    <!-- PANEL REGISTER: pendaftaran mandiri selalu mendapat role washer. -->
                    <section
                        class="uw-form-pane uw-register-pane"
                        id="registerPane"
                        aria-labelledby="registerTitle"
                        aria-hidden="<?= $showRegister ? 'false' : 'true' ?>"
                    >
                        <div class="uw-form-inner uw-register-inner">
                            <div class="uw-mobile-brand">
                                <span class="uw-mobile-emblem">U</span>
                                <span>ULTRAMAN<strong>WASH</strong></span>
                            </div>

                            <header class="uw-form-heading uw-register-heading">
                                <span class="uw-eyebrow">CREATE YOUR ACCOUNT</span>
                                <h1 id="registerTitle">Join UltramanWash</h1>
                                <p>Buat akun petugas untuk mulai menggunakan sistem.</p>
                            </header>

                            <?php if (($authFlash['type'] ?? '') === 'error'): ?>
                                <div class="uw-error" role="alert">
                                    <span class="uw-error-mark">!</span>
                                    <span><?= e($authFlash['message'] ?? 'Pendaftaran belum berhasil.') ?></span>
                                </div>
                            <?php endif; ?>

                            <form class="uw-register-form" id="registerForm" method="post" action="/register.php" autocomplete="on">
                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

                                <label class="uw-input-wrap" for="registerName">
                                    <svg viewBox="0 0 24 24" aria-hidden="true">
                                        <circle cx="12" cy="8" r="3.5" />
                                        <path d="M4.5 20c.7-3.7 3.2-5.5 7.5-5.5s6.8 1.8 7.5 5.5" />
                                    </svg>
                                    <input id="registerName" name="name" type="text" placeholder="Nama lengkap" autocomplete="name" maxlength="100" required>
                                </label>

                                <label class="uw-input-wrap" for="registerUsername">
                                    <svg viewBox="0 0 24 24" aria-hidden="true">
                                        <circle cx="12" cy="8" r="3.5" />
                                        <path d="M4.5 20c.7-3.7 3.2-5.5 7.5-5.5s6.8 1.8 7.5 5.5" />
                                    </svg>
                                    <input id="registerUsername" name="username" type="text" placeholder="Buat username" autocomplete="username" minlength="3" maxlength="50" pattern="[A-Za-z0-9._-]{3,50}" required>
                                </label>

                                <label class="uw-input-wrap" for="registerPassword">
                                    <svg viewBox="0 0 24 24" aria-hidden="true">
                                        <rect x="4.5" y="10" width="15" height="10" rx="2" />
                                        <path d="M8 10V7a4 4 0 0 1 8 0v3" />
                                    </svg>
                                    <input id="registerPassword" name="password" type="password" placeholder="Password (minimal 8 karakter)" autocomplete="new-password" minlength="8" maxlength="72" required>
                                    <button class="uw-password-toggle" type="button" data-password-target="registerPassword" aria-label="Tampilkan password" aria-pressed="false">
                                        <svg viewBox="0 0 24 24" aria-hidden="true">
                                            <path d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6Z" />
                                            <circle cx="12" cy="12" r="2.7" />
                                            <path class="uw-eye-slash" d="m4 4 16 16" />
                                        </svg>
                                    </button>
                                </label>

                                <label class="uw-input-wrap" for="registerPasswordConfirm">
                                    <svg viewBox="0 0 24 24" aria-hidden="true">
                                        <rect x="4.5" y="10" width="15" height="10" rx="2" />
                                        <path d="M8 10V7a4 4 0 0 1 8 0v3" />
                                    </svg>
                                    <input id="registerPasswordConfirm" name="password_confirmation" type="password" placeholder="Konfirmasi password" autocomplete="new-password" minlength="8" maxlength="72" required>
                                    <button class="uw-password-toggle" type="button" data-password-target="registerPasswordConfirm" aria-label="Tampilkan konfirmasi password" aria-pressed="false">
                                        <svg viewBox="0 0 24 24" aria-hidden="true">
                                            <path d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6Z" />
                                            <circle cx="12" cy="12" r="2.7" />
                                            <path class="uw-eye-slash" d="m4 4 16 16" />
                                        </svg>
                                    </button>
                                </label>

                                <p class="uw-register-hint"><span class="uw-dot"></span> Akun baru otomatis memiliki akses Washer. Hak Admin dan Kasir dikelola oleh Administrator.</p>

                                <button class="uw-submit" type="submit" id="registerSubmit">
                                    <span class="uw-submit-text">CREATE ACCOUNT</span>
                                    <span class="uw-submit-spinner" aria-hidden="true"></span>
                                    <svg viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M12 5v14M5 12h14" />
                                    </svg>
                                </button>
                            </form>

                            <button class="uw-mobile-switch" type="button" data-slide="login">Sudah memiliki akun? <strong>Masuk di sini</strong></button>
                        </div>
                    </section>
                </div>
            </div>

            <!-- PANEL PROMO BERGESER -->
            <aside class="uw-promo-panel" aria-live="polite">
                <div class="uw-brand-lockup">
                    <div class="uw-brand-emblem" aria-hidden="true"><span>U</span></div>
                    <div class="uw-brand-name">ULTRAMAN<strong>WASH</strong></div>
                    <div class="uw-brand-caption">PREMIUM AUTO DETAILING</div>
                </div>

                <div class="uw-promo-content uw-promo-login">
                    <div class="uw-car-art">
                        <img
                            src="/assets/gambar/img.jpg"
                            alt="Porsche hitam di area car wash premium"
                            width="588"
                            height="270"
                            loading="eager"
                            decoding="async">
                    </div>
                    <h2>New Here?</h2>
                    <p>Sign up and discover a new standard of premium car care.</p>
                    <button class="uw-slide-button" type="button" data-slide="register">
                        SLIDE TO REGISTER <span>→</span>
                    </button>
                </div>

                <div class="uw-promo-content uw-promo-register">
                    <div class="uw-car-art">
                        <img
                            src="/assets/gambar/img.jpg"
                            alt="Porsche hitam di area car wash premium"
                            width="588"
                            height="270"
                            loading="eager"
                            decoding="async">
                    </div>
                    <h2>Welcome Back!</h2>
                    <p>Sudah memiliki akun UltramanWash? Kembali ke halaman masuk dan lanjutkan pekerjaanmu.</p>
                    <button class="uw-slide-button" type="button" data-slide="login">SLIDE TO LOGIN <span>←</span></button>
                </div>

                <div class="uw-promo-bottom"><span></span> PREMIUM CARE MANAGEMENT <span></span></div>
            </aside>
        </section>
        <footer class="uw-page-footer">© <?= date('Y') ?> ULTRAMANWASH <span>•</span> PREMIUM CAR WASH MANAGEMENT</footer>
    </main>
    <script src="/assets/js/login-slider.js" defer></script>
</body>
</html>

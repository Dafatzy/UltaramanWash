<?php
require_once __DIR__ . '/auth.php';
require_login();

$currentUser = $_SESSION['user'] ?? [];
$currentRole = $currentUser['role'] ?? '';
$currentName = trim((string)($currentUser['name'] ?? 'Pengguna'));
$currentInitial = strtoupper(substr($currentName, 0, 1));
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$roleLabels = [
    'admin' => 'Administrator',
    'cashier' => 'Kasir',
    'washer' => 'Washer',
];
$roleLabel = $roleLabels[$currentRole] ?? 'Pengguna';
$menus = [
    'admin' => [
        ['label' => 'Dashboard', 'url' => '/dashboard.php', 'icon' => 'bi-grid-1x2'],
        ['label' => 'Layanan & Harga', 'url' => '/admin/services.php', 'icon' => 'bi-tags'],
        ['label' => 'Pelanggan', 'url' => '/admin/customers.php', 'icon' => 'bi-people'],
        ['label' => 'Manajemen Petugas', 'url' => '/admin/users.php', 'icon' => 'bi-person-badge'],
        ['label' => 'Transaksi', 'url' => '/admin/transactions.php', 'icon' => 'bi-receipt'],
        ['label' => 'Laporan', 'url' => '/admin/reports.php', 'icon' => 'bi-graph-up-arrow'],
    ],
    'cashier' => [
        ['label' => 'Dashboard', 'url' => '/dashboard.php', 'icon' => 'bi-grid-1x2'],
        ['label' => 'Transaksi Baru', 'url' => '/cashier/transaction_add.php', 'icon' => 'bi-plus-square'],
        ['label' => 'Pelanggan', 'url' => '/cashier/customers.php', 'icon' => 'bi-people'],
        ['label' => 'Kendaraan', 'url' => '/cashier/vehicles.php', 'icon' => 'bi-car-front'],
        ['label' => 'Pembayaran', 'url' => '/cashier/payment.php', 'icon' => 'bi-credit-card'],
        ['label' => 'Riwayat Transaksi', 'url' => '/cashier/history.php', 'icon' => 'bi-clock-history'],
    ],
    'washer' => [
        ['label' => 'Dashboard', 'url' => '/dashboard.php', 'icon' => 'bi-grid-1x2'],
        ['label' => 'Antrean Pencucian', 'url' => '/washer/queue.php', 'icon' => 'bi-hourglass-split'],
        ['label' => 'Sedang Dicuci', 'url' => '/washer/washing.php', 'icon' => 'bi-droplet'],
        ['label' => 'Riwayat Selesai', 'url' => '/washer/completed.php', 'icon' => 'bi-check2-circle'],
    ],
];
$roleMenus = $menus[$currentRole] ?? $menus['washer'];
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#111318">
    <title><?= e($title ?? 'Dashboard') ?> · UltramanWash</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="/assets/css/style.css" rel="stylesheet">
</head>
<body class="uw-app-body">
<div class="uw-app-layout">
    <button class="uw-sidebar-backdrop" type="button" data-sidebar-close aria-label="Tutup menu"></button>

    <aside class="uw-sidebar" id="uwSidebar">
        <a class="uw-app-brand" href="/dashboard.php" aria-label="UltramanWash Dashboard">
            <span class="uw-app-brand-mark">U</span>
            <span class="uw-app-brand-name">ULTRAMAN<strong>WASH</strong><small>PREMIUM CAR WASH</small></span>
        </a>

        <div class="uw-sidebar-caption">MENU UTAMA</div>
        <nav class="uw-sidebar-nav" aria-label="Navigasi utama">
            <?php foreach ($roleMenus as $menu): ?>
                <?php $isActive = $currentPath === $menu['url']; ?>
                <a class="uw-nav-link<?= $isActive ? ' active' : '' ?>" href="<?= e($menu['url']) ?>"<?= $isActive ? ' aria-current="page"' : '' ?>>
                    <i class="bi <?= e($menu['icon']) ?>" aria-hidden="true"></i>
                    <span><?= e($menu['label']) ?></span>
                    <?php if ($isActive): ?><span class="uw-nav-active-dot"></span><?php endif; ?>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="uw-sidebar-bottom">
            <div class="uw-role-chip">
                <span class="uw-role-chip-dot"></span>
                <span><small>Masuk sebagai</small><strong><?= e($roleLabel) ?></strong></span>
            </div>
            <a class="uw-logout-link" href="/logout.php"><i class="bi bi-box-arrow-left" aria-hidden="true"></i><span>Keluar</span></a>
            <div class="uw-sidebar-version">ULTRAMANWASH <span>•</span> MANAGEMENT</div>
        </div>
    </aside>

    <div class="uw-main-column">
        <header class="uw-topbar">
            <div class="uw-topbar-left">
                <button class="uw-menu-toggle" type="button" data-sidebar-toggle aria-label="Buka menu" aria-controls="uwSidebar" aria-expanded="false">
                    <i class="bi bi-list" aria-hidden="true"></i>
                </button>
                <div class="uw-page-context">
                    <div class="uw-breadcrumb">WORKSPACE <span>/</span> <?= e(strtoupper($roleLabel)) ?></div>
                    <div class="uw-topbar-title"><?= e($title ?? 'Dashboard') ?></div>
                </div>
            </div>
            <div class="uw-topbar-user">
                <div class="uw-user-avatar" aria-hidden="true"><?= e($currentInitial) ?></div>
                <div class="uw-user-meta"><strong><?= e($currentName) ?></strong><span><?= e($roleLabel) ?></span></div>
                <a class="uw-topbar-logout" href="/logout.php" title="Keluar" aria-label="Keluar"><i class="bi bi-box-arrow-right" aria-hidden="true"></i></a>
            </div>
        </header>

        <main class="uw-main-content">

<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_login();

$user = $_SESSION['user'];
$role = $user['role'] ?? '';
$name = trim((string)($user['name'] ?? 'Pengguna'));
$firstName = preg_split('/\s+/', $name)[0] ?: 'Pengguna';
$title = 'Dashboard';
$today = date('d M Y');
$money = static fn($value) => 'Rp ' . number_format((float)$value, 0, ',', '.');
$statusLabels = [
    'waiting' => 'Menunggu',
    'washing' => 'Sedang dicuci',
    'finishing' => 'Finishing',
    'completed' => 'Selesai',
    'cancelled' => 'Dibatalkan',
];
$paymentLabels = ['paid' => 'Lunas', 'unpaid' => 'Belum dibayar'];

if ($role === 'admin') {
    $income = (float)$pdo->query("SELECT COALESCE(SUM(total),0) FROM transactions WHERE payment_status='paid'")->fetchColumn();
    $transactionCount = (int)$pdo->query("SELECT COUNT(*) FROM transactions")->fetchColumn();
    $customerCount = (int)$pdo->query("SELECT COUNT(*) FROM customers")->fetchColumn();
    $staffCount = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role IN ('cashier','washer')")->fetchColumn();
    $recentTransactions = $pdo->query(
        "SELECT t.id,t.invoice_number,t.total,t.status,t.payment_status,t.created_at,
                c.name AS customer,v.plate_number
         FROM transactions t
         JOIN customers c ON c.id=t.customer_id
         JOIN vehicles v ON v.id=t.vehicle_id
         ORDER BY t.id DESC LIMIT 6"
    )->fetchAll();

    $dailyResult = $pdo->query(
        "SELECT DATE(created_at) AS day, COALESCE(SUM(CASE WHEN payment_status='paid' THEN total ELSE 0 END),0) AS revenue
         FROM transactions
         WHERE created_at >= CURDATE() - INTERVAL 6 DAY
         GROUP BY DATE(created_at)
         ORDER BY day"
    )->fetchAll();
    $dailyMap = [];
    foreach ($dailyResult as $row) {
        $dailyMap[$row['day']] = (float)$row['revenue'];
    }
    $dailyRevenue = [];
    for ($offset = 6; $offset >= 0; $offset--) {
        $day = date('Y-m-d', strtotime('-' . $offset . ' days'));
        $dailyRevenue[] = ['day' => $day, 'revenue' => $dailyMap[$day] ?? 0];
    }
    $maxRevenue = max(1, ...array_column($dailyRevenue, 'revenue'));

    $stats = [
        ['label' => 'Total Pendapatan', 'value' => $money($income), 'note' => 'Akumulasi pembayaran lunas', 'icon' => 'bi-wallet2', 'tone' => 'red'],
        ['label' => 'Total Transaksi', 'value' => number_format($transactionCount, 0, ',', '.'), 'note' => 'Seluruh transaksi tercatat', 'icon' => 'bi-receipt', 'tone' => 'neutral'],
        ['label' => 'Pelanggan', 'value' => number_format($customerCount, 0, ',', '.'), 'note' => 'Data pelanggan tersimpan', 'icon' => 'bi-people', 'tone' => 'blue'],
        ['label' => 'Petugas Aktif', 'value' => number_format($staffCount, 0, ',', '.'), 'note' => 'Kasir dan washer terdaftar', 'icon' => 'bi-person-badge', 'tone' => 'green'],
    ];
    $roleHeading = 'Administrator';
    $roleDescription = 'Pantau dan kelola operasional UltramanWash dari satu tempat.';
} elseif ($role === 'cashier') {
    $todayTransactions = (int)$pdo->query("SELECT COUNT(*) FROM transactions WHERE DATE(created_at)=CURDATE()")->fetchColumn();
    $todayIncome = (float)$pdo->query("SELECT COALESCE(SUM(total),0) FROM transactions WHERE payment_status='paid' AND DATE(created_at)=CURDATE()")->fetchColumn();
    $unpaidCount = (int)$pdo->query("SELECT COUNT(*) FROM transactions WHERE payment_status='unpaid'")->fetchColumn();
    $inProgressCount = (int)$pdo->query("SELECT COUNT(*) FROM transactions WHERE status IN ('waiting','washing','finishing')")->fetchColumn();
    $recentTransactions = $pdo->query(
        "SELECT t.id,t.invoice_number,t.total,t.status,t.payment_status,t.created_at,
                c.name AS customer,v.plate_number
         FROM transactions t
         JOIN customers c ON c.id=t.customer_id
         JOIN vehicles v ON v.id=t.vehicle_id
         ORDER BY t.id DESC LIMIT 6"
    )->fetchAll();
    $stats = [
        ['label' => 'Transaksi Hari Ini', 'value' => number_format($todayTransactions, 0, ',', '.'), 'note' => 'Transaksi dibuat hari ini', 'icon' => 'bi-receipt', 'tone' => 'red'],
        ['label' => 'Pendapatan Hari Ini', 'value' => $money($todayIncome), 'note' => 'Pembayaran yang sudah lunas', 'icon' => 'bi-wallet2', 'tone' => 'green'],
        ['label' => 'Menunggu Pembayaran', 'value' => number_format($unpaidCount, 0, ',', '.'), 'note' => 'Transaksi belum dibayar', 'icon' => 'bi-hourglass', 'tone' => 'amber'],
        ['label' => 'Sedang Diproses', 'value' => number_format($inProgressCount, 0, ',', '.'), 'note' => 'Antrean hingga finishing', 'icon' => 'bi-arrow-repeat', 'tone' => 'blue'],
    ];
    $roleHeading = 'Kasir';
    $roleDescription = 'Kelola transaksi dan pembayaran pelanggan dengan cepat dan rapi.';
} elseif ($role === 'washer') {
    $waitingCount = (int)$pdo->query("SELECT COUNT(*) FROM transactions WHERE status='waiting'")->fetchColumn();
    $washingCount = (int)$pdo->query("SELECT COUNT(*) FROM transactions WHERE status='washing'")->fetchColumn();
    $finishingCount = (int)$pdo->query("SELECT COUNT(*) FROM transactions WHERE status='finishing'")->fetchColumn();
    $completedToday = (int)$pdo->query("SELECT COUNT(*) FROM transactions WHERE status='completed' AND DATE(COALESCE(completed_at,created_at))=CURDATE()")->fetchColumn();
    $workRows = $pdo->query(
        "SELECT t.id,t.invoice_number,t.status,t.created_at,
                c.name AS customer,v.plate_number,v.vehicle_type,
                (SELECT GROUP_CONCAT(s.name SEPARATOR ', ')
                 FROM transaction_details td JOIN services s ON s.id=td.service_id
                 WHERE td.transaction_id=t.id) AS service_names
         FROM transactions t
         JOIN customers c ON c.id=t.customer_id
         JOIN vehicles v ON v.id=t.vehicle_id
         WHERE t.status IN ('waiting','washing','finishing')
         ORDER BY FIELD(t.status,'waiting','washing','finishing'),t.id ASC
         LIMIT 8"
    )->fetchAll();
    $stats = [
        ['label' => 'Antrean Menunggu', 'value' => number_format($waitingCount, 0, ',', '.'), 'note' => 'Kendaraan siap dikerjakan', 'icon' => 'bi-hourglass-split', 'tone' => 'amber'],
        ['label' => 'Sedang Dicuci', 'value' => number_format($washingCount, 0, ',', '.'), 'note' => 'Pekerjaan sedang berlangsung', 'icon' => 'bi-droplet', 'tone' => 'blue'],
        ['label' => 'Finishing', 'value' => number_format($finishingCount, 0, ',', '.'), 'note' => 'Menunggu tahap akhir', 'icon' => 'bi-stars', 'tone' => 'purple'],
        ['label' => 'Selesai Hari Ini', 'value' => number_format($completedToday, 0, ',', '.'), 'note' => 'Pekerjaan selesai hari ini', 'icon' => 'bi-check2-circle', 'tone' => 'green'],
    ];
    $roleHeading = 'Washer';
    $roleDescription = 'Pantau antrean dan selesaikan setiap pekerjaan pencucian.';
} else {
    http_response_code(403);
    exit('Role pengguna tidak dikenali.');
}

require __DIR__ . '/includes/header.php';
?>
<section class="uw-dashboard-heading">
    <div>
        <span class="uw-dashboard-eyebrow">ULTRAMANWASH · OVERVIEW</span>
        <h1>Selamat datang, <?= e($firstName) ?>.</h1>
        <p><?= e($roleDescription) ?></p>
    </div>
    <div class="uw-date-note"><i class="bi bi-calendar3 me-1" aria-hidden="true"></i><?= e($today) ?></div>
</section>

<section class="uw-stat-grid" aria-label="Ringkasan dashboard">
    <?php foreach ($stats as $stat): ?>
        <article class="uw-stat-card <?= e($stat['tone']) ?>">
            <div class="uw-stat-icon"><i class="bi <?= e($stat['icon']) ?>" aria-hidden="true"></i></div>
            <div class="uw-stat-copy">
                <span class="uw-stat-label"><?= e($stat['label']) ?></span>
                <strong class="uw-stat-value"><?= e($stat['value']) ?></strong>
                <span class="uw-stat-foot"><?= e($stat['note']) ?></span>
            </div>
        </article>
    <?php endforeach; ?>
</section>

<?php if ($role === 'admin'): ?>
    <section class="uw-dashboard-grid">
        <article class="uw-panel">
            <div class="uw-panel-header">
                <h2 class="uw-panel-title"><i class="bi bi-graph-up-arrow" aria-hidden="true"></i>Ringkasan Pendapatan</h2>
                <span class="uw-role-note">7 hari terakhir · pembayaran lunas</span>
            </div>
            <div class="uw-panel-body">
                <div class="uw-chart" role="img" aria-label="Grafik pendapatan harian selama tujuh hari terakhir">
                    <?php foreach ($dailyRevenue as $point): ?>
                        <?php $barHeight = $point['revenue'] > 0 ? max(7, (int)round(($point['revenue'] / $maxRevenue) * 118)) : 4; ?>
                        <div class="uw-chart-column" title="<?= e(date('d M', strtotime($point['day']))) ?>: <?= e($money($point['revenue'])) ?>">
                            <div class="uw-chart-bar" style="height: <?= $barHeight ?>px"></div>
                            <span class="uw-chart-label"><?= e(date('d/m', strtotime($point['day']))) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </article>

        <article class="uw-panel">
            <div class="uw-panel-header">
                <h2 class="uw-panel-title"><i class="bi bi-receipt" aria-hidden="true"></i>Transaksi Terbaru</h2>
                <a class="uw-panel-link" href="/admin/transactions.php">Lihat semua <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
            </div>
            <div class="uw-panel-body p-0">
                <?php if (!$recentTransactions): ?>
                    <div class="uw-empty-state"><i class="bi bi-inbox"></i>Belum ada transaksi.</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead><tr><th>Invoice</th><th>Pelanggan</th><th>Status</th><th>Total</th></tr></thead>
                            <tbody>
                            <?php foreach ($recentTransactions as $row): ?>
                                <tr>
                                    <td class="text-nowrap"><?= e($row['invoice_number']) ?></td>
                                    <td><?= e($row['customer']) ?><small class="d-block text-muted"><?= e($row['plate_number']) ?></small></td>
                                    <td><span class="uw-status-pill <?= e($row['status']) ?>"><?= e($statusLabels[$row['status']] ?? $row['status']) ?></span></td>
                                    <td class="text-nowrap"><?= e($money($row['total'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </article>
    </section>

    <div class="uw-panel mt-3">
        <div class="uw-panel-header">
            <h2 class="uw-panel-title"><i class="bi bi-grid" aria-hidden="true"></i>Akses Cepat</h2>
        </div>
        <div class="uw-panel-body d-flex flex-wrap gap-2">
            <a class="uw-action-button" href="/admin/users.php"><i class="bi bi-person-plus" aria-hidden="true"></i>Kelola Petugas</a>
            <a class="btn btn-outline-secondary" href="/admin/services.php"><i class="bi bi-tags me-1" aria-hidden="true"></i>Kelola Layanan</a>
            <a class="btn btn-outline-secondary" href="/admin/reports.php"><i class="bi bi-file-earmark-bar-graph me-1" aria-hidden="true"></i>Lihat Laporan</a>
        </div>
    </div>

<?php elseif ($role === 'cashier'): ?>
    <section class="uw-action-panel">
        <div><strong>Mulai transaksi pelanggan</strong><span>Buat transaksi baru dan lanjutkan ke proses pembayaran.</span></div>
        <a class="uw-action-button" href="/cashier/transaction_add.php"><i class="bi bi-plus-lg" aria-hidden="true"></i>Buat Transaksi Baru</a>
    </section>

    <section class="uw-dashboard-grid">
        <article class="uw-panel">
            <div class="uw-panel-header">
                <h2 class="uw-panel-title"><i class="bi bi-clock-history" aria-hidden="true"></i>Transaksi Terbaru</h2>
                <a class="uw-panel-link" href="/cashier/history.php">Lihat riwayat <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
            </div>
            <div class="uw-panel-body p-0">
                <?php if (!$recentTransactions): ?>
                    <div class="uw-empty-state"><i class="bi bi-inbox"></i>Belum ada transaksi.</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead><tr><th>Invoice</th><th>Pelanggan</th><th>Total</th><th>Pembayaran</th></tr></thead>
                            <tbody>
                            <?php foreach ($recentTransactions as $row): ?>
                                <tr>
                                    <td class="text-nowrap"><?= e($row['invoice_number']) ?></td>
                                    <td><?= e($row['customer']) ?><small class="d-block text-muted"><?= e($row['plate_number']) ?></small></td>
                                    <td class="text-nowrap"><?= e($money($row['total'])) ?></td>
                                    <td><span class="uw-status-pill <?= e($row['payment_status']) ?>"><?= e($paymentLabels[$row['payment_status']] ?? $row['payment_status']) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </article>

        <article class="uw-panel">
            <div class="uw-panel-header"><h2 class="uw-panel-title"><i class="bi bi-lightning-charge" aria-hidden="true"></i>Menu Cepat</h2></div>
            <div class="uw-panel-body d-grid gap-2">
                <a class="uw-work-item text-decoration-none" href="/cashier/customers.php"><span class="uw-work-main"><strong class="uw-work-plate"><i class="bi bi-people me-2"></i>Data Pelanggan</strong><small class="uw-work-detail">Tambah dan lihat pelanggan</small></span><i class="bi bi-arrow-up-right"></i></a>
                <a class="uw-work-item text-decoration-none" href="/cashier/vehicles.php"><span class="uw-work-main"><strong class="uw-work-plate"><i class="bi bi-car-front me-2"></i>Data Kendaraan</strong><small class="uw-work-detail">Kelola kendaraan pelanggan</small></span><i class="bi bi-arrow-up-right"></i></a>
                <a class="uw-work-item text-decoration-none" href="/cashier/payment.php"><span class="uw-work-main"><strong class="uw-work-plate"><i class="bi bi-credit-card me-2"></i>Pembayaran</strong><small class="uw-work-detail">Periksa transaksi belum lunas</small></span><i class="bi bi-arrow-up-right"></i></a>
            </div>
        </article>
    </section>

<?php elseif ($role === 'washer'): ?>
    <section class="uw-panel">
        <div class="uw-panel-header">
            <h2 class="uw-panel-title"><i class="bi bi-list-task" aria-hidden="true"></i>Daftar Pekerjaan Aktif</h2>
            <a class="uw-panel-link" href="/washer/queue.php">Buka antrean <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
        </div>
        <div class="uw-panel-body">
            <?php if (!$workRows): ?>
                <div class="uw-empty-state"><i class="bi bi-check2-circle"></i>Tidak ada pekerjaan aktif. Semua antrean sudah ditangani.</div>
            <?php else: ?>
                <div class="uw-work-list">
                    <?php foreach ($workRows as $work): ?>
                        <?php
                            $workStatus = $work['status'];
                            $workLabel = $statusLabels[$workStatus] ?? $workStatus;
                            $workUrl = $workStatus === 'waiting' ? '/washer/queue.php' : ($workStatus === 'washing' ? '/washer/washing.php' : '/washer/completed.php');
                        ?>
                        <div class="uw-work-item">
                            <div class="uw-work-main">
                                <strong class="uw-work-plate"><?= e($work['plate_number']) ?> <span class="text-muted fw-normal">· <?= e($work['vehicle_type']) ?></span></strong>
                                <span class="uw-work-detail"><?= e($work['customer']) ?> · <?= e($work['service_names'] ?: 'Layanan belum ditentukan') ?></span>
                            </div>
                            <div class="uw-work-meta">
                                <span class="uw-status-pill <?= e($workStatus) ?>"><?= e($workLabel) ?></span>
                                <span class="uw-work-time"><?= e(date('H:i', strtotime($work['created_at']))) ?></span>
                                <?php if ($workStatus !== 'finishing'): ?>
                                    <a class="uw-panel-link" href="<?= e($workUrl) ?>" aria-label="Buka pekerjaan <?= e($work['plate_number']) ?>"><i class="bi bi-arrow-up-right-circle" aria-hidden="true"></i></a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <section class="uw-panel mt-3">
        <div class="uw-panel-header"><h2 class="uw-panel-title"><i class="bi bi-compass" aria-hidden="true"></i>Pintasan Pekerjaan</h2></div>
        <div class="uw-panel-body d-flex flex-wrap gap-2">
            <a class="uw-action-button" href="/washer/queue.php"><i class="bi bi-hourglass-split" aria-hidden="true"></i>Lihat Antrean</a>
            <a class="btn btn-outline-secondary" href="/washer/washing.php"><i class="bi bi-droplet me-1" aria-hidden="true"></i>Sedang Dicuci</a>
            <a class="btn btn-outline-secondary" href="/washer/completed.php"><i class="bi bi-check2-circle me-1" aria-hidden="true"></i>Riwayat Selesai</a>
        </div>
    </section>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>

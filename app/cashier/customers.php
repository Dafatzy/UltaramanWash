<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('cashier');
$title = 'Pelanggan';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pdo->prepare("INSERT INTO customers(name,phone,address)VALUES(?,?,?)")->execute([trim($_POST['name']), trim($_POST['phone']), trim($_POST['address'])]);
    header('Location:/cashier/customers.php');
    exit;
}
$rows = $pdo->query("SELECT * FROM customers ORDER BY id DESC")->fetchAll();
require __DIR__ . '/../includes/header.php'; ?><h2>Pelanggan</h2>
<div class="card mb-3">
    <div class="card-body">
        <form method="post" class="row g-2">
            <div class="col-md-4"><input class="form-control" name="name" placeholder="Nama" required></div>
            <div class="col-md-3"><input class="form-control" name="phone" placeholder="No. HP" required></div>
            <div class="col-md-4"><input class="form-control" name="address" placeholder="Alamat"></div>
            <div class="col-md-1"><button class="btn btn-dark">Tambah</button></div>
        </form>
    </div>
</div>
<div class="card">
    <div class="card-body">
        <table class="table">
            <tr>
                <th>Nama</th>
                <th>HP</th>
                <th>Alamat</th>
            </tr><?php foreach ($rows as $r): ?><tr>
                    <td><?= e($r['name']) ?></td>
                    <td><?= e($r['phone']) ?></td>
                    <td><?= e($r['address']) ?></td>
                </tr><?php endforeach; ?>
        </table>
    </div>
</div><?php require __DIR__ . '/../includes/footer.php'; ?>
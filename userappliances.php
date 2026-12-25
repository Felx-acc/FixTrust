<?php
require_once 'database.php';
checkRole('user');

$userId = $_SESSION['id'];
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_appliance'])) {
    $productId = (int)$_POST['product_id'];
    $brandId   = (int)$_POST['brand_id'];
    $type      = trim($_POST['ua_type']);
    $model     = trim($_POST['ua_model']);

    if ($productId && $brandId && $type !== '' && $model !== '') {
        $stmt = $pdo->prepare("INSERT INTO User_Appliances (User_ID, Product_ID, Brand_ID, UA_Type, UA_Model) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$userId, $productId, $brandId, $type, $model]);
        $message = "Data perangkat berhasil disimpan.";
    } else {
        $error = "Lengkapi semua data perangkat.";
    }
}

if (isset($_GET['delete'])) {
    $uaId = (int)$_GET['delete'];
    try {
        $stmt = $pdo->prepare("DELETE FROM User_Appliances WHERE UA_ID = ? AND User_ID = ?");
        $stmt->execute([$uaId, $userId]);
        $message = "Perangkat berhasil dihapus.";
    } catch (PDOException $e) {
        $error = "Perangkat tidak dapat dihapus karena sudah memiliki data servis.";
    }
}

$products = $pdo->query("SELECT * FROM Product ORDER BY Product_Name ASC")->fetchAll();
$brands   = $pdo->query("SELECT * FROM Brand ORDER BY Brand_Name ASC")->fetchAll();

$stmtUa = $pdo->prepare("
    SELECT ua.*, p.Product_Name, b.Brand_Name
    FROM User_Appliances ua
    JOIN Product p ON ua.Product_ID = p.Product_ID
    JOIN Brand b ON ua.Brand_ID = b.Brand_ID
    WHERE ua.User_ID = ?
    ORDER BY ua.UA_ID DESC
");
$stmtUa->execute([$userId]);
$appliances = $stmtUa->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Perangkat Saya - FixTrust</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <nav class="navbar">
        <div class="brand">FixTrust - User</div>
        <div class="nav-links">
            <a href="userdashboard.php">Dashboard</a>
            <a href="userappliances.php" class="active">Perangkat Saya</a>
            <a href="userreqservice.php">Ajukan Servis</a>
            <a href="logout.php">Logout</a>
        </div>
    </nav>

    <div class="container">
        <?php if ($message): ?><div class="alert alert-success"><?= htmlspecialchars($message) ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>

        <div class="grid-2">
            <div class="card">
                <div class="card-header"><h3>Tambah Perangkat</h3></div>
                <form method="POST">
                    <div class="form-group">
                        <label>Kategori Produk</label>
                        <select name="product_id" class="form-control" required>
                            <option value="">-- Pilih Kategori --</option>
                            <?php foreach ($products as $p): ?>
                                <option value="<?= $p['product_id'] ?>"><?= htmlspecialchars($p['product_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Brand</label>
                        <select name="brand_id" class="form-control" required>
                            <option value="">-- Pilih Brand --</option>
                            <?php foreach ($brands as $b): ?>
                                <option value="<?= $b['brand_id'] ?>"><?= htmlspecialchars($b['brand_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Jenis Perangkat</label>
                        <input type="text" name="ua_type" class="form-control" placeholder="Contoh: Inverter 1 PK" required>
                    </div>
                    <div class="form-group">
                        <label>Model Perangkat</label>
                        <input type="text" name="ua_model" class="form-control" placeholder="Contoh: AR09TY" required>
                    </div>
                    <button type="submit" name="add_appliance" class="btn btn-primary btn-block">Simpan Perangkat</button>
                </form>
            </div>

            <div class="card">
                <div class="card-header"><h3>Daftar Perangkat Tersimpan</h3></div>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr><th>Kategori</th><th>Brand</th><th>Jenis & Model</th><th>Aksi</th></tr>
                        </thead>
                        <tbody>
                            <?php if (empty($appliances)): ?>
                                <tr><td colspan="4" style="text-align:center;">Belum ada perangkat.</td></tr>
                            <?php else: ?>
                                <?php foreach ($appliances as $app): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($app['product_name']) ?></td>
                                        <td><?= htmlspecialchars($app['brand_name']) ?></td>
                                        <td><?= htmlspecialchars($app['ua_type'] . ' - ' . $app['ua_model']) ?></td>
                                        <td>
                                            <a href="?delete=<?= $app['ua_id'] ?>" class="btn btn-danger btn-sm" onclick="return confirmAction('Hapus perangkat ini?')">Hapus</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <script src="script.js"></script>
</body>
</html>
<?php
require_once 'database.php';
checkRole('user');

$userId = $_SESSION['id'];
$invoiceId = isset($_GET['invoice_id']) ? (int)$_GET['invoice_id'] : 0;
$message = '';
$error = '';

$stmt = $pdo->prepare("
    SELECT i.*, s.Service_ID, p.Product_Name, b.Brand_Name, ua.UA_Model
    FROM Invoice i
    JOIN Service s ON i.Service_ID = s.Service_ID
    JOIN User_Appliances ua ON s.UA_ID = ua.UA_ID
    JOIN Product p ON ua.Product_ID = p.Product_ID
    JOIN Brand b ON ua.Brand_ID = b.Brand_ID
    WHERE i.Invoice_ID = ? AND ua.User_ID = ?
");
$stmt->execute([$invoiceId, $userId]);
$invoice = $stmt->fetch();

if (!$invoice) {
    die("Invoice tidak ditemukan.");
}

$stmtItems = $pdo->prepare("SELECT * FROM InvoDet WHERE Invoice_ID = ?");
$stmtItems->execute([$invoiceId]);
$items = $stmtItems->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $method = trim($_POST['payment_method']);
    $amount = (float)$invoice['invoice_total'];

    if (!empty($_FILES['payment_proof']['name'])) {
        $ext = strtolower(pathinfo($_FILES['payment_proof']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'pdf'];

        if (!in_array($ext, $allowed)) {
            $error = "Format file harus JPG, JPEG, PNG, atau PDF.";
        } else {
            $uploadDir = 'upload/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            $fileName = 'proof_' . $invoiceId . '_' . time() . '.' . $ext;

            if (move_uploaded_file($_FILES['payment_proof']['tmp_name'], $uploadDir . $fileName)) {
                $pdo->prepare("
                    INSERT INTO Payment (Invoice_ID, Payment_Method, Payment_Amount, Payment_Proof, Payment_Status)
                    VALUES (?, ?, ?, ?, 'Pending')
                ")->execute([$invoiceId, $method, $amount, $fileName]);

                $pdo->prepare("UPDATE Invoice SET Invoice_Status = 'Pending Verification' WHERE Invoice_ID = ?")->execute([$invoiceId]);
                $pdo->prepare("UPDATE Service SET Service_Status = 'Menunggu Verifikasi' WHERE Service_ID = ?")->execute([$invoice['service_id']]);

                $message = "Bukti pembayaran berhasil diunggah. Menunggu verifikasi pengelola.";
            } else {
                $error = "Gagal mengunggah bukti pembayaran.";
            }
        }
    } else {
        $error = "Pilih file bukti pembayaran terlebih dahulu.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran Invoice #<?= $invoiceId ?> - FixTrust</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <nav class="navbar">
        <div class="brand">FixTrust - User</div>
        <div class="nav-links">
            <a href="userdashboard.php">Dashboard</a>
            <a href="userappliances.php">Perangkat Saya</a>
            <a href="userreqservice.php">Ajukan Servis</a>
            <a href="logout.php">Logout</a>
        </div>
    </nav>

    <div class="container">
        <?php if ($message): ?><div class="alert alert-success"><?= htmlspecialchars($message) ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>

        <div class="grid-2">
            <div class="card">
                <div class="card-header"><h3>Detail Invoice #<?= $invoiceId ?></h3></div>
                <p><strong>Perangkat:</strong> <?= htmlspecialchars($invoice['product_name'] . ' - ' . $invoice['brand_name'] . ' (' . $invoice['ua_model'] . ')') ?></p>
                <p><strong>Biaya Jasa Servis:</strong> <?= formatRupiah($invoice['invoice_servicefee']) ?></p>

                <?php if (!empty($items)): ?>
                    <table style="margin-top: 0.8rem;">
                        <thead><tr><th>Komponen</th><th>Qty</th><th>Harga</th><th>Subtotal</th></tr></thead>
                        <tbody>
                            <?php foreach ($items as $it): ?>
                                <tr>
                                    <td><?= htmlspecialchars($it['invodet_name']) ?></td>
                                    <td><?= (int)$it['invodet_qty'] ?></td>
                                    <td><?= formatRupiah($it['invodet_price']) ?></td>
                                    <td><?= formatRupiah($it['invodet_qty'] * $it['invodet_price']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>

                <h3 style="margin-top: 1rem; color: var(--primary);">Total: <?= formatRupiah($invoice['invoice_total']) ?></h3>
            </div>

            <div class="card">
                <div class="card-header"><h3>Unggah Bukti Pembayaran</h3></div>
                <form method="POST" enctype="multipart/form-data">
                    <div class="form-group">
                        <label>Metode Pembayaran</label>
                        <select name="payment_method" class="form-control" required>
                            <option value="Transfer Bank BCA">Transfer Bank BCA</option>
                            <option value="Transfer Bank Mandiri">Transfer Bank Mandiri</option>
                            <option value="QRIS / E-Wallet">QRIS / E-Wallet</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Nominal</label>
                        <input type="text" class="form-control" value="<?= formatRupiah($invoice['invoice_total']) ?>" readonly>
                    </div>
                    <div class="form-group">
                        <label>Bukti Pembayaran</label>
                        <input type="file" name="payment_proof" class="form-control" accept=".jpg,.jpeg,.png,.pdf" required>
                    </div>
                    <button type="submit" class="btn btn-success btn-block">Kirim Bukti Pembayaran</button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
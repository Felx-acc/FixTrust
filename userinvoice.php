<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

if (file_exists('database.php')) {
    require_once 'database.php';
} elseif (file_exists('db.php')) {
    require_once 'db.php';
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (function_exists('checkRole')) {
    checkRole('user');
} elseif (empty($_SESSION['role']) || $_SESSION['role'] !== 'user') {
    header("Location: index.php");
    exit;
}

$userId = $_SESSION['user_id'] ?? $_SESSION['id'] ?? null;
if (!$userId) {
    header("Location: index.php");
    exit;
}
$userId = (int)$userId;

$serviceId = (int)($_GET['service_id'] ?? $_POST['service_id'] ?? 0);
if ($serviceId <= 0) {
    header("Location: userdashboard.php");
    exit;
}

$message = '';
$error = '';

$stmt = $pdo->prepare("
    SELECT s.*,
           ua.ua_type,
           ua.ua_model,
           p.product_name,
           b.brand_name,
           t.technician_name,
           t.technician_contact
    FROM \"Service\" s
    JOIN user_appliances ua ON s.ua_id = ua.ua_id
    LEFT JOIN product p ON ua.product_id = p.product_id
    LEFT JOIN brand b ON ua.brand_id = b.brand_id
    LEFT JOIN technician t ON s.technician_id = t.technician_id
    WHERE s.service_id = ? AND ua.user_id = ?
    LIMIT 1
");
$stmt->execute([$serviceId, $userId]);
$service = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$service) {
    die("Data servis tidak ditemukan atau bukan milik akun Anda.");
}

$stmtInv = $pdo->prepare("
    SELECT *
    FROM public.invoice
    WHERE service_id = ?
    ORDER BY invoice_id DESC
    LIMIT 1
");
$stmtInv->execute([$serviceId]);
$invoice = $stmtInv->fetch(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $invoice && ($_POST['form_action'] ?? '') === 'pay_invoice') {
    $invId     = (int)$invoice['invoice_id'];
    $payMethod = trim((string)($_POST['payment_method'] ?? 'Transfer'));
    $payAmount = (float)($invoice['invoice_total'] ?? 0);
    $payProof  = trim((string)($_POST['payment_proof'] ?? 'Dibayar oleh user'));
    if ($payProof === '') {
        $payProof = 'Dibayar oleh user';
    }

    try {
        $pdo->beginTransaction();

        $insPay = $pdo->prepare("
            INSERT INTO public.payment (
                invoice_id,
                payment_method,
                payment_amount,
                payment_date,
                payment_proof,
                payment_status
            )
            VALUES (?, ?, ?, NOW(), ?, 'Paid')
        ");
        $insPay->execute([$invId, $payMethod, $payAmount, $payProof]);

        $updInv = $pdo->prepare("
            UPDATE public.invoice
            SET invoice_status = 'Paid'
            WHERE invoice_id = ?
        ");
        $updInv->execute([$invId]);

        $updSrv = $pdo->prepare("
            UPDATE \"Service\"
            SET service_status = 'Selesai'
            WHERE service_id = ?
        ");
        $updSrv->execute([$serviceId]);

        $pdo->commit();
        $message = "Pembayaran berhasil! Status invoice menjadi Paid dan servis ditandai Selesai.";

        $stmt->execute([$serviceId, $userId]);
        $service = $stmt->fetch(PDO::FETCH_ASSOC);

        $stmtInv->execute([$serviceId]);
        $invoice = $stmtInv->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error = "Gagal memproses pembayaran: " . $e->getMessage();
    }
}

$invoiceDetails = [];
$payments = [];
if ($invoice) {
    $stmtDet = $pdo->prepare("
        SELECT *
        FROM public.invodet
        WHERE invoice_id = ?
        ORDER BY invodet_id ASC
    ");
    $stmtDet->execute([(int)$invoice['invoice_id']]);
    $invoiceDetails = $stmtDet->fetchAll(PDO::FETCH_ASSOC);

    $stmtPay = $pdo->prepare("
        SELECT *
        FROM public.payment
        WHERE invoice_id = ?
        ORDER BY payment_id DESC
    ");
    $stmtPay->execute([(int)$invoice['invoice_id']]);
    $payments = $stmtPay->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice Servis #<?= (int)$serviceId ?> - FixTrust</title>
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
        <div class="card" style="max-width: 800px; margin: 0 auto;">
            <div class="card-header">
                <h3>Detail Invoice Servis #<?= (int)$serviceId ?></h3>
            </div>

            <?php if ($message !== ''): ?>
                <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
            <?php endif; ?>

            <?php if ($error !== ''): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <div style="background: #f8fafc; padding: 14px; border-radius: 8px; margin-bottom: 18px;">
                <p style="margin: 0 0 6px;"><strong>Perangkat:</strong> <?= htmlspecialchars(($service['product_name'] ?? '') . ' - ' . ($service['brand_name'] ?? '') . ' (' . ($service['ua_type'] ?? '') . ' / ' . ($service['ua_model'] ?? '') . ')') ?></p>
                <p style="margin: 0 0 6px;"><strong>Teknisi:</strong> <?= htmlspecialchars((string)($service['technician_name'] ?? '-')) ?></p>
                <p style="margin: 0 0 6px;"><strong>Keluhan:</strong> <?= htmlspecialchars((string)($service['service_problem'] ?? '-')) ?></p>
                <p style="margin: 0;"><strong>Status Servis:</strong> <?= htmlspecialchars((string)($service['service_status'] ?? '-')) ?></p>
            </div>

            <?php if (!$invoice): ?>
                <p style="margin: 0 0 16px;">Invoice untuk servis ini belum diterbitkan oleh teknisi.</p>
                <a href="userdashboard.php" class="btn btn-secondary">Kembali ke Dashboard</a>
            <?php else: ?>
                <div style="margin-bottom: 18px;">
                    <p style="margin: 0 0 6px;"><strong>No. Invoice:</strong> #<?= (int)$invoice['invoice_id'] ?> | <strong>Tanggal:</strong> <?= htmlspecialchars((string)($invoice['invoice_date'] ?? '-')) ?></p>
                    <p style="margin: 0 0 6px;"><strong>Biaya Jasa:</strong> Rp <?= number_format((float)($invoice['invoice_servicefee'] ?? 0), 0, ',', '.') ?></p>
                    <p style="margin: 0 0 6px;"><strong>Total Tagihan:</strong> Rp <?= number_format((float)($invoice['invoice_total'] ?? 0), 0, ',', '.') ?></p>
                    <p style="margin: 0;"><strong>Status Pembayaran:</strong> <?= htmlspecialchars((string)($invoice['invoice_status'] ?? 'Unpaid')) ?></p>
                </div>

                <?php if (!empty($invoiceDetails)): ?>
                    <h4>Rincian Item</h4>
                    <div style="overflow-x: auto; margin-bottom: 18px;">
                        <table class="table" style="width: 100%; border-collapse: collapse;">
                            <thead>
                                <tr>
                                    <th style="text-align: left; padding: 8px; border-bottom: 1px solid #e2e8f0;">Item</th>
                                    <th style="text-align: left; padding: 8px; border-bottom: 1px solid #e2e8f0;">Deskripsi</th>
                                    <th style="text-align: left; padding: 8px; border-bottom: 1px solid #e2e8f0;">Qty</th>
                                    <th style="text-align: left; padding: 8px; border-bottom: 1px solid #e2e8f0;">Harga</th>
                                    <th style="text-align: left; padding: 8px; border-bottom: 1px solid #e2e8f0;">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($invoiceDetails as $det): ?>
                                    <?php
                                    $qtyDet      = (int)($det['invodet_qty'] ?? 1);
                                    $priceDet    = (float)($det['invodet_price'] ?? 0);
                                    $subtotalDet = $qtyDet * $priceDet;
                                    ?>
                                    <tr>
                                        <td style="padding: 8px; border-bottom: 1px solid #f1f5f9;"><?= htmlspecialchars((string)($det['invodet_name'] ?? '-')) ?></td>
                                        <td style="padding: 8px; border-bottom: 1px solid #f1f5f9;"><?= htmlspecialchars((string)($det['invodet_desc'] ?? '-')) ?></td>
                                        <td style="padding: 8px; border-bottom: 1px solid #f1f5f9;"><?= $qtyDet ?></td>
                                        <td style="padding: 8px; border-bottom: 1px solid #f1f5f9;">Rp <?= number_format($priceDet, 0, ',', '.') ?></td>
                                        <td style="padding: 8px; border-bottom: 1px solid #f1f5f9;">Rp <?= number_format($subtotalDet, 0, ',', '.') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>

                <?php if (strcasecmp((string)($invoice['invoice_status'] ?? 'Unpaid'), 'Paid') !== 0): ?>
                    <form method="POST" action="" style="margin-bottom: 18px;">
                        <input type="hidden" name="service_id" value="<?= (int)$serviceId ?>">
                        <input type="hidden" name="form_action" value="pay_invoice">
                        <div class="form-group">
                            <label for="payment_method">Metode Pembayaran</label>
                            <select id="payment_method" name="payment_method" class="form-control">
                                <option value="Transfer">Transfer Bank</option>
                                <option value="E-Wallet">E-Wallet</option>
                                <option value="Tunai">Tunai</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="payment_proof">Bukti / Kode Referensi Pembayaran</label>
                            <input type="text" id="payment_proof" name="payment_proof" class="form-control" placeholder="Contoh: No. referensi transfer / nama bukti">
                        </div>
                        <button type="submit" class="btn btn-primary">Bayar Sekarang (Rp <?= number_format((float)($invoice['invoice_total'] ?? 0), 0, ',', '.') ?>)</button>
                    </form>
                <?php endif; ?>

                <?php if (!empty($payments)): ?>
                    <h4>Riwayat Pembayaran</h4>
                    <div style="overflow-x: auto; margin-bottom: 16px;">
                        <table class="table" style="width: 100%; border-collapse: collapse;">
                            <thead>
                                <tr>
                                    <th style="text-align: left; padding: 8px; border-bottom: 1px solid #e2e8f0;">Tanggal</th>
                                    <th style="text-align: left; padding: 8px; border-bottom: 1px solid #e2e8f0;">Metode</th>
                                    <th style="text-align: left; padding: 8px; border-bottom: 1px solid #e2e8f0;">Nominal</th>
                                    <th style="text-align: left; padding: 8px; border-bottom: 1px solid #e2e8f0;">Bukti / Ref</th>
                                    <th style="text-align: left; padding: 8px; border-bottom: 1px solid #e2e8f0;">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($payments as $pay): ?>
                                    <tr>
                                        <td style="padding: 8px; border-bottom: 1px solid #f1f5f9;"><?= htmlspecialchars((string)($pay['payment_date'] ?? '-')) ?></td>
                                        <td style="padding: 8px; border-bottom: 1px solid #f1f5f9;"><?= htmlspecialchars((string)($pay['payment_method'] ?? '-')) ?></td>
                                        <td style="padding: 8px; border-bottom: 1px solid #f1f5f9;">Rp <?= number_format((float)($pay['payment_amount'] ?? 0), 0, ',', '.') ?></td>
                                        <td style="padding: 8px; border-bottom: 1px solid #f1f5f9;"><?= htmlspecialchars((string)($pay['payment_proof'] ?? '-')) ?></td>
                                        <td style="padding: 8px; border-bottom: 1px solid #f1f5f9;"><?= htmlspecialchars((string)($pay['payment_status'] ?? '-')) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>

                <a href="userdashboard.php" class="btn btn-secondary">Kembali ke Dashboard</a>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
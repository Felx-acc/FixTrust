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
    checkRole('technician');
} elseif (empty($_SESSION['role']) || $_SESSION['role'] !== 'technician') {
    header("Location: index.php");
    exit;
}

$techId = $_SESSION['tech_id'] ?? $_SESSION['technician_id'] ?? $_SESSION['id'] ?? null;
if (!$techId) {
    header("Location: index.php");
    exit;
}
$techId = (int)$techId;

$serviceId = (int)($_GET['service_id'] ?? $_POST['service_id'] ?? 0);
if ($serviceId <= 0) {
    header("Location: techdashboard.php");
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
           u.user_name,
           u.user_contact,
           u.user_address,
           t.technician_name,
           d.diagnose_id,
           d.diagnose_detail,
           d.diagnose_solution,
           d.diagnose_estcost,
           d.diagnose_aprovstats
    FROM \"Service\" s
    JOIN user_appliances ua ON s.ua_id = ua.ua_id
    LEFT JOIN product p ON ua.product_id = p.product_id
    LEFT JOIN brand b ON ua.brand_id = b.brand_id
    JOIN users u ON ua.user_id = u.user_id
    LEFT JOIN technician t ON s.technician_id = t.technician_id
    LEFT JOIN LATERAL (
        SELECT *
        FROM public.diagnose d_sub
        WHERE d_sub.service_id = s.service_id
        ORDER BY d_sub.diagnose_id DESC
        LIMIT 1
    ) d ON TRUE
    WHERE s.service_id = ?
    LIMIT 1
");
$stmt->execute([$serviceId]);
$service = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$service) {
    die("Data servis tidak ditemukan.");
}

$assignedTechId = $service['technician_id'] ?? null;
if (!is_null($assignedTechId) && (int)$assignedTechId !== $techId) {
    die("Anda tidak memiliki akses untuk membuat invoice servis ini.");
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

$recalcInvoiceTotal = static function (PDO $pdoConn, int $invId): float {
    $stmtFee = $pdoConn->prepare("
        SELECT COALESCE(invoice_servicefee, 0) AS fee
        FROM public.invoice
        WHERE invoice_id = ?
    ");
    $stmtFee->execute([$invId]);
    $fee = (float)($stmtFee->fetch(PDO::FETCH_ASSOC)['fee'] ?? 0);

    $stmtSum = $pdoConn->prepare("
        SELECT COALESCE(SUM(invodet_qty * invodet_price), 0) AS items_total
        FROM public.invodet
        WHERE invoice_id = ?
    ");
    $stmtSum->execute([$invId]);
    $itemsTotal = (float)($stmtSum->fetch(PDO::FETCH_ASSOC)['items_total'] ?? 0);

    $newTotal = $fee + $itemsTotal;

    $upd = $pdoConn->prepare("
        UPDATE public.invoice
        SET invoice_total = ?
        WHERE invoice_id = ?
    ");
    $upd->execute([$newTotal, $invId]);

    return $newTotal;
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postAction = (string)($_POST['form_action'] ?? 'save_invoice');

    try {
        if ($postAction === 'add_item' && $invoice) {
            $invId     = (int)$invoice['invoice_id'];
            $itemName  = trim((string)($_POST['item_name'] ?? ''));
            $itemDesc  = trim((string)($_POST['item_desc'] ?? ''));
            $itemQty   = max(1, (int)($_POST['item_qty'] ?? 1));
            $itemPrice = max(0, (float)($_POST['item_price'] ?? 0));

            if ($itemName === '' || $itemDesc === '') {
                $error = "Nama item dan deskripsi wajib diisi.";
            } else {
                $pdo->beginTransaction();

                $insDet = $pdo->prepare("
                    INSERT INTO public.invodet (
                        invoice_id,
                        invodet_name,
                        invodet_desc,
                        invodet_qty,
                        invodet_price
                    )
                    VALUES (?, ?, ?, ?, ?)
                ");
                $insDet->execute([$invId, $itemName, $itemDesc, $itemQty, $itemPrice]);
                $recalcInvoiceTotal($pdo, $invId);

                $pdo->commit();
                $message = "Item biaya berhasil ditambahkan ke invoice.";
            }
        } elseif ($postAction === 'delete_item' && $invoice) {
            $invId     = (int)$invoice['invoice_id'];
            $invodetId = (int)($_POST['invodet_id'] ?? 0);

            if ($invodetId > 0) {
                $pdo->beginTransaction();

                $delDet = $pdo->prepare("
                    DELETE FROM public.invodet
                    WHERE invodet_id = ? AND invoice_id = ?
                ");
                $delDet->execute([$invodetId, $invId]);
                $recalcInvoiceTotal($pdo, $invId);

                $pdo->commit();
                $message = "Item biaya berhasil dihapus.";
            }
        } elseif ($postAction === 'record_payment' && $invoice) {
            $invId         = (int)$invoice['invoice_id'];
            $payDateRaw    = trim((string)($_POST['payment_date'] ?? ''));
            if ($payDateRaw === '') {
                $payDate = date('Y-m-d H:i:s');
            } elseif (strlen($payDateRaw) === 10) {
                $payDate = $payDateRaw . ' ' . date('H:i:s');
            } else {
                $payDate = str_replace('T', ' ', $payDateRaw);
            }

            $payMethod     = trim((string)($_POST['payment_method'] ?? 'Transfer'));
            $payAmount     = max(0, (float)($_POST['payment_amount'] ?? ($invoice['invoice_total'] ?? 0)));
            $payProof      = trim((string)($_POST['payment_proof'] ?? 'Dicatat teknisi'));
            $markCompleted = isset($_POST['mark_completed']);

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
                VALUES (?, ?, ?, ?, ?, 'Paid')
            ");
            $insPay->execute([$invId, $payMethod, $payAmount, $payDate, $payProof]);

            $updInv = $pdo->prepare("
                UPDATE public.invoice
                SET invoice_status = 'Paid'
                WHERE invoice_id = ?
            ");
            $updInv->execute([$invId]);

            if ($markCompleted) {
                $updSrv = $pdo->prepare("
                    UPDATE \"Service\"
                    SET service_status = 'Selesai'
                    WHERE service_id = ?
                ");
                $updSrv->execute([$serviceId]);
            }

            $pdo->commit();
            $message = "Pembayaran berhasil dicatat dan status invoice diperbarui menjadi Paid.";
        } else {
            $invDate       = trim((string)($_POST['invoice_date'] ?? date('Y-m-d')));
            if ($invDate === '') {
                $invDate = date('Y-m-d');
            }
            $serviceFeeRaw = trim((string)($_POST['invoice_servicefee'] ?? ($service['diagnose_estcost'] ?? 0)));
            $serviceFee    = is_numeric($serviceFeeRaw) ? max(0, (float)$serviceFeeRaw) : 0;

            $invTotalRaw   = trim((string)($_POST['invoice_total'] ?? ''));
            $invTotal      = ($invTotalRaw !== '' && is_numeric($invTotalRaw))
                ? max(0, (float)$invTotalRaw)
                : $serviceFee;

            $invStatus     = trim((string)($_POST['invoice_status'] ?? 'Unpaid'));
            if (!in_array($invStatus, ['Unpaid', 'Paid'], true)) {
                $invStatus = 'Unpaid';
            }

            $srvStatus     = trim((string)($_POST['service_status'] ?? 'Menunggu Pembayaran'));

            $pdo->beginTransaction();

            if (is_null($assignedTechId)) {
                $stmtAssign = $pdo->prepare("
                    UPDATE \"Service\"
                    SET technician_id = ?
                    WHERE service_id = ?
                ");
                $stmtAssign->execute([$techId, $serviceId]);
            }

            if ($invoice) {
                $invId = (int)$invoice['invoice_id'];
                $updInv = $pdo->prepare("
                    UPDATE public.invoice
                    SET invoice_date = ?,
                        invoice_servicefee = ?,
                        invoice_total = ?,
                        invoice_status = ?
                    WHERE invoice_id = ?
                ");
                $updInv->execute([$invDate, $serviceFee, $invTotal, $invStatus, $invId]);
            } else {
                $insInv = $pdo->prepare("
                    INSERT INTO public.invoice (
                        service_id,
                        invoice_date,
                        invoice_servicefee,
                        invoice_total,
                        invoice_status
                    )
                    VALUES (?, ?, ?, ?, ?)
                ");
                $insInv->execute([$serviceId, $invDate, $serviceFee, $invTotal, $invStatus]);
            }

            $allowedSrvStatuses = ['Menunggu Pembayaran', 'Selesai'];
            if (in_array($srvStatus, $allowedSrvStatuses, true)) {
                $updSrv = $pdo->prepare("
                    UPDATE \"Service\"
                    SET service_status = ?
                    WHERE service_id = ?
                ");
                $updSrv->execute([$srvStatus, $serviceId]);
            }

            $pdo->commit();
            $message = "Data invoice berhasil disimpan.";
        }

        $stmt->execute([$serviceId]);
        $service = $stmt->fetch(PDO::FETCH_ASSOC);

        $stmtInv->execute([$serviceId]);
        $invoice = $stmtInv->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error = "Gagal memproses invoice: " . $e->getMessage();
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

$invDateVal    = $invoice['invoice_date'] ?? date('Y-m-d');
$serviceFeeVal = $invoice['invoice_servicefee'] ?? ($service['diagnose_estcost'] ?? 0);
$invTotalVal   = $invoice['invoice_total'] ?? $serviceFeeVal;
$invStatusVal  = $invoice['invoice_status'] ?? 'Unpaid';
$srvStatusVal  = $service['service_status'] ?? 'Sedang Diperbaiki';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice Servis - FixTrust</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <nav class="navbar">
        <div class="brand">FixTrust - Technician</div>
        <div class="nav-links">
            <a href="techdashboard.php">Dashboard</a>
            <a href="logout.php">Logout</a>
        </div>
    </nav>

    <div class="container">
        <div class="card" style="max-width: 840px; margin: 0 auto;">
            <div class="card-header">
                <h3>Invoice Servis #<?= (int)$serviceId ?></h3>
            </div>

            <?php if ($message !== ''): ?>
                <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
            <?php endif; ?>

            <?php if ($error !== ''): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <div style="background: #f8fafc; padding: 14px; border-radius: 8px; margin-bottom: 18px;">
                <p style="margin: 0 0 6px;"><strong>Pelanggan:</strong> <?= htmlspecialchars($service['user_name'] ?? '-') ?> (<?= htmlspecialchars($service['user_contact'] ?? '-') ?>)</p>
                <p style="margin: 0 0 6px;"><strong>Alamat:</strong> <?= htmlspecialchars($service['user_address'] ?? '-') ?></p>
                <p style="margin: 0 0 6px;"><strong>Perangkat:</strong> <?= htmlspecialchars(($service['product_name'] ?? '') . ' - ' . ($service['brand_name'] ?? '') . ' (' . ($service['ua_type'] ?? '') . ' / ' . ($service['ua_model'] ?? '') . ')') ?></p>
                <p style="margin: 0 0 6px;"><strong>Keluhan:</strong> <?= htmlspecialchars($service['service_problem'] ?? '-') ?></p>
                <p style="margin: 0 0 6px;"><strong>Diagnosis & Solusi:</strong> <?= htmlspecialchars($service['diagnose_detail'] ?? '-') ?> | <?= htmlspecialchars($service['diagnose_solution'] ?? '-') ?></p>
                <p style="margin: 0;"><strong>Estimasi Diagnosis:</strong> Rp <?= number_format((float)($service['diagnose_estcost'] ?? 0), 0, ',', '.') ?> | <strong>Status Servis:</strong> <?= htmlspecialchars($srvStatusVal) ?></p>
            </div>

            <form method="POST" action="" style="margin-bottom: 24px;">
                <input type="hidden" name="service_id" value="<?= (int)$serviceId ?>">
                <input type="hidden" name="form_action" value="save_invoice">

                <div class="form-group">
                    <label for="invoice_date">Tanggal Invoice</label>
                    <input type="date" id="invoice_date" name="invoice_date" class="form-control" value="<?= htmlspecialchars((string)$invDateVal) ?>" required>
                </div>

                <div class="form-group">
                    <label for="invoice_servicefee">Biaya Jasa / Servis (Rp)</label>
                    <input type="number" step="0.01" min="0" id="invoice_servicefee" name="invoice_servicefee" class="form-control" value="<?= htmlspecialchars((string)$serviceFeeVal) ?>" required>
                </div>

                <div class="form-group">
                    <label for="invoice_total">Total Tagihan (Rp)</label>
                    <input type="number" step="0.01" min="0" id="invoice_total" name="invoice_total" class="form-control" value="<?= htmlspecialchars((string)$invTotalVal) ?>" required>
                </div>

                <div class="form-group">
                    <label for="invoice_status">Status Pembayaran</label>
                    <select id="invoice_status" name="invoice_status" class="form-control">
                        <option value="Unpaid" <?= $invStatusVal === 'Unpaid' ? 'selected' : '' ?>>Unpaid</option>
                        <option value="Paid" <?= $invStatusVal === 'Paid' ? 'selected' : '' ?>>Paid</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="service_status">Update Status Servis</label>
                    <select id="service_status" name="service_status" class="form-control">
                        <option value="Menunggu Pembayaran" <?= $srvStatusVal === 'Menunggu Pembayaran' ? 'selected' : '' ?>>Menunggu Pembayaran</option>
                        <option value="Selesai" <?= $srvStatusVal === 'Selesai' ? 'selected' : '' ?>>Selesai</option>
                    </select>
                </div>

                <div style="display: flex; gap: 10px; align-items: center;">
                    <button type="submit" class="btn btn-primary"><?= $invoice ? 'Update Invoice' : 'Simpan Invoice' ?></button>
                    <a href="techdashboard.php" class="btn btn-secondary">Kembali ke Dashboard</a>
                </div>
            </form>

            <?php if ($invoice): ?>
                <hr style="margin: 20px 0; border: 0; border-top: 1px solid #e2e8f0;">
                <h4>Rincian Item Invoice #<?= (int)$invoice['invoice_id'] ?></h4>

                <?php if (!empty($invoiceDetails)): ?>
                    <div style="overflow-x: auto; margin-bottom: 16px;">
                        <table class="table" style="width: 100%; border-collapse: collapse;">
                            <thead>
                                <tr>
                                    <th style="text-align: left; padding: 8px; border-bottom: 1px solid #e2e8f0;">Nama Item</th>
                                    <th style="text-align: left; padding: 8px; border-bottom: 1px solid #e2e8f0;">Deskripsi</th>
                                    <th style="text-align: left; padding: 8px; border-bottom: 1px solid #e2e8f0;">Qty</th>
                                    <th style="text-align: left; padding: 8px; border-bottom: 1px solid #e2e8f0;">Harga</th>
                                    <th style="text-align: left; padding: 8px; border-bottom: 1px solid #e2e8f0;">Subtotal</th>
                                    <th style="text-align: left; padding: 8px; border-bottom: 1px solid #e2e8f0;">Aksi</th>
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
                                        <td style="padding: 8px; border-bottom: 1px solid #f1f5f9;">
                                            <form method="POST" action="" style="display: inline;">
                                                <input type="hidden" name="service_id" value="<?= (int)$serviceId ?>">
                                                <input type="hidden" name="form_action" value="delete_item">
                                                <input type="hidden" name="invodet_id" value="<?= (int)$det['invodet_id'] ?>">
                                                <button type="submit" class="btn btn-secondary" style="padding: 4px 8px; font-size: 12px;">Hapus</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>

                <form method="POST" action="" style="margin-bottom: 24px;">
                    <input type="hidden" name="service_id" value="<?= (int)$serviceId ?>">
                    <input type="hidden" name="form_action" value="add_item">
                    <div style="display: grid; grid-template-columns: 1.5fr 2fr 1fr 1fr auto; gap: 10px; align-items: end;">
                        <div class="form-group" style="margin-bottom: 0;">
                            <label for="item_name">Nama Item</label>
                            <input type="text" id="item_name" name="item_name" class="form-control" placeholder="Contoh: Kapasitor / Jasa" required>
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label for="item_desc">Deskripsi</label>
                            <input type="text" id="item_desc" name="item_desc" class="form-control" placeholder="Keterangan item atau perbaikan" required>
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label for="item_qty">Qty</label>
                            <input type="number" id="item_qty" name="item_qty" class="form-control" min="1" value="1" required>
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label for="item_price">Harga (Rp)</label>
                            <input type="number" id="item_price" name="item_price" class="form-control" min="0" step="0.01" required>
                        </div>
                        <button type="submit" class="btn btn-primary">+ Tambah</button>
                    </div>
                </form>

                <hr style="margin: 20px 0; border: 0; border-top: 1px solid #e2e8f0;">
                <h4>Riwayat & Catat Pembayaran (Payment)</h4>

                <?php if (!empty($payments)): ?>
                    <div style="overflow-x: auto; margin-bottom: 16px;">
                        <table class="table" style="width: 100%; border-collapse: collapse;">
                            <thead>
                                <tr>
                                    <th style="text-align: left; padding: 8px; border-bottom: 1px solid #e2e8f0;">Tanggal</th>
                                    <th style="text-align: left; padding: 8px; border-bottom: 1px solid #e2e8f0;">Metode</th>
                                    <th style="text-align: left; padding: 8px; border-bottom: 1px solid #e2e8f0;">Nominal</th>
                                    <th style="text-align: left; padding: 8px; border-bottom: 1px solid #e2e8f0;">Status</th>
                                    <th style="text-align: left; padding: 8px; border-bottom: 1px solid #e2e8f0;">Bukti / Referensi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($payments as $pay): ?>
                                    <tr>
                                        <td style="padding: 8px; border-bottom: 1px solid #f1f5f9;"><?= htmlspecialchars((string)($pay['payment_date'] ?? '-')) ?></td>
                                        <td style="padding: 8px; border-bottom: 1px solid #f1f5f9;"><?= htmlspecialchars((string)($pay['payment_method'] ?? '-')) ?></td>
                                        <td style="padding: 8px; border-bottom: 1px solid #f1f5f9;">Rp <?= number_format((float)($pay['payment_amount'] ?? 0), 0, ',', '.') ?></td>
                                        <td style="padding: 8px; border-bottom: 1px solid #f1f5f9;"><?= htmlspecialchars((string)($pay['payment_status'] ?? '-')) ?></td>
                                        <td style="padding: 8px; border-bottom: 1px solid #f1f5f9;"><?= htmlspecialchars((string)($pay['payment_proof'] ?? '-')) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>

                <form method="POST" action="">
                    <input type="hidden" name="service_id" value="<?= (int)$serviceId ?>">
                    <input type="hidden" name="form_action" value="record_payment">
                    <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 10px; margin-bottom: 12px;">
                        <div class="form-group" style="margin-bottom: 0;">
                            <label for="payment_date">Waktu Bayar</label>
                            <input type="datetime-local" id="payment_date" name="payment_date" class="form-control" value="<?= date('Y-m-d\TH:i') ?>" required>
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label for="payment_method">Metode Pembayaran</label>
                            <select id="payment_method" name="payment_method" class="form-control">
                                <option value="Transfer">Transfer</option>
                                <option value="Tunai">Tunai</option>
                                <option value="E-Wallet">E-Wallet</option>
                            </select>
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label for="payment_amount">Nominal Bayar (Rp)</label>
                            <input type="number" id="payment_amount" name="payment_amount" class="form-control" step="0.01" min="0" value="<?= htmlspecialchars((string)$invTotalVal) ?>" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="payment_proof">Bukti / Kode Referensi Pembayaran</label>
                        <input type="text" id="payment_proof" name="payment_proof" class="form-control" placeholder="Contoh: TRX-12345 atau link/nama file bukti">
                    </div>
                    <div class="form-group">
                        <label style="display: inline-flex; align-items: center; gap: 8px; font-weight: normal;">
                            <input type="checkbox" name="mark_completed" value="1" checked>
                            Tandai status servis menjadi <strong>Selesai</strong>
                        </label>
                    </div>
                    <button type="submit" class="btn btn-primary">Catat Pembayaran Lunas</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
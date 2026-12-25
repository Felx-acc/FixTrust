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

$userName = $_SESSION['user_name'] ?? $_SESSION['name'] ?? 'User';
$message = '';
$error = '';

// Proses aksi persetujuan atau penolakan diagnosis oleh user
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['service_id'])) {
    $action    = (string)$_POST['action'];
    $serviceId = (int)$_POST['service_id'];

    if ($serviceId > 0 && in_array($action, ['approve_diag', 'reject_diag'], true)) {
        try {
            $cekMilik = $pdo->prepare("
                SELECT s.service_id
                FROM \"Service\" s
                JOIN user_appliances ua ON s.ua_id = ua.ua_id
                WHERE s.service_id = ? AND ua.user_id = ?
                LIMIT 1
            ");
            $cekMilik->execute([$serviceId, $userId]);

            if (!$cekMilik->fetch(PDO::FETCH_ASSOC)) {
                $error = "Data servis tidak ditemukan atau bukan milik akun Anda.";
            } else {
                $pdo->beginTransaction();

                if ($action === 'approve_diag') {
                    $updDiag = $pdo->prepare("
                        UPDATE public.diagnose
                        SET diagnose_aprovstats = 'Approved'
                        WHERE service_id = ?
                    ");
                    $updDiag->execute([$serviceId]);

                    $updSrv = $pdo->prepare("
                        UPDATE \"Service\"
                        SET service_status = 'Sedang Diperbaiki'
                        WHERE service_id = ?
                    ");
                    $updSrv->execute([$serviceId]);

                    $message = "Diagnosis disetujui. Servis #" . $serviceId . " dilanjutkan ke tahap perbaikan.";
                } elseif ($action === 'reject_diag') {
                    $updDiag = $pdo->prepare("
                        UPDATE public.diagnose
                        SET diagnose_aprovstats = 'Rejected'
                        WHERE service_id = ?
                    ");
                    $updDiag->execute([$serviceId]);

                    $updSrv = $pdo->prepare("
                        UPDATE \"Service\"
                        SET service_status = 'Dibatalkan'
                        WHERE service_id = ?
                    ");
                    $updSrv->execute([$serviceId]);

                    $message = "Diagnosis ditolak. Servis #" . $serviceId . " ditandai dibatalkan.";
                }

                $pdo->commit();
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = "Gagal memperbarui status diagnosis: " . $e->getMessage();
        }
    }
}

$stmtServices = $pdo->prepare("
    SELECT s.service_id,
           s.ua_id,
           s.technician_id,
           s.speciality_id,
           s.service_problem,
           s.service_date,
           s.service_status,
           ua.ua_type,
           ua.ua_model,
           p.product_name,
           b.brand_name,
           t.technician_name,
           t.technician_contact,
           sp.speciality_type,
           d.diagnose_id,
           d.diagnose_detail,
           d.diagnose_solution,
           d.diagnose_estcost,
           d.diagnose_date,
           d.diagnose_aprovstats,
           inv.invoice_id,
           inv.invoice_total,
           inv.invoice_status
    FROM \"Service\" s
    JOIN user_appliances ua ON s.ua_id = ua.ua_id
    LEFT JOIN product p ON ua.product_id = p.product_id
    LEFT JOIN brand b ON ua.brand_id = b.brand_id
    LEFT JOIN technician t ON s.technician_id = t.technician_id
    LEFT JOIN speciality sp ON s.speciality_id = sp.speciality_id
    LEFT JOIN LATERAL (
        SELECT *
        FROM public.diagnose d_sub
        WHERE d_sub.service_id = s.service_id
        ORDER BY d_sub.diagnose_id DESC
        LIMIT 1
    ) d ON TRUE
    LEFT JOIN LATERAL (
        SELECT *
        FROM public.invoice inv_sub
        WHERE inv_sub.service_id = s.service_id
        ORDER BY inv_sub.invoice_id DESC
        LIMIT 1
    ) inv ON TRUE
    WHERE ua.user_id = ?
    ORDER BY s.service_id DESC
");
$stmtServices->execute([$userId]);
$services = $stmtServices->fetchAll(PDO::FETCH_ASSOC);

$stmtCountAppliances = $pdo->prepare("
    SELECT COUNT(*) AS total
    FROM user_appliances
    WHERE user_id = ?
");
$stmtCountAppliances->execute([$userId]);
$totalAppliances = (int)($stmtCountAppliances->fetch(PDO::FETCH_ASSOC)['total'] ?? 0);

$totalServices = count($services);
$activeServices = 0;
foreach ($services as $srv) {
    $st = strtolower((string)($srv['service_status'] ?? ''));
    if (!in_array($st, ['selesai', 'dibatalkan', 'cancelled', 'completed'], true)) {
        $activeServices++;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard User - FixTrust</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <nav class="navbar">
        <div class="brand">FixTrust - User</div>
        <div class="nav-links">
            <a href="userdashboard.php" class="active">Dashboard</a>
            <a href="userappliances.php">Perangkat Saya</a>
            <a href="userreqservice.php">Ajukan Servis</a>
            <a href="logout.php">Logout</a>
        </div>
    </nav>

    <div class="container">
        <div class="card" style="margin-bottom: 20px;">
            <div class="card-header">
                <h3>Selamat Datang, <?= htmlspecialchars((string)$userName) ?></h3>
            </div>
            <p style="margin: 0 0 14px;">Kelola perangkat Anda, ajukan permintaan servis baru, dan tinjau hasil diagnosis teknisi.</p>
            <div style="display: flex; gap: 16px; flex-wrap: wrap; margin-bottom: 16px;">
                <div style="background: #f8fafc; padding: 12px 16px; border-radius: 8px; min-width: 160px;">
                    <div style="font-size: 13px; color: #64748b;">Total Perangkat</div>
                    <div style="font-size: 22px; font-weight: bold;"><?= (int)$totalAppliances ?></div>
                </div>
                <div style="background: #f8fafc; padding: 12px 16px; border-radius: 8px; min-width: 160px;">
                    <div style="font-size: 13px; color: #64748b;">Total Servis</div>
                    <div style="font-size: 22px; font-weight: bold;"><?= (int)$totalServices ?></div>
                </div>
                <div style="background: #f8fafc; padding: 12px 16px; border-radius: 8px; min-width: 160px;">
                    <div style="font-size: 13px; color: #64748b;">Servis Aktif</div>
                    <div style="font-size: 22px; font-weight: bold;"><?= (int)$activeServices ?></div>
                </div>
            </div>
            <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                <a href="userreqservice.php" class="btn btn-primary">+ Ajukan Servis Baru</a>
                <a href="userappliances.php" class="btn btn-secondary">Kelola Perangkat</a>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3>Riwayat & Status Servis</h3>
            </div>

            <?php if ($message !== ''): ?>
                <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
            <?php endif; ?>

            <?php if ($error !== ''): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <?php if (empty($services)): ?>
                <p style="margin: 0;">Belum ada data servis. Silakan <a href="userreqservice.php">ajukan permintaan servis</a> terlebih dahulu.</p>
            <?php else: ?>
                <div style="overflow-x: auto;">
                    <table class="table" style="width: 100%; border-collapse: collapse;">
                        <thead>
                            <tr>
                                <th style="text-align: left; padding: 10px; border-bottom: 1px solid #e2e8f0;">ID</th>
                                <th style="text-align: left; padding: 10px; border-bottom: 1px solid #e2e8f0;">Perangkat</th>
                                <th style="text-align: left; padding: 10px; border-bottom: 1px solid #e2e8f0;">Keluhan</th>
                                <th style="text-align: left; padding: 10px; border-bottom: 1px solid #e2e8f0;">Teknisi</th>
                                <th style="text-align: left; padding: 10px; border-bottom: 1px solid #e2e8f0;">Diagnosis & Estimasi</th>
                                <th style="text-align: left; padding: 10px; border-bottom: 1px solid #e2e8f0;">Status Servis</th>
                                <th style="text-align: left; padding: 10px; border-bottom: 1px solid #e2e8f0;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($services as $srv): ?>
                                <?php
                                $sid       = (int)$srv['service_id'];
                                $devLabel  = trim(($srv['product_name'] ?? '') . ' ' . ($srv['brand_name'] ?? '') . ' ' . ($srv['ua_type'] ?? '') . ' (' . ($srv['ua_model'] ?? '') . ')');
                                $techLabel = $srv['technician_name'] ?? 'Menunggu Teknisi';
                                $statusSrv = $srv['service_status'] ?? 'Menunggu Konfirmasi';
                                $diagId    = $srv['diagnose_id'] ?? null;
                                $diagAprov = $srv['diagnose_aprovstats'] ?? null;
                                $estCost   = $srv['diagnose_estcost'] ?? null;
                                $invId     = $srv['invoice_id'] ?? null;
                                $invStatus = $srv['invoice_status'] ?? null;
                                $invTotal  = $srv['invoice_total'] ?? null;
                                ?>
                                <tr>
                                    <td style="padding: 10px; border-bottom: 1px solid #f1f5f9;">#<?= $sid ?></td>
                                    <td style="padding: 10px; border-bottom: 1px solid #f1f5f9;"><?= htmlspecialchars($devLabel) ?></td>
                                    <td style="padding: 10px; border-bottom: 1px solid #f1f5f9;"><?= htmlspecialchars((string)($srv['service_problem'] ?? '-')) ?></td>
                                    <td style="padding: 10px; border-bottom: 1px solid #f1f5f9;"><?= htmlspecialchars((string)$techLabel) ?></td>
                                    <td style="padding: 10px; border-bottom: 1px solid #f1f5f9;">
                                        <?php if ($diagId): ?>
                                            <div><strong>Detail:</strong> <?= htmlspecialchars((string)($srv['diagnose_detail'] ?? '-')) ?></div>
                                            <div><strong>Solusi:</strong> <?= htmlspecialchars((string)($srv['diagnose_solution'] ?? '-')) ?></div>
                                            <div><strong>Estimasi:</strong> Rp <?= number_format((float)$estCost, 0, ',', '.') ?></div>
                                            <div><strong>Persetujuan:</strong> <?= htmlspecialchars((string)($diagAprov ?? 'Pending')) ?></div>
                                        <?php else: ?>
                                            <span style="color: #64748b;">Belum ada diagnosis</span>
                                        <?php endif; ?>
                                        <?php if ($invId): ?>
                                            <div style="margin-top: 6px; padding-top: 6px; border-top: 1px dashed #cbd5e1;">
                                                <strong>Invoice #<?= (int)$invId ?>:</strong> Rp <?= number_format((float)$invTotal, 0, ',', '.') ?> (<?= htmlspecialchars((string)$invStatus) ?>)
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td style="padding: 10px; border-bottom: 1px solid #f1f5f9;">
                                        <strong><?= htmlspecialchars((string)$statusSrv) ?></strong>
                                    </td>
                                    <td style="padding: 10px; border-bottom: 1px solid #f1f5f9;">
                                        <?php $hasAction = false; ?>
                                        <?php if ($diagId && strcasecmp((string)$diagAprov, 'Pending') === 0): ?>
                                            <?php $hasAction = true; ?>
                                            <form method="POST" action="" style="display: inline-block; margin-bottom: 4px;">
                                                <input type="hidden" name="service_id" value="<?= $sid ?>">
                                                <input type="hidden" name="action" value="approve_diag">
                                                <button type="submit" class="btn btn-primary" style="padding: 6px 10px; font-size: 12px;">Setujui</button>
                                            </form>
                                            <form method="POST" action="" style="display: inline-block; margin-bottom: 4px;">
                                                <input type="hidden" name="service_id" value="<?= $sid ?>">
                                                <input type="hidden" name="action" value="reject_diag">
                                                <button type="submit" class="btn btn-secondary" style="padding: 6px 10px; font-size: 12px;">Tolak</button>
                                            </form>
                                        <?php endif; ?>

                                        <?php if ($invId): ?>
                                            <?php $hasAction = true; ?>
                                            <a href="userinvoice.php?service_id=<?= $sid ?>" class="btn btn-primary" style="padding: 6px 10px; font-size: 12px; display: inline-block;">
                                                <?= strcasecmp((string)$invStatus, 'Paid') === 0 ? 'Lihat Invoice' : 'Bayar Invoice' ?>
                                            </a>
                                        <?php endif; ?>

                                        <?php if (!$hasAction): ?>
                                            <span style="color: #64748b;">-</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
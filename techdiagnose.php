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
           ua.ua_type, ua.ua_model,
           p.product_name, b.brand_name,
           u.user_name, u.user_contact, u.user_address,
           sp.speciality_type
    FROM \"Service\" s
    JOIN user_appliances ua ON s.ua_id = ua.ua_id
    JOIN product p ON ua.product_id = p.product_id
    JOIN brand b ON ua.brand_id = b.brand_id
    JOIN users u ON ua.user_id = u.user_id
    LEFT JOIN speciality sp ON s.speciality_id = sp.speciality_id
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
    die("Anda tidak memiliki akses untuk mendiagnosis servis ini.");
}

$stmtDiag = $pdo->prepare("
    SELECT *
    FROM public.diagnose
    WHERE service_id = ?
    ORDER BY diagnose_id DESC
    LIMIT 1
");
$stmtDiag->execute([$serviceId]);
$diagnose = $stmtDiag->fetch(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $diagDetail   = trim((string)($_POST['diagnose_detail'] ?? ''));
    $diagSolution = trim((string)($_POST['diagnose_solution'] ?? ''));
    $estCostRaw   = trim((string)($_POST['diagnose_estcost'] ?? '0'));
    $estCost      = is_numeric($estCostRaw) ? (float)$estCostRaw : 0;
    $diagDate     = trim((string)($_POST['diagnose_date'] ?? date('Y-m-d')));
    if ($diagDate === '') {
        $diagDate = date('Y-m-d');
    }
    $newStatus    = trim((string)($_POST['service_status'] ?? 'Menunggu Persetujuan'));

    if ($diagDetail === '' || $diagSolution === '') {
        $error = "Detail diagnosis dan rencana solusi/perbaikan wajib diisi.";
    } else {
        try {
            $pdo->beginTransaction();

            if (is_null($assignedTechId)) {
                $stmtAssign = $pdo->prepare("
                    UPDATE \"Service\"
                    SET technician_id = ?
                    WHERE service_id = ?
                ");
                $stmtAssign->execute([$techId, $serviceId]);
            }

            if ($diagnose) {
                $diagId = $diagnose['diagnose_id'] ?? $diagnose['Diagnose_ID'];
                $updDiag = $pdo->prepare("
                    UPDATE public.diagnose
                    SET diagnose_detail = ?,
                        diagnose_solution = ?,
                        diagnose_estcost = ?,
                        diagnose_date = ?,
                        diagnose_aprovstats = COALESCE(NULLIF(diagnose_aprovstats, ''), 'Pending')
                    WHERE diagnose_id = ?
                ");
                $updDiag->execute([$diagDetail, $diagSolution, $estCost, $diagDate, $diagId]);
            } else {
                $insDiag = $pdo->prepare("
                    INSERT INTO public.diagnose (
                        service_id,
                        diagnose_detail,
                        diagnose_solution,
                        diagnose_estcost,
                        diagnose_date,
                        diagnose_aprovstats
                    )
                    VALUES (?, ?, ?, ?, ?, 'Pending')
                ");
                $insDiag->execute([$serviceId, $diagDetail, $diagSolution, $estCost, $diagDate]);
            }

            $allowedStatuses = ['Sedang Diperiksa', 'Menunggu Persetujuan', 'Sedang Diperbaiki'];
            if (!in_array($newStatus, $allowedStatuses, true)) {
                $newStatus = 'Menunggu Persetujuan';
            }

            $updSrv = $pdo->prepare("
                UPDATE \"Service\"
                SET service_status = ?
                WHERE service_id = ?
            ");
            $updSrv->execute([$newStatus, $serviceId]);

            $pdo->commit();
            $message = "Hasil diagnosis berhasil disimpan.";

            $stmt->execute([$serviceId]);
            $service = $stmt->fetch(PDO::FETCH_ASSOC);

            $stmtDiag->execute([$serviceId]);
            $diagnose = $stmtDiag->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = "Gagal menyimpan diagnosis: " . $e->getMessage();
        }
    }
}

$currentDetail   = $diagnose['diagnose_detail'] ?? '';
$currentSolution = $diagnose['diagnose_solution'] ?? '';
$currentCost     = $diagnose['diagnose_estcost'] ?? 0;
$currentDate     = $diagnose['diagnose_date'] ?? date('Y-m-d');
$currentAprov    = $diagnose['diagnose_aprovstats'] ?? 'Pending';
$currentStatus   = $service['service_status'] ?? 'Sedang Diperiksa';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Input Diagnosis - FixTrust</title>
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
        <div class="card" style="max-width: 780px; margin: 0 auto;">
            <div class="card-header">
                <h3>Diagnosis Servis #<?= (int)$serviceId ?></h3>
            </div>

            <?php if ($message !== ''): ?>
                <div class="alert alert-success">
                    <?= htmlspecialchars($message) ?> <a href="techdashboard.php">Kembali ke Dashboard</a>
                </div>
            <?php endif; ?>

            <?php if ($error !== ''): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <div style="background: #f8fafc; padding: 14px; border-radius: 8px; margin-bottom: 18px;">
                <p style="margin: 0 0 6px;"><strong>Pelanggan:</strong> <?= htmlspecialchars($service['user_name'] ?? '-') ?> (<?= htmlspecialchars($service['user_contact'] ?? '-') ?>)</p>
                <p style="margin: 0 0 6px;"><strong>Alamat:</strong> <?= htmlspecialchars($service['user_address'] ?? '-') ?></p>
                <p style="margin: 0 0 6px;"><strong>Perangkat:</strong> <?= htmlspecialchars(($service['product_name'] ?? '') . ' - ' . ($service['brand_name'] ?? '') . ' (' . ($service['ua_type'] ?? '') . ' / ' . ($service['ua_model'] ?? '') . ')') ?></p>
                <p style="margin: 0 0 6px;"><strong>Spesialisasi:</strong> <?= htmlspecialchars($service['speciality_type'] ?? 'Umum') ?></p>
                <p style="margin: 0 0 6px;"><strong>Keluhan:</strong> <?= htmlspecialchars($service['service_problem'] ?? '-') ?></p>
                <p style="margin: 0;"><strong>Status Servis:</strong> <?= htmlspecialchars($currentStatus) ?> | <strong>Persetujuan Diagnosis:</strong> <?= htmlspecialchars($currentAprov) ?></p>
            </div>

            <form method="POST" action="">
                <input type="hidden" name="service_id" value="<?= (int)$serviceId ?>">

                <div class="form-group">
                    <label for="diagnose_detail">Detail Kerusakan / Hasil Pemeriksaan</label>
                    <textarea id="diagnose_detail" name="diagnose_detail" class="form-control" rows="3" required placeholder="Jelaskan hasil pemeriksaan dan sumber kerusakan..."><?= htmlspecialchars((string)$currentDetail) ?></textarea>
                </div>

                <div class="form-group">
                    <label for="diagnose_solution">Solusi / Tindakan Perbaikan</label>
                    <textarea id="diagnose_solution" name="diagnose_solution" class="form-control" rows="3" required placeholder="Jelaskan langkah perbaikan atau penggantian komponen..."><?= htmlspecialchars((string)$currentSolution) ?></textarea>
                </div>

                <div class="form-group">
                    <label for="diagnose_estcost">Estimasi Biaya Perbaikan (Rp)</label>
                    <input type="number" step="0.01" min="0" id="diagnose_estcost" name="diagnose_estcost" class="form-control" value="<?= htmlspecialchars((string)$currentCost) ?>" required>
                </div>

                <div class="form-group">
                    <label for="diagnose_date">Tanggal Diagnosis</label>
                    <input type="date" id="diagnose_date" name="diagnose_date" class="form-control" value="<?= htmlspecialchars((string)$currentDate) ?>" required>
                </div>

                <div class="form-group">
                    <label for="service_status">Update Status Servis</label>
                    <select id="service_status" name="service_status" class="form-control">
                        <option value="Sedang Diperiksa" <?= $currentStatus === 'Sedang Diperiksa' ? 'selected' : '' ?>>Sedang Diperiksa</option>
                        <option value="Menunggu Persetujuan" <?= $currentStatus === 'Menunggu Persetujuan' ? 'selected' : '' ?>>Menunggu Persetujuan</option>
                        <option value="Sedang Diperbaiki" <?= $currentStatus === 'Sedang Diperbaiki' ? 'selected' : '' ?>>Sedang Diperbaiki</option>
                    </select>
                </div>

                <div style="display: flex; gap: 10px; align-items: center;">
                    <button type="submit" class="btn btn-primary">Simpan Diagnosis</button>
                    <a href="techdashboard.php" class="btn btn-secondary">Kembali</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
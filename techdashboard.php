<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
require_once 'database.php';
checkRole('technician');

$tech_id = $_SESSION['tech_id'] ?? $_SESSION['technician_id'] ?? $_SESSION['id'] ?? null;

if (!$tech_id) {
    header("Location: index.php");
    exit;
}

$stmtTech = $pdo->prepare("
    SELECT Technician_ID, Technician_Name, Speciality_ID
    FROM Technician
    WHERE Technician_ID = ?
    LIMIT 1
");
$stmtTech->execute([$tech_id]);
$techData = $stmtTech->fetch();

if (!$techData) {
    header("Location: logout.php");
    exit;
}

$techId = (int)$techData['technician_id'];
$specialityId = !empty($techData['speciality_id']) ? (int)$techData['speciality_id'] : null;
$techName = $_SESSION['user_name'] ?? $_SESSION['name'] ?? $techData['technician_name'] ?? 'Teknisi';

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accept_service'])) {
    $serviceId = (int)($_POST['service_id'] ?? 0);

    $cek = $pdo->prepare("
        SELECT Service_ID, Technician_ID, Speciality_ID, Service_Status
        FROM \"Service\"
        WHERE Service_ID = ?
    ");
    $cek->execute([$serviceId]);
    $srv = $cek->fetch();

    if (!$srv) {
        $error = "Permintaan servis tidak ditemukan.";
    } elseif ($srv['service_status'] !== 'Menunggu Konfirmasi') {
        $error = "Permintaan servis ini sudah diproses atau tidak tersedia.";
    } elseif (!is_null($srv['technician_id']) && (int)$srv['technician_id'] !== $techId) {
        $error = "Permintaan servis ini sudah ditugaskan ke teknisi lain.";
    } elseif (!is_null($specialityId) && !is_null($srv['speciality_id']) && (int)$srv['speciality_id'] !== $specialityId) {
        $error = "Permintaan servis ini di luar bidang spesialisasi Anda.";
    } else {
        $upd = $pdo->prepare("
            UPDATE \"Service\"
            SET Technician_ID = ?, Service_Status = 'Sedang Diperiksa'
            WHERE Service_ID = ?
        ");
        $upd->execute([$techId, $serviceId]);
        $message = "Permintaan servis #" . $serviceId . " berhasil diterima. Silakan lakukan pemeriksaan dan input diagnosis.";
    }
}

$sql = "
    SELECT s.*,
           u.User_Name, u.User_Contact, u.User_Address,
           ua.UA_Type, ua.UA_Model,
           p.Product_Name, b.Brand_Name,
           sp.Speciality_Type,
           t.Technician_Name,
           d.Diagnose_ID, d.Diagnose_AprovStats,
           i.Invoice_ID, i.Invoice_Total, i.Invoice_Status
    FROM \"Service\" s
    JOIN User_Appliances ua ON s.UA_ID = ua.UA_ID
    JOIN Users u ON ua.User_ID = u.User_ID
    JOIN Product p ON ua.Product_ID = p.Product_ID
    JOIN Brand b ON ua.Brand_ID = b.Brand_ID
    LEFT JOIN Speciality sp ON s.Speciality_ID = sp.Speciality_ID
    LEFT JOIN Technician t ON s.Technician_ID = t.Technician_ID
    LEFT JOIN Diagnose d ON s.Service_ID = d.Service_ID
    LEFT JOIN Invoice i ON s.Service_ID = i.Service_ID
    WHERE (
        s.Technician_ID = :tech_id::int
        OR (
            s.Technician_ID IS NULL
            AND s.Service_Status = 'Menunggu Konfirmasi'
            AND (:spec_id::int IS NULL OR s.Speciality_ID = :spec_id::int OR s.Speciality_ID IS NULL)
        )
    )
    ORDER BY s.Service_ID DESC
";
$stmt = $pdo->prepare($sql);
$stmt->execute([
    ':tech_id' => $techId,
    ':spec_id' => $specialityId
]);
$services = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Technician - FixTrust</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <nav class="navbar">
        <div class="brand">FixTrust - Technician</div>
        <div class="nav-links">
            <a href="techdashboard.php" class="active">Dashboard</a>
            <a href="logout.php">Logout</a>
        </div>
    </nav>

    <div class="container">
        <div class="card">
            <h3>Halo, <?= htmlspecialchars($techName) ?></h3>
            <p style="color: var(--secondary);">Kelola permintaan servis sesuai spesialisasi Anda, catat hasil diagnosis, dan terbitkan invoice setelah perbaikan selesai.</p>
        </div>

        <?php if ($message !== ''): ?>
            <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>
        <?php if ($error !== ''): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header">
                <h3>Daftar Permintaan Servis</h3>
            </div>

            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Pelanggan</th>
                            <th>Perangkat & Keluhan</th>
                            <th>Spesialisasi</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($services)): ?>
                            <tr>
                                <td colspan="6" style="text-align:center;">Belum ada permintaan servis yang tersedia untuk spesialisasi Anda.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($services as $srv): ?>
                                <?php $isMine = (!is_null($srv['technician_id']) && (int)$srv['technician_id'] === $techId); ?>
                                <tr>
                                    <td>#<?= (int)$srv['service_id'] ?></td>
                                    <td>
                                        <strong><?= htmlspecialchars($srv['user_name']) ?></strong><br>
                                        <small><?= htmlspecialchars($srv['user_contact']) ?></small><br>
                                        <small style="color: var(--secondary);"><?= htmlspecialchars($srv['user_address']) ?></small>
                                    </td>
                                    <td>
                                        <strong><?= htmlspecialchars($srv['product_name'] . ' - ' . $srv['brand_name']) ?></strong><br>
                                        <small><?= htmlspecialchars($srv['ua_type'] . ' (' . $srv['ua_model'] . ')') ?></small><br>
                                        <small style="color: var(--secondary);">Keluhan: <?= htmlspecialchars($srv['service_problem']) ?></small>
                                    </td>
                                    <td><?= htmlspecialchars($srv['speciality_type'] ?? 'Umum') ?></td>
                                    <td>
                                        <span class="badge badge-info"><?= htmlspecialchars($srv['service_status']) ?></span>
                                        <?php if (!empty($srv['diagnose_aprovstats'])): ?>
                                            <br><span class="badge badge-warning" style="margin-top: 0.3rem;">Diagnosis: <?= htmlspecialchars($srv['diagnose_aprovstats']) ?></span>
                                        <?php endif; ?>
                                        <?php if (!empty($srv['invoice_id'])): ?>
                                            <br><span class="badge badge-secondary" style="margin-top: 0.3rem;">Invoice: <?= htmlspecialchars($srv['invoice_status']) ?> (<?= formatRupiah($srv['invoice_total']) ?>)</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($srv['service_status'] === 'Menunggu Konfirmasi' && is_null($srv['technician_id'])): ?>
                                            <form method="POST">
                                                <input type="hidden" name="service_id" value="<?= (int)$srv['service_id'] ?>">
                                                <button type="submit" name="accept_service" class="btn btn-primary btn-sm" onclick="return confirmAction('Terima permintaan servis ini?')">
                                                    Terima Servis
                                                </button>
                                            </form>
                                        <?php elseif ($isMine): ?>
                                            <div style="display: flex; flex-direction: column; gap: 0.4rem;">
                                                <?php if (in_array($srv['service_status'], ['Menunggu Konfirmasi', 'Sedang Diperiksa', 'Menunggu Persetujuan'])): ?>
                                                    <a href="techdiagnose.php?service_id=<?= (int)$srv['service_id'] ?>" class="btn btn-warning btn-sm">
                                                        <?= $srv['diagnose_id'] ? 'Edit Diagnosis' : 'Input Diagnosis' ?>
                                                    </a>
                                                <?php endif; ?>

                                                <?php if ($srv['diagnose_aprovstats'] === 'Approved' && in_array($srv['service_status'], ['Sedang Diperbaiki', 'Menunggu Pembayaran'])): ?>
                                                    <a href="techinvoice.php?service_id=<?= (int)$srv['service_id'] ?>" class="btn btn-success btn-sm">
                                                        <?= $srv['invoice_id'] ? 'Lihat / Edit Invoice' : 'Buat Invoice' ?>
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        <?php else: ?>
                                            <span style="color: var(--secondary);">-</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <script src="script.js"></script>
</body>
</html>
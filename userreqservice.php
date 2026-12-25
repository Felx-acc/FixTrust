
<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once 'database.php';
checkRole('user');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$userId = $_SESSION['user_id'] ?? $_SESSION['id'] ?? null;

if (!$userId) {
    header("Location: index.php");
    exit;
}

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $uaId = (int)($_POST['ua_id'] ?? 0);
    $specialityId = !empty($_POST['speciality_id'])
        ? (int)$_POST['speciality_id'] : null;
    $techId = !empty($_POST['technician_id'])
        ? (int)$_POST['technician_id'] : null;
    $problem = trim((string)($_POST['service_problem'] ?? ''));

    try {
        // Cek perangkat milik user
        $cekUa = $pdo->prepare("
            SELECT ua_id
            FROM user_appliances
            WHERE ua_id = ? AND user_id = ?
            LIMIT 1
        ");
        $cekUa->execute([$uaId, $userId]);

        $applianceValid = (bool)$cekUa->fetch();

        // Cek spesialisasi
        $specialityValid = false;

        if ($specialityId) {
            $cekSpeciality = $pdo->prepare("
                SELECT speciality_id
                FROM speciality
                WHERE speciality_id = ?
                LIMIT 1
            ");
            $cekSpeciality->execute([$specialityId]);
            $specialityValid = (bool)$cekSpeciality->fetch();
        }

        // Cek teknisi sesuai spesialisasi
        $technicianValid = true;

        if ($techId !== null) {
            $cekTechnician = $pdo->prepare("
                SELECT technician_id
                FROM technician
                WHERE technician_id = ?
                  AND speciality_id = ?
                  AND LOWER(COALESCE(technician_status, 'active')) = 'active'
                LIMIT 1
            ");

            $cekTechnician->execute([
                $techId,
                $specialityId
            ]);

            $technicianValid = (bool)$cekTechnician->fetch();
        }

        if ($applianceValid && $specialityValid &&
            $problem !== '' && $technicianValid) {

            $stmt = $pdo->prepare("
                INSERT INTO \"Service\" (
                    UA_ID,
                    Technician_ID,
                    Speciality_ID,
                    Service_Problem,
                    Service_Status
                )
                VALUES (?, ?, ?, ?, ?)
            ");

            $stmt->execute([
                $uaId,
                $techId,
                $specialityId,
                $problem,
                'Menunggu Konfirmasi'
            ]);

            $message = "Permintaan servis berhasil dikirim.";

        } elseif (!$applianceValid) {
            $error = "Perangkat tidak valid atau bukan milik akun Anda.";
        } elseif (!$specialityValid) {
            $error = "Pilih spesialisasi perbaikan yang valid.";
        } elseif ($problem === '') {
            $error = "Deskripsi permasalahan wajib diisi.";
        } else {
            $error = "Teknisi tidak sesuai dengan spesialisasi atau sudah tidak aktif.";
        }

    } catch (PDOException $e) {
        $error = "Gagal menyimpan permintaan servis: " . $e->getMessage();
    }
}


// Ambil perangkat milik user
$stmtUa = $pdo->prepare("
    SELECT ua.ua_id, p.product_name, b.brand_name,
           ua.ua_type, ua.ua_model
    FROM user_appliances ua
    JOIN product p ON ua.product_id = p.product_id
    JOIN brand b ON ua.brand_id = b.brand_id
    WHERE ua.user_id = ?
    ORDER BY ua.ua_id DESC
");

$stmtUa->execute([$userId]);
$appliances = $stmtUa->fetchAll(PDO::FETCH_ASSOC);


// Ambil spesialisasi
$specialities = $pdo->query("
    SELECT *
    FROM speciality
    ORDER BY speciality_type ASC
")->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Ajukan Servis - FixTrust</title>

    <link rel="stylesheet" href="style.css">
</head>

<body>

    <nav class="navbar">
        <div class="brand">FixTrust - User</div>

        <div class="nav-links">
            <a href="userdashboard.php">Dashboard</a>
            <a href="userappliances.php">Perangkat Saya</a>
            <a href="userreqservice.php" class="active">Ajukan Servis</a>
            <a href="logout.php">Logout</a>
        </div>
    </nav>

    <div class="container">

        <div class="card" style="max-width: 720px; margin: 0 auto;">

            <div class="card-header">
                <h3>Ajukan Permintaan Servis</h3>
            </div>

            <?php if ($message !== ''): ?>
                <div class="alert alert-success">
                    <?= htmlspecialchars($message) ?>
                    <a href="userdashboard.php">Lihat Status</a>
                </div>
            <?php endif; ?>

            <?php if ($error !== ''): ?>
                <div class="alert alert-danger">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <?php if (empty($appliances)): ?>

                <div class="alert alert-danger">
                    Belum ada perangkat.
                    Silakan <a href="userappliances.php">tambah perangkat</a> dulu.
                </div>

            <?php else: ?>

                <form method="POST" action="">

                    <div class="form-group">
                        <label>Pilih Perangkat</label>

                        <select name="ua_id" class="form-control" required>
                            <option value="">-- Pilih Perangkat --</option>

                            <?php foreach ($appliances as $app): ?>
                                <option value="<?= (int)$app['ua_id'] ?>">
                                    <?= htmlspecialchars(
                                        $app['product_name'] . ' - ' .
                                        $app['brand_name'] . ' (' .
                                        $app['ua_type'] . ' / ' .
                                        $app['ua_model'] . ')'
                                    ) ?>
                                </option>
                            <?php endforeach; ?>

                        </select>
                    </div>


                    <div class="form-group">
                        <label>Spesialisasi Perbaikan</label>

                        <select
                            name="speciality_id"
                            id="speciality_id"
                            class="form-control"
                            required
                        >
                            <option value="">-- Pilih Spesialisasi --</option>

                            <?php foreach ($specialities as $sp): ?>
                                <option value="<?= (int)$sp['speciality_id'] ?>">
                                    <?= htmlspecialchars($sp['speciality_type']) ?>
                                </option>
                            <?php endforeach; ?>

                        </select>
                    </div>


                    <div class="form-group">
                        <label>Pilih Teknisi (Opsional)</label>

                        <select
                            name="technician_id"
                            id="technician_id"
                            class="form-control"
                            disabled
                        >
                            <option value="">
                                -- Pilih Spesialisasi Terlebih Dahulu --
                            </option>
                        </select>

                        <small>
                            Daftar teknisi akan menyesuaikan spesialisasi yang dipilih.
                        </small>
                    </div>


                    <div class="form-group">
                        <label>Deskripsi Permasalahan</label>

                        <textarea
                            name="service_problem"
                            class="form-control"
                            rows="4"
                            required
                        ></textarea>
                    </div>


                    <button type="submit" class="btn btn-primary">
                        Kirim Permintaan
                    </button>

                </form>

            <?php endif; ?>

        </div>
    </div>


    <script>
    document.addEventListener('DOMContentLoaded', function () {

        const specialitySelect = document.getElementById('speciality_id');
        const technicianSelect = document.getElementById('technician_id');

        if (!specialitySelect || !technicianSelect) {
            return;
        }

        specialitySelect.addEventListener('change', function () {

            const specialityId = this.value;

            technicianSelect.innerHTML = '';
            technicianSelect.disabled = true;

            if (!specialityId) {
                technicianSelect.innerHTML =
                    '<option value="">-- Pilih Spesialisasi Terlebih Dahulu --</option>';
                return;
            }

            technicianSelect.innerHTML =
                '<option value="">Memuat teknisi...</option>';

            fetch('get_technicians.php?speciality_id=' + encodeURIComponent(specialityId))

                .then(function (response) {
                    if (!response.ok) {
                        throw new Error('Gagal mengambil data teknisi.');
                    }

                    return response.json();
                })

                .then(function (data) {

                    technicianSelect.innerHTML =
                        '<option value="">-- Otomatis / Sesuai Spesialisasi --</option>';

                    if (!Array.isArray(data) || data.length === 0) {
                        technicianSelect.innerHTML =
                            '<option value="">Belum ada teknisi untuk spesialisasi ini</option>';
                        return;
                    }

                    data.forEach(function (technician) {

                        const option = document.createElement('option');

                        option.value = technician.technician_id;
                        option.textContent = technician.technician_name;

                        technicianSelect.appendChild(option);

                    });

                    technicianSelect.disabled = false;

                })

                .catch(function (error) {

                    technicianSelect.innerHTML =
                        '<option value="">Gagal memuat teknisi</option>';

                    console.error(error);

                });

        });

    });
    </script>

</body>
</html>

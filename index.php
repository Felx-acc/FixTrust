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

if (!empty($_SESSION['role'])) {
    if ($_SESSION['role'] === 'user') {
        header("Location: userdashboard.php");
        exit;
    } elseif ($_SESSION['role'] === 'technician') {
        header("Location: techdashboard.php");
        exit;
    }
}

$error = '';
$email_val = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $email_val = $email;

    if ($email === '' || $password === '') {
        $error = "Email dan password wajib diisi.";
    } else {
        try {
            // 1. Cek di tabel users
            $stmtUser = $pdo->prepare("
                SELECT *
                FROM users
                WHERE LOWER(TRIM(user_email)) = LOWER(?)
                LIMIT 1
            ");
            $stmtUser->execute([$email]);
            $user = $stmtUser->fetch(PDO::FETCH_ASSOC);

            $userValid = false;
            if ($user) {
                $storedUserPass = trim((string)($user['user_password'] ?? $user['User_Password'] ?? ''));
                if ($storedUserPass !== '' && (password_verify($password, $storedUserPass) || hash_equals($storedUserPass, $password))) {
                    $userValid = true;
                }
            }

            if ($userValid) {
                $userId = $user['user_id'] ?? $user['User_ID'] ?? null;
                $userName = $user['user_name'] ?? $user['User_Name'] ?? 'User';
                $userEmail = $user['user_email'] ?? $user['User_Email'] ?? $email;

                session_regenerate_id(true);
                $_SESSION['role'] = 'user';
                $_SESSION['id'] = $userId;
                $_SESSION['user_id'] = $userId;
                $_SESSION['user_name'] = $userName;
                $_SESSION['name'] = $userName;
                $_SESSION['user_email'] = $userEmail;

                header("Location: userdashboard.php");
                exit;
            }

            $stmtTech = $pdo->prepare("
                SELECT *
                FROM technician
                WHERE LOWER(TRIM(technician_email)) = LOWER(?)
                LIMIT 1
            ");
            $stmtTech->execute([$email]);
            $tech = $stmtTech->fetch(PDO::FETCH_ASSOC);

            $techValid = false;
            if ($tech) {
                $storedTechPass = trim((string)($tech['technician_password'] ?? $tech['Technician_Password'] ?? ''));
                if ($storedTechPass !== '' && (password_verify($password, $storedTechPass) || hash_equals($storedTechPass, $password))) {
                    $techValid = true;
                }
            }

            if ($techValid) {
                $techStatus = strtolower(trim((string)($tech['technician_status'] ?? $tech['Technician_Status'] ?? 'active')));
                if ($techStatus !== '' && $techStatus !== 'active') {
                    $error = "Akun teknisi sedang tidak aktif.";
                } else {
                    $techId = $tech['technician_id'] ?? $tech['Technician_ID'] ?? null;
                    $techName = $tech['technician_name'] ?? $tech['Technician_Name'] ?? 'Teknisi';
                    $techEmail = $tech['technician_email'] ?? $tech['Technician_Email'] ?? $email;
                    $specId = $tech['speciality_id'] ?? $tech['Speciality_ID'] ?? null;

                    session_regenerate_id(true);
                    $_SESSION['role'] = 'technician';
                    $_SESSION['id'] = $techId;
                    $_SESSION['tech_id'] = $techId;
                    $_SESSION['technician_id'] = $techId;
                    $_SESSION['speciality_id'] = $specId;
                    $_SESSION['user_name'] = $techName;
                    $_SESSION['name'] = $techName;
                    $_SESSION['user_email'] = $techEmail;

                    header("Location: techdashboard.php");
                    exit;
                }
            } elseif (!$userValid) {
                if ($tech) {
                    $error = "Password teknisi tidak cocok dengan data di database.";
                } elseif (!$user) {
                    $error = "Email atau password salah.";
                } else {
                    $error = "Email atau password salah.";
                }
            }
        } catch (PDOException $e) {
            $error = "Terjadi kesalahan koneksi/database: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - FixTrust</title>
    <style>
        * { box-sizing: border-box; font-family: Arial, sans-serif; }
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f1f5f9;
            padding: 20px;
        }
        .card {
            width: 100%;
            max-width: 400px;
            background: #ffffff;
            padding: 28px;
            border-radius: 12px;
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.08);
            position: relative;
            z-index: 1;
        }
        h1 {
            margin: 0 0 6px;
            font-size: 24px;
            color: #1d4ed8;
            text-align: center;
        }
        .subtitle {
            margin: 0 0 22px;
            font-size: 14px;
            color: #64748b;
            text-align: center;
        }
        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fca5a5;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 16px;
            font-size: 14px;
        }
        .form-group {
            margin-bottom: 16px;
        }
        label {
            display: block;
            margin-bottom: 6px;
            font-size: 14px;
            font-weight: bold;
            color: #334155;
        }
        input[type="email"],
        input[type="password"] {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-size: 14px;
            background: #ffffff;
            color: #0f172a;
        }
        input:focus {
            outline: none;
            border-color: #2563eb;
        }
        button[type="submit"] {
            width: 100%;
            padding: 11px;
            background: #2563eb;
            color: #ffffff;
            border: none;
            border-radius: 8px;
            font-size: 15px;
            font-weight: bold;
            cursor: pointer;
        }
        button[type="submit"]:hover {
            background: #1d4ed8;
        }
        .footer-link {
            margin-top: 18px;
            text-align: center;
            font-size: 14px;
            color: #475569;
        }
        .footer-link a {
            color: #2563eb;
            text-decoration: none;
            font-weight: bold;
        }
        .footer-link a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="card">
        <h1>FixTrust</h1>
        <p class="subtitle">Masuk ke akun User atau Teknisi</p>

        <?php if ($error !== ''): ?>
            <div class="alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="" autocomplete="on">
            <div class="form-group">
                <label for="email">Email</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    value="<?= htmlspecialchars($email_val) ?>"
                    required
                    autocomplete="email"
                    placeholder="contoh: budi.tech@fixtrust.local"
                >
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    required
                    autocomplete="current-password"
                    placeholder="Masukkan password"
                >
            </div>

            <button type="submit">Login</button>
        </form>

        <div class="footer-link">
            Belum punya akun User? <a href="register.php">Daftar di sini</a>
        </div>
    </div>
</body>
</html>
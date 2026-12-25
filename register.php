<?php
require_once 'database.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $contact = trim($_POST['contact']);
    $address = trim($_POST['address']);

    try {
        $stmt = $pdo->prepare("INSERT INTO Users (User_Email, User_Name, User_Password, User_Contact, User_Address) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$email, $name, $password, $contact, $address]);
        $success = "Registrasi berhasil! Silakan login.";
    } catch (PDOException $e) {
        if ($e->getCode() == 23505) {
            $error = "Email sudah terdaftar.";
        } else {
            $error = "Terjadi kesalahan: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrasi User - FixTrust</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="auth-wrapper" style="margin-top: 2rem;">
        <div class="card">
            <h2 style="text-align:center; color: var(--primary); margin-bottom: 1rem;">Daftar Akun FixTrust</h2>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="alert alert-success"><?= htmlspecialchars($success) ?> <a href="index.php">Login Sekarang</a></div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label>Nama Lengkap</label>
                    <input type="text" name="name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Nomor Telepon</label>
                    <input type="text" name="contact" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Alamat</label>
                    <textarea name="address" class="form-control" rows="3" required></textarea>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Daftar Akun</button>
            </form>

            <p style="text-align:center; margin-top: 1.2rem; font-size: 0.9rem;">
                Sudah punya akun? <a href="index.php" style="color: var(--primary); font-weight: 600;">Login di sini</a>
            </p>
        </div>
    </div>
</body>
</html>
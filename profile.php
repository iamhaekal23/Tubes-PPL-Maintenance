<?php
require 'functions.php';
requireLogin();

$username = $_SESSION['username'] ?? '';

$rows = queryPrepared("SELECT * FROM user WHERE username = ?", 's', [$username]);
$user = $rows[0] ?? ['email' => ''];
$halamanKembali = (($_SESSION['role'] ?? '') === 'admin') ? 'admin.php' : 'index.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile</title>
    <!-- css -->
    <link rel="stylesheet" href="css/profile.css">
</head>
<body>
    <div class="card">
        <h1>Selamat Datang</h1>
        <img src="assets/img/login.png" alt="" class="img">
        <h2 class="username"><?= e($username); ?></h2>
        <p class="username"><?= e($user['email']); ?></p>
        <div class="button">
            <a href="<?= e($halamanKembali); ?>" class="profile-btn">Kembali ke Halaman</a>
            <a href="logout.php" class="profile-btn">Logout</a>
        </div>
    </div>
</body>
</html>

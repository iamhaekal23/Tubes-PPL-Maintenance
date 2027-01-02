<?php
// Pastikan session PHP aktif tanpa memicu notice
function ensureSessionStarted() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

// Guard: wajib sudah login (menghilangkan duplikasi cek sesi)
function requireLogin() {
    ensureSessionStarted();
    if (!isset($_SESSION['login'])) {
        header("Location: login.php");
        exit();
    }
}

// Guard: wajib login dengan role admin
function requireAdmin() {
    requireLogin();
    if (!isset($_SESSION['username']) || ($_SESSION['role'] ?? '') !== 'admin') {
        header("Location: login.php");
        exit();
    }
}

// Guard AJAX: wajib login dengan role admin (respons HTTP 403)
function requireAdminAjax() {
    ensureSessionStarted();
    if (!isset($_SESSION['login']) || ($_SESSION['role'] ?? '') !== 'admin') {
        http_response_code(403);
        exit('Akses ditolak.');
    }
}

// Registrasi pengguna baru
function register($data) {
    global $koneksi;

    $username = strtolower(trim(stripslashes($data['username'] ?? '')));
    $email = trim($data['email'] ?? '');
    $password = $data['password'] ?? '';
    $password2 = $data['password2'] ?? '';

    if ($username === '' || $email === '' || $password === '' || $password2 === '') {
        echo "<script>alert('Semua field registrasi wajib diisi!');</script>";
        return false;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo "<script>alert('Format email tidak valid!');</script>";
        return false;
    }

    if (strlen($password) < 6) {
        echo "<script>alert('Password minimal 6 karakter!');</script>";
        return false;
    }

    $existingUser = queryPrepared("SELECT username FROM user WHERE username = ?", 's', [$username]);
    if (!empty($existingUser)) {
        echo "<script>alert('Username sudah terdaftar!');</script>";
        return false;
    }

    $existingEmail = queryPrepared("SELECT email FROM user WHERE email = ?", 's', [$email]);
    if (!empty($existingEmail)) {
        echo "<script>alert('Email sudah terdaftar!');</script>";
        return false;
    }

    if ($password !== $password2) {
        echo "<script>alert('Konfirmasi password tidak sesuai!');</script>";
        return false;
    }

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    $stmt = mysqli_prepare($koneksi, "INSERT INTO user (username, email, password, role) VALUES (?, ?, ?, 'user')");
    if (!$stmt) {
        error_log('Prepare failed (register): ' . mysqli_error($koneksi));
        return 0;
    }

    mysqli_stmt_bind_param($stmt, 'sss', $username, $email, $passwordHash);
    $ok = mysqli_stmt_execute($stmt);
    $affected = $ok ? mysqli_stmt_affected_rows($stmt) : 0;
    mysqli_stmt_close($stmt);

    return $affected;
}

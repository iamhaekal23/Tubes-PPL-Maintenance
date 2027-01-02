<?php
session_start();
require 'functions.php';

// cek cookie (Prepared Statement + fix kolom id_user & kelengkapan sesi)
if (isset($_COOKIE['id']) && isset($_COOKIE['key'])) {
    $id = filter_var($_COOKIE['id'], FILTER_VALIDATE_INT);
    $key = $_COOKIE['key'];

    if ($id && $id > 0) {
        $rows = queryPrepared("SELECT id_user, username, role FROM user WHERE id_user = ?", 'i', [$id]);
        $row = $rows[0] ?? null;

        // cek cookie dan username
        if ($row && hash_equals(hash('sha224', $row['username']), $key)) {
            session_regenerate_id(true);
            $_SESSION['login'] = true;
            $_SESSION['username'] = $row['username'];
            $_SESSION['role'] = $row['role'];
        }
    }
}

if (isset($_SESSION['login'])) {
    if (($_SESSION['role'] ?? '') === 'admin') {
        header("Location: admin.php");
    } else {
        header("Location: index.php");
    }
    exit;
}

if (isset($_POST['login'])) {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $rows = queryPrepared("SELECT * FROM user WHERE username = ?", 's', [$username]);

    // cek username
    if (count($rows) === 1) {
        // cek password
        $row = $rows[0];
        if (password_verify($password, $row['password'])) {
            // regenerasi session ID untuk mencegah session fixation
            session_regenerate_id(true);

            // set session
            $_SESSION['login'] = true;
            $_SESSION['username'] = $row['username'];
            $_SESSION['role'] = $row['role'];

            // cek remember me
            if (isset($_POST['remember'])) {
                $cookieOpts = [
                    'expires' => time() + 3600,
                    'path' => '/',
                    'httponly' => true,
                    'samesite' => 'Lax',
                ];
                setcookie('id', (string)$row['id_user'], $cookieOpts);
                setcookie('key', hash('sha224', $row['username']), $cookieOpts);
            }

            if ($row['role'] === 'admin') {
                header('Location: admin.php');
            } else {
                header('Location: index.php');
            }
            exit();
        }
    }
    $error = true;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <!-- css -->
    <link rel="stylesheet" href="css/loginn.css">
</head>
<body>
    <div class="login-box">
        <div class="login-header">
            <header>Login</header>
        </div>
        <?php if(isset($error)) : ?>
            <p style="color: red;">Username/Password salah!</p>
        <?php endif; ?>
        <form action="" method="POST">
            <div class="input-box">
                <input name="username" type="text" class="input-field" placeholder="Username" autocomplete="off" required>
            </div>
            <div class="input-box">
                <input name="password" type="password" class="input-field" placeholder="Password" autocomplete="off" required>
            </div>
            <div class="cookie">
                <section>
                    <input type="checkbox" id="check" name="remember">
                    <label for="check">Remember me</label>
                </section>
                <section>
                    <a href="#">Forgot password</a>
                </section>
            </div>
            <div class="input-submit">
                <button class="submit-btn" id="submit" name="login">Login</button>
            </div>
            <div class="regist">
                <p>Don't have account? <a href="register.php">Register</a></p>
            </div>
        </form>
    </div>
</body>
</html>

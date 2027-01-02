<?php
session_start();
$_SESSION = [];
session_unset();
session_destroy();

$cookieOpts = [
    'expires' => time() - 3600,
    'path' => '/',
    'httponly' => true,
    'samesite' => 'Lax',
];
setcookie('id', '', $cookieOpts);
setcookie('key', '', $cookieOpts);

header("Location: login.php");
exit;
?>

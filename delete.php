<?php
session_start();

if( !isset($_SESSION['login']) ) {
    header("Location: login.php");
    exit();
}

if( !isset($_SESSION['username']) || $_SESSION['role'] !='admin' ) {
    header("Location: login.php");
    exit();
}

require 'functions.php';

// validasi id dari url agar berupa bilangan bulat positif
$id_musik = filter_input(INPUT_GET, 'id_musik', FILTER_VALIDATE_INT);
if (!$id_musik || $id_musik <= 0) {
    header("Location: admin.php");
    exit;
}

if(delete($id_musik) > 0) {
    echo "<script>
    alert('data berhasil dihapus');
    document.location.href = 'index.php';
    </script>";
} else {
    echo "data gagal dihapus";
}
?>

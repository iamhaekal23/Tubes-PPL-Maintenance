<?php
session_start();

if (!isset($_SESSION['login'])) {
    header("Location: login.php");
    exit();
}

if (!isset($_SESSION['username']) || ($_SESSION['role'] ?? '') !== 'admin') {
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

// query musik_news berdasarkan id (Prepared Statement)
$rows = queryPrepared("SELECT * FROM musik_news WHERE id_musik = ?", 'i', [$id_musik]);
if (empty($rows)) {
    header("Location: admin.php");
    exit;
}
$musik = $rows[0];

// cek apakah tombol Update sudah ditekan
if (isset($_POST['ubah'])) {
    $hasil = ubah($_POST);
    if ($hasil > 0) {
        echo "<script>
        alert('Data berhasil diupdate');
        document.location.href = 'admin.php';
        </script>";
        exit;
    } elseif ($hasil === 0) {
        echo "<script>
        alert('Tidak ada perubahan data');
        document.location.href = 'admin.php';
        </script>";
        exit;
    } else {
        echo "<script>
        alert('Data gagal diupdate');
        document.location.href = 'ubah.php?id_musik=" . (int)$id_musik . "';
        </script>";
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Data</title>
    <!-- css -->
    <link rel="stylesheet" href="css/ubah.css">
</head>
<body>
    <div class="card">
        <form action="" method="POST" enctype="multipart/form-data">
        <h1>Update Data Berita</h1>
        <input type="hidden" name="id_musik" value="<?= (int)$musik['id_musik']; ?>">
        <input type="hidden" name="gambarLama" value="<?= e($musik['gambar']); ?>">
            <div>
                <div class="input-box">
                    <input type="text" name="judul_news" placeholder="judul" value="<?= e($musik['judul_news']); ?>" required>
                </div>
                <div class="input-box">
                    <input type="text" name="jurnalis" placeholder="jurnalis" value="<?= e($musik['jurnalis']); ?>" required>
                </div>
                <div class="input-box">
                    <input type="text" name="hari_tanggal" placeholder="hari&tanggal" value="<?= e($musik['hari_tanggal']); ?>" required>
                </div>
                <div class="input-box">
                    <input type="text" name="konten_news" placeholder="konten" value="<?= e($musik['konten_news']); ?>" required>
                </div>
                <div class="input-box">
                    <input type="file" name="gambar" accept="image/jpeg,image/png">
                </div>
                <div class="button">
                    <button class="btn" id="ubah" name="ubah">Update</button>
                </div>
            </div>
        </form>
    </div>
</body>
</html>

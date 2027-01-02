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

// cek apakah tombol Upload sudah ditekan
if (isset($_POST['submit'])) {
    if (insert($_POST) > 0) {
        echo "<script>
        alert('Data berhasil ditambahkan');
        document.location.href = 'admin.php';
        </script>";
    } else {
        echo "<script>
        alert('Data gagal ditambahkan');
        document.location.href = 'tambahData.php';
        </script>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Data</title>
    <!-- css -->
    <link rel="stylesheet" href="css/tambahData.css">
</head>
<body>
    <div class="card">
        <form action="" method="POST" enctype="multipart/form-data">
        <h1>Tambah Data Berita</h1>
            <div>
                <div class="input-box">
                    <input type="text" name="judul_news" placeholder="judul" required>
                </div>
                <div class="input-box">
                    <input type="text" name="jurnalis" placeholder="jurnalis" required>
                </div>
                <div class="input-box">
                    <input type="text" name="hari_tanggal" placeholder="hari&tanggal" required>
                </div>
                <div class="input-box">
                    <input type="text" name="konten_news" placeholder="konten" required>
                </div>
                <div class="input-box">
                    <input type="file" name="gambar" accept="image/jpeg,image/png" required>
                </div>
                <div class="input-box">
                    <label for="genre">Pilih Genre</label>
                    <select id="genre" name="id_penyanyi" required>
                        <option value="">--- Pilih Genre ---</option>
                        <?php
                        $daftarGenre = query("SELECT id_penyanyi, genre FROM penyanyi");
                        foreach ($daftarGenre as $data) {
                            echo '<option value="' . (int)$data['id_penyanyi'] . '">' . e($data['genre']) . '</option>';
                        }
                        ?>
                    </select>
                </div>
                <div class="button">
                    <button class="btn" id="submit" name="submit">Upload</button>
                </div>
            </div>
        </form>
    </div>
</body>
</html>

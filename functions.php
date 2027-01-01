<?php
// koneksi ke database (MR-02 Adaptive: eksternalisasi konfigurasi)
require_once __DIR__ . '/config/database.php';

// query umum (tanpa input user)
function query($query) {
    global $koneksi;
    $result = mysqli_query($koneksi, $query);
    if (!$result) {
        error_log('Query failed: ' . mysqli_error($koneksi));
        return [];
    }
    $rows = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $rows[] = $row;
    }
    return $rows;
}

// helper query aman dengan Prepared Statements (MR-01A Corrective)
function queryPrepared($sql, $types = '', $params = []) {
    global $koneksi;
    $stmt = mysqli_prepare($koneksi, $sql);
    if (!$stmt) {
        error_log('Prepare failed: ' . mysqli_error($koneksi));
        return [];
    }

    if ($types !== '' && !empty($params)) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }

    if (!mysqli_stmt_execute($stmt)) {
        error_log('Execute failed: ' . mysqli_stmt_error($stmt));
        mysqli_stmt_close($stmt);
        return [];
    }

    $result = mysqli_stmt_get_result($stmt);
    $rows = $result ? mysqli_fetch_all($result, MYSQLI_ASSOC) : [];
    mysqli_stmt_close($stmt);

    return $rows;
}

// cari (Prepared Statement + JOIN penyanyi untuk kolom genre)
function cari($keyword) {
    $like = '%' . $keyword . '%';
    $sql = "SELECT musik_news.*, penyanyi.genre
            FROM musik_news
            INNER JOIN penyanyi ON musik_news.id_penyanyi = penyanyi.id_penyanyi
            WHERE musik_news.judul_news LIKE ?";
    return queryPrepared($sql, 's', [$like]);
}

// upload
function upload() {
    $nama_file = $_FILES['gambar']['name'];
    $tipe_file = $_FILES['gambar']['type'];
    $ukuran_file = $_FILES['gambar']['size'];
    $error = $_FILES['gambar']['error'];
    $tmp_file = $_FILES['gambar']['tmp_name'];

    // ketika tidak ada gambar yang dipilih
    if($error == 4) {
        echo "<script>
                alert('Pilih gambar terlebih dahulu!');
            </script>";
        return false;
    }

    // cek ekstensi file
    $daftar_gambar = ['jpg', 'jpeg', 'png'];
    $ekstensi_file = explode('.', $nama_file);
    $ekstensi_file = strtolower(end($ekstensi_file));
    if(!in_array($ekstensi_file, $daftar_gambar)) {
        echo "<script>
                alert('yang anda pilih bukan gambar!');
            </script>";
        return false;
    }

    // cek type file
    if($tipe_file != 'image/jpeg' && $tipe_file != 'image/png') {
        echo "<script>
                alert('yang anda pilih bukan gambar!');
            </script>";
        return false;
    }

    // ukuran file
    // maksimal 10MB = 500000
    if($ukuran_file > 5000000) {
        echo "<script>
                alert('Ukuran gambar terlalu besar!');
            </script>";
        return false;
    }

    // lolos pengecekan siap upload
    // siap upload file
    // generate nama file baru
    $nama_file_baru = uniqid();
    $nama_file_baru .= '.';
    $nama_file_baru .= $ekstensi_file;
    move_uploaded_file($tmp_file, 'img/' . $nama_file_baru);

    return $nama_file_baru;
}

// Insert (Prepared Statement)
function insert($data) {
    global $koneksi;

    $judul_news = $data['judul_news'];
    $jurnalis = $data['jurnalis'];
    $hari_tanggal = $data['hari_tanggal'];
    $konten_news = $data['konten_news'];
    $id_penyanyi = (int)$data['id_penyanyi'];

    // upload gambar
    $gambar = upload();
    if(!$gambar) {
        return false;
    }

    $sql = "INSERT INTO musik_news (judul_news, jurnalis, hari_tanggal, konten_news, gambar, id_penyanyi)
            VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = mysqli_prepare($koneksi, $sql);
    if (!$stmt) {
        error_log('Prepare failed (insert): ' . mysqli_error($koneksi));
        return 0;
    }

    mysqli_stmt_bind_param($stmt, 'sssssi', $judul_news, $jurnalis, $hari_tanggal, $konten_news, $gambar, $id_penyanyi);
    mysqli_stmt_execute($stmt);
    $affected = mysqli_stmt_affected_rows($stmt);
    mysqli_stmt_close($stmt);

    return $affected;
}

// update (Prepared Statement)
function ubah($data) {
    global $koneksi;

    $id_musik = (int)$data['id_musik'];
    $judul_news = $data['judul_news'];
    $jurnalis = $data['jurnalis'];
    $hari_tanggal = $data['hari_tanggal'];
    $konten_news = $data['konten_news'];
    $gambarLama = $data['gambarLama'];

    // cek apakah gambar baru atau lama
    if($_FILES['gambar']['error'] === 4) {
        $gambar = $gambarLama;
    } else {
        $gambar = upload();
    }

    $sql = "UPDATE musik_news SET
                judul_news = ?,
                jurnalis = ?,
                hari_tanggal = ?,
                konten_news = ?,
                gambar = ?
            WHERE id_musik = ?";
    $stmt = mysqli_prepare($koneksi, $sql);
    if (!$stmt) {
        error_log('Prepare failed (ubah): ' . mysqli_error($koneksi));
        return 0;
    }

    mysqli_stmt_bind_param($stmt, 'sssssi', $judul_news, $jurnalis, $hari_tanggal, $konten_news, $gambar, $id_musik);
    mysqli_stmt_execute($stmt);
    $affected = mysqli_stmt_affected_rows($stmt);
    mysqli_stmt_close($stmt);

    return $affected;
}

// delete (Prepared Statement tanpa or die)
function delete($id_musik) {
    global $koneksi;

    $id_musik = (int)$id_musik;
    if ($id_musik <= 0) {
        return 0;
    }

    $stmt = mysqli_prepare($koneksi, "DELETE FROM musik_news WHERE id_musik = ?");
    if (!$stmt) {
        error_log('Prepare failed (delete): ' . mysqli_error($koneksi));
        return 0;
    }

    mysqli_stmt_bind_param($stmt, 'i', $id_musik);
    mysqli_stmt_execute($stmt);
    $affected = mysqli_stmt_affected_rows($stmt);
    mysqli_stmt_close($stmt);

    return $affected;
}

// registrasi (Prepared Statement + tanpa mysqli_real_escape_string pada password)
function register($data) {
    global $koneksi;

    $username = strtolower(stripslashes($data['username']));
    $email = $data['email'];
    $password = $data['password'];
    $password2 = $data['password2'];

    // cek username sudah ada atau belum
    $existing = queryPrepared("SELECT username FROM user WHERE username = ?", 's', [$username]);

    if (!empty($existing)) {
        echo "<script>
                alert('username sudah terdaftar');
            </script>";
        return false;
    }

    // cek konfirmasi password
    if($password !== $password2) {
        echo "<scirpt>
                alert('konfirmasi password tidak sesuai!');
            </scirpt>";
        return false;
    }

    // enkripsi password
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    // tambahkan user baru ke database
    $stmt = mysqli_prepare($koneksi, "INSERT INTO user (username, email, password, role) VALUES (?, ?, ?, 'user')");
    if (!$stmt) {
        error_log('Prepare failed (register): ' . mysqli_error($koneksi));
        return 0;
    }

    mysqli_stmt_bind_param($stmt, 'sss', $username, $email, $passwordHash);
    mysqli_stmt_execute($stmt);
    $affected = mysqli_stmt_affected_rows($stmt);
    mysqli_stmt_close($stmt);

    return $affected;
}
?>

<?php
// koneksi ke database (MR-02 Adaptive: eksternalisasi konfigurasi)
require_once __DIR__ . '/config/database.php';

// helper sanitasi output HTML untuk mencegah XSS (MR-01B Corrective)
function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// helper hapus file gambar fisik secara aman di folder img/ (MR-01B Corrective)
function hapusGambar($namaFile) {
    $namaFile = basename((string)$namaFile);
    if ($namaFile === '') {
        return;
    }
    $path = __DIR__ . '/img/' . $namaFile;
    if (is_file($path)) {
        @unlink($path);
    }
}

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
    $like = '%' . trim((string)$keyword) . '%';
    $sql = "SELECT musik_news.*, penyanyi.genre
            FROM musik_news
            INNER JOIN penyanyi ON musik_news.id_penyanyi = penyanyi.id_penyanyi
            WHERE musik_news.judul_news LIKE ?";
    return queryPrepared($sql, 's', [$like]);
}

// upload gambar dengan validasi ekstensi, MIME asli, ukuran, dan status pemindahan file (MR-01B)
function upload() {
    if (!isset($_FILES['gambar'])) {
        echo "<script>alert('Pilih gambar terlebih dahulu!');</script>";
        return false;
    }

    $nama_file = $_FILES['gambar']['name'];
    $ukuran_file = $_FILES['gambar']['size'];
    $error = $_FILES['gambar']['error'];
    $tmp_file = $_FILES['gambar']['tmp_name'];

    // ketika tidak ada gambar yang dipilih
    if ($error === UPLOAD_ERR_NO_FILE) {
        echo "<script>alert('Pilih gambar terlebih dahulu!');</script>";
        return false;
    }

    if ($error !== UPLOAD_ERR_OK) {
        echo "<script>alert('Terjadi kesalahan saat mengunggah gambar!');</script>";
        return false;
    }

    // cek ekstensi file
    $daftar_gambar = ['jpg', 'jpeg', 'png'];
    $ekstensi_file = strtolower(pathinfo($nama_file, PATHINFO_EXTENSION));
    if (!in_array($ekstensi_file, $daftar_gambar, true)) {
        echo "<script>alert('Yang anda pilih bukan gambar (JPG/JPEG/PNG)!');</script>";
        return false;
    }

    // cek MIME type asli dari isi file (bukan hanya header browser)
    $mime = '';
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo) {
            $mime = finfo_file($finfo, $tmp_file);
            finfo_close($finfo);
        }
    }
    if ($mime === '') {
        $imageInfo = @getimagesize($tmp_file);
        $mime = $imageInfo['mime'] ?? '';
    }
    if (!in_array($mime, ['image/jpeg', 'image/png'], true)) {
        echo "<script>alert('Tipe konten file bukan gambar JPG/PNG yang valid!');</script>";
        return false;
    }

    // ukuran file maksimal 5MB (5.000.000 byte)
    if ($ukuran_file > 5000000) {
        echo "<script>alert('Ukuran gambar terlalu besar (maksimal 5MB)!');</script>";
        return false;
    }

    // generate nama file baru dan pindahkan ke folder img/
    $nama_file_baru = uniqid('img_', true) . '.' . $ekstensi_file;
    $tujuan = __DIR__ . '/img/' . $nama_file_baru;
    if (!move_uploaded_file($tmp_file, $tujuan)) {
        echo "<script>alert('Gagal menyimpan file gambar!');</script>";
        return false;
    }

    return $nama_file_baru;
}

// Insert (Prepared Statement + Validasi input)
function insert($data) {
    global $koneksi;

    $judul_news = trim($data['judul_news'] ?? '');
    $jurnalis = trim($data['jurnalis'] ?? '');
    $hari_tanggal = trim($data['hari_tanggal'] ?? '');
    $konten_news = trim($data['konten_news'] ?? '');
    $id_penyanyi = filter_var($data['id_penyanyi'] ?? 0, FILTER_VALIDATE_INT);

    if ($judul_news === '' || $jurnalis === '' || $hari_tanggal === '' || $konten_news === '') {
        echo "<script>alert('Semua kolom berita wajib diisi!');</script>";
        return false;
    }

    if (!$id_penyanyi || $id_penyanyi <= 0) {
        echo "<script>alert('Pilih genre terlebih dahulu!');</script>";
        return false;
    }

    $cekGenre = queryPrepared("SELECT id_penyanyi FROM penyanyi WHERE id_penyanyi = ?", 'i', [$id_penyanyi]);
    if (empty($cekGenre)) {
        echo "<script>alert('Genre yang dipilih tidak valid!');</script>";
        return false;
    }

    // upload gambar
    $gambar = upload();
    if (!$gambar) {
        return false;
    }

    $sql = "INSERT INTO musik_news (judul_news, jurnalis, hari_tanggal, konten_news, gambar, id_penyanyi)
            VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = mysqli_prepare($koneksi, $sql);
    if (!$stmt) {
        error_log('Prepare failed (insert): ' . mysqli_error($koneksi));
        hapusGambar($gambar);
        return 0;
    }

    mysqli_stmt_bind_param($stmt, 'sssssi', $judul_news, $jurnalis, $hari_tanggal, $konten_news, $gambar, $id_penyanyi);
    $ok = mysqli_stmt_execute($stmt);
    $affected = $ok ? mysqli_stmt_affected_rows($stmt) : 0;
    mysqli_stmt_close($stmt);

    if (!$ok || $affected <= 0) {
        hapusGambar($gambar);
    }

    return $affected;
}

// update (Prepared Statement + pencegahan hapus gambar saat upload gagal + cleanup gambar lama)
function ubah($data) {
    global $koneksi;

    $id_musik = filter_var($data['id_musik'] ?? 0, FILTER_VALIDATE_INT);
    $judul_news = trim($data['judul_news'] ?? '');
    $jurnalis = trim($data['jurnalis'] ?? '');
    $hari_tanggal = trim($data['hari_tanggal'] ?? '');
    $konten_news = trim($data['konten_news'] ?? '');
    $gambarLama = basename((string)($data['gambarLama'] ?? ''));

    if (!$id_musik || $id_musik <= 0 || $judul_news === '' || $jurnalis === '' || $hari_tanggal === '' || $konten_news === '') {
        echo "<script>alert('Data berita tidak lengkap!');</script>";
        return false;
    }

    // cek apakah user memilih gambar baru
    $gantiGambar = isset($_FILES['gambar']) && $_FILES['gambar']['error'] !== UPLOAD_ERR_NO_FILE;
    if (!$gantiGambar) {
        $gambar = $gambarLama;
    } else {
        $gambar = upload();
        if (!$gambar) {
            return false;
        }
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
        if ($gantiGambar) {
            hapusGambar($gambar);
        }
        return 0;
    }

    mysqli_stmt_bind_param($stmt, 'sssssi', $judul_news, $jurnalis, $hari_tanggal, $konten_news, $gambar, $id_musik);
    $ok = mysqli_stmt_execute($stmt);
    $affected = $ok ? mysqli_stmt_affected_rows($stmt) : -1;
    mysqli_stmt_close($stmt);

    if ($ok && $gantiGambar && $gambarLama !== '' && $gambarLama !== $gambar) {
        hapusGambar($gambarLama);
    } elseif (!$ok && $gantiGambar) {
        hapusGambar($gambar);
    }

    return $affected;
}

// delete (Prepared Statement + hapus file gambar terkait agar tidak jadi orphan file)
function delete($id_musik) {
    global $koneksi;

    $id_musik = filter_var($id_musik, FILTER_VALIDATE_INT);
    if (!$id_musik || $id_musik <= 0) {
        return 0;
    }

    $existing = queryPrepared("SELECT gambar FROM musik_news WHERE id_musik = ?", 'i', [$id_musik]);
    $gambarLama = $existing[0]['gambar'] ?? '';

    $stmt = mysqli_prepare($koneksi, "DELETE FROM musik_news WHERE id_musik = ?");
    if (!$stmt) {
        error_log('Prepare failed (delete): ' . mysqli_error($koneksi));
        return 0;
    }

    mysqli_stmt_bind_param($stmt, 'i', $id_musik);
    $ok = mysqli_stmt_execute($stmt);
    $affected = $ok ? mysqli_stmt_affected_rows($stmt) : 0;
    mysqli_stmt_close($stmt);

    if ($ok && $affected > 0 && $gambarLama !== '') {
        hapusGambar($gambarLama);
    }

    return $affected;
}

// registrasi (Prepared Statement + validasi input, email, password, & fix typo <script>)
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

    // cek username sudah ada atau belum
    $existingUser = queryPrepared("SELECT username FROM user WHERE username = ?", 's', [$username]);
    if (!empty($existingUser)) {
        echo "<script>alert('Username sudah terdaftar!');</script>";
        return false;
    }

    // cek email sudah ada atau belum
    $existingEmail = queryPrepared("SELECT email FROM user WHERE email = ?", 's', [$email]);
    if (!empty($existingEmail)) {
        echo "<script>alert('Email sudah terdaftar!');</script>";
        return false;
    }

    // cek konfirmasi password (fix typo tag <script>)
    if ($password !== $password2) {
        echo "<script>alert('Konfirmasi password tidak sesuai!');</script>";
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
    $ok = mysqli_stmt_execute($stmt);
    $affected = $ok ? mysqli_stmt_affected_rows($stmt) : 0;
    mysqli_stmt_close($stmt);

    return $affected;
}
?>

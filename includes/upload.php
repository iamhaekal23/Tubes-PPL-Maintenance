<?php
// Deteksi MIME asli dari isi file gambar (Extract Method agar upload() lebih ringkas)
function detectImageMime($tmpFile) {
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo) {
            $mime = finfo_file($finfo, $tmpFile);
            finfo_close($finfo);
            if ($mime) {
                return $mime;
            }
        }
    }
    $imageInfo = @getimagesize($tmpFile);
    return $imageInfo['mime'] ?? '';
}

// Upload gambar dengan validasi ekstensi, MIME asli, dan ukuran maksimal 5MB
function upload() {
    if (!isset($_FILES['gambar'])) {
        echo "<script>alert('Pilih gambar terlebih dahulu!');</script>";
        return false;
    }

    $nama_file = $_FILES['gambar']['name'];
    $ukuran_file = $_FILES['gambar']['size'];
    $error = $_FILES['gambar']['error'];
    $tmp_file = $_FILES['gambar']['tmp_name'];

    if ($error === UPLOAD_ERR_NO_FILE) {
        echo "<script>alert('Pilih gambar terlebih dahulu!');</script>";
        return false;
    }

    if ($error !== UPLOAD_ERR_OK) {
        echo "<script>alert('Terjadi kesalahan saat mengunggah gambar!');</script>";
        return false;
    }

    $daftar_gambar = ['jpg', 'jpeg', 'png'];
    $ekstensi_file = strtolower(pathinfo($nama_file, PATHINFO_EXTENSION));
    if (!in_array($ekstensi_file, $daftar_gambar, true)) {
        echo "<script>alert('Yang anda pilih bukan gambar (JPG/JPEG/PNG)!');</script>";
        return false;
    }

    $mime = detectImageMime($tmp_file);
    if (!in_array($mime, ['image/jpeg', 'image/png'], true)) {
        echo "<script>alert('Tipe konten file bukan gambar JPG/PNG yang valid!');</script>";
        return false;
    }

    if ($ukuran_file > 5000000) {
        echo "<script>alert('Ukuran gambar terlalu besar (maksimal 5MB)!');</script>";
        return false;
    }

    $nama_file_baru = uniqid('img_', true) . '.' . $ekstensi_file;
    $tujuan = dirname(__DIR__) . '/img/' . $nama_file_baru;
    if (!move_uploaded_file($tmp_file, $tujuan)) {
        echo "<script>alert('Gagal menyimpan file gambar!');</script>";
        return false;
    }

    return $nama_file_baru;
}

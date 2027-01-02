<?php
// Cari berita musik beserta genre-nya menggunakan Prepared Statement
function cari($keyword) {
    $like = '%' . trim((string)$keyword) . '%';
    $sql = "SELECT musik_news.*, penyanyi.genre
            FROM musik_news
            INNER JOIN penyanyi ON musik_news.id_penyanyi = penyanyi.id_penyanyi
            WHERE musik_news.judul_news LIKE ?";
    return queryPrepared($sql, 's', [$like]);
}

// Tambah berita baru dengan validasi input dan upload gambar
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

// Perbarui data berita dan bersihkan gambar lama jika diganti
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

// Hapus berita beserta file gambar fisiknya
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

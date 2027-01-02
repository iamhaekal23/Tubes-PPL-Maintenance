<?php
session_start();

if (!isset($_SESSION['login']) || ($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('Akses ditolak.');
}

require '../functions.php';
$keyword = $_GET['keyword'] ?? $_GET['formControl'] ?? '';
$musik = cari($keyword);
?>

<table class="table table-bordered">
    <tr class="text-center">
        <th>Id</th>
        <th>News</th>
        <th>Jurnalis</th>
        <th>Hari/Tanggal</th>
        <th>Konten</th>
        <th>Gambar</th>
        <th>Genre</th>
        <th>Aksi</th>
    </tr>
    <?php if (empty($musik)) : ?>
    <tr>
        <td colspan="8"><p>Data Berita tidak ditemukan!</p></td>
    </tr>
    <?php endif; ?>

    <?php $i = 1; ?>
    <?php foreach ($musik as $msk) : ?>
    <tr>
        <th><?= $i++; ?></th>
        <td><?= e($msk['judul_news']); ?></td>
        <td><?= e($msk['jurnalis']); ?></td>
        <td><?= e($msk['hari_tanggal']); ?></td>
        <td><?= e($msk['konten_news']); ?></td>
        <td><img src="img/<?= e($msk['gambar']); ?>" alt="<?= e($msk['judul_news']); ?>" width="150px"></td>
        <td><?= e($msk['genre']); ?></td>
        <td class="d-grid gap-2 d-md-flex">
            <a href="ubah.php?id_musik=<?= (int)$msk['id_musik']; ?>" class="btn btn-primary btn-sm">Update</a>
            <a href="delete.php?id_musik=<?= (int)$msk['id_musik']; ?>" onclick="return confirm('Apakah anda yakin ingin menghapus data?');" class="btn btn-danger btn-sm">Delete</a>
        </td>
    </tr>
    <?php endforeach; ?>
</table>

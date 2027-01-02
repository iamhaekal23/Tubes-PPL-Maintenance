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

require_once __DIR__ . '/vendor/autoload.php';
require 'functions.php';

$musik = query("SELECT musik_news.*, penyanyi.genre FROM musik_news INNER JOIN penyanyi ON musik_news.id_penyanyi = penyanyi.id_penyanyi");

$mpdf = new \Mpdf\Mpdf();

$html = '<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Berita Musik</title>
    <!-- css -->
    <link rel="stylesheet" href="css/cetak.css">
</head>
<body>
    <div class="tabel">
        <div class="judul">
            <h3>Data Berita Musik</h3>
        </div>
        <table class="table table-bordered">
            <tr class="text-center">
                <th>Id</th>
                <th>News</th>
                <th>Jurnalis</th>
                <th>Hari/Tanggal</th>
                <th>Konten</th>
                <th>Gambar</th>
                <th>Genre</th>
            </tr>';
$i = 1;
foreach ($musik as $msk) {
    $html .= '<tr>
                <td>' . $i++ . '</td>
                <td>' . e($msk['judul_news']) . '</td>
                <td>' . e($msk['jurnalis']) . '</td>
                <td>' . e($msk['hari_tanggal']) . '</td>
                <td>' . e($msk['konten_news']) . '</td>
                <td><img src="img/' . e(basename($msk['gambar'])) . '"></td>
                <td>' . e($msk['genre']) . '</td>
            </tr>';
}
$html .= '</table>
    </div>
</body>
</html>';

$mpdf->WriteHTML($html);
$mpdf->Output('daftar-berita.pdf', \Mpdf\Output\Destination::DOWNLOAD);
?>

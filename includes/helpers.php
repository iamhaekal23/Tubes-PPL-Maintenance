<?php
// Sanitasi output HTML untuk mencegah XSS
function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// Hapus file gambar fisik secara aman di folder img/
function hapusGambar($namaFile) {
    $namaFile = basename((string)$namaFile);
    if ($namaFile === '') {
        return;
    }
    $path = dirname(__DIR__) . '/img/' . $namaFile;
    if (is_file($path)) {
        @unlink($path);
    }
}

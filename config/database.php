<?php

/**
 * Konfigurasi koneksi database (MR-02 Adaptive).
 * Jika password/port MySQL di laptop berbeda, salin config/database.local.example.php
 * menjadi config/database.local.php (tidak akan ikut ter-commit ke Git).
 */

$dbConfig = [
    'host' => getenv('DB_HOST') ?: 'localhost',
    'user' => getenv('DB_USER') ?: 'root',
    'pass' => getenv('DB_PASS') ?: '',
    'name' => getenv('DB_NAME') ?: 'pw2024_tubes_233040116',
];

$localConfigPath = __DIR__ . '/database.local.php';
if (file_exists($localConfigPath)) {
    $localConfig = require $localConfigPath;
    if (is_array($localConfig)) {
        $dbConfig = array_merge($dbConfig, $localConfig);
    }
}

mysqli_report(MYSQLI_REPORT_OFF);

$koneksi = mysqli_connect(
    $dbConfig['host'],
    $dbConfig['user'],
    $dbConfig['pass'],
    $dbConfig['name']
);

if (!$koneksi) {
    error_log('Database connection failed: ' . mysqli_connect_error());
    http_response_code(500);
    exit('Koneksi ke database gagal. Periksa konfigurasi di config/database.php.');
}

mysqli_set_charset($koneksi, 'utf8mb4');

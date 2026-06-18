<?php
/**
 * Konfigurasi Koneksi Database
 * ------------------------------------------
 * Sesuaikan nilai di bawah ini dengan pengaturan
 * MySQL/XAMPP di komputer kamu.
 */

$db_host = 'localhost';
$db_name = 'db_pendaftaran';
$db_user = 'root';
$db_pass = '';

try {
    $pdo = new PDO(
        "mysql:host={$db_host};dbname={$db_name};charset=utf8mb4",
        $db_user,
        $db_pass
    );
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die('Koneksi database gagal: ' . $e->getMessage());
}

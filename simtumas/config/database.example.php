<?php

// Salin file ini menjadi database.php lalu isi dengan data database Anda.
$host = 'localhost';
$dbname = 'NAMA_DATABASE';
$username = 'USERNAME_DATABASE';
$password = 'PASSWORD_DATABASE';

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );

    // Mengatur zona waktu MySQL ke WIB (UTC+7)
    $pdo->exec("SET time_zone = '+07:00'");

} catch (PDOException $e) {
    error_log($e->getMessage());
    exit('Koneksi database gagal. Periksa konfigurasi database.');
}

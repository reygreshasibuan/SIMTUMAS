<?php
session_start();

require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.php');
    exit;
}

// Jika sesi sudah habis (tidak ada token tersimpan), tidak ada yang perlu
// dikeluarkan: cukup arahkan ke halaman login tanpa pesan kesalahan.
if (empty($_SESSION['csrf_token'])) {
    header('Location: login.php');
    exit;
}

// Sesi masih aktif: token wajib cocok seperti sebelumnya.
verify_csrf();

$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();

    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

session_destroy();

header('Location: login.php');
exit;

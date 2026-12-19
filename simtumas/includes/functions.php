<?php

// Mengamankan teks sebelum ditampilkan di HTML.
function e($value)
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}

// Membuat token CSRF untuk formulir.
function csrf_token()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(
            random_bytes(32)
        );
    }

    return $_SESSION['csrf_token'];
}

// Memeriksa token CSRF saat formulir dikirim.
function verify_csrf()
{
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    $formToken = $_POST['csrf_token'] ?? '';

    if (
        !is_string($formToken) ||
        $sessionToken === '' ||
        !hash_equals($sessionToken, $formToken)
    ) {
        http_response_code(403);
        exit('Permintaan tidak valid. Silakan muat ulang halaman.');
    }
}

// Memastikan pengguna sudah login.
function require_login()
{
    if (empty($_SESSION['mahasiswa_id'])) {
        header('Location: ../auth/login.php');
        exit;
    }
}

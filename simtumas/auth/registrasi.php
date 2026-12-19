<?php
session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (!empty($_SESSION['mahasiswa_id'])) {
    header('Location: ../mahasiswa/dashboard.php');
    exit;
}

$nama = '';
$email = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $nama = trim($_POST['nama'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $konfirmasi = $_POST['konfirmasi_password'] ?? '';

    if ($nama === '' || strlen($nama) > 100) {
        $error = 'Nama wajib diisi dan maksimal 100 karakter.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)
        || strlen($email) > 150) {
        $error = 'Masukkan alamat email yang valid.';
    } elseif (strlen($password) < 8) {
        $error = 'Password minimal 8 karakter.';
    } elseif ($password !== $konfirmasi) {
        $error = 'Konfirmasi password tidak cocok.';
    } else {
        try {
            $cek = $pdo->prepare(
                'SELECT id FROM mahasiswa WHERE email = ?'
            );
            $cek->execute([$email]);

            if ($cek->fetch()) {
                $error = 'Email sudah terdaftar. Gunakan email lain.';
            } else {
                $hash = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                $stmt = $pdo->prepare(
                    'INSERT INTO mahasiswa (nama, email, password)
                     VALUES (?, ?, ?)'
                );

                $stmt->execute([$nama, $email, $hash]);

                header('Location: login.php?daftar=berhasil');
                exit;
            }
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $error = 'Registrasi gagal. Silakan coba kembali.';
        }
    }
}

// Versi berkas aset agar perubahan CSS/JS langsung termuat di browser
$cssVer = (int) @filemtime(__DIR__ . '/../assets/css/auth.css');
$jsVer  = (int) @filemtime(__DIR__ . '/../assets/js/auth.js');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Registrasi Mahasiswa - SIMTUMAS</title>

    <link rel="icon" type="image/png" href="../assets/img/logo.png">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Fredoka:wght@600;700&family=Poppins:wght@400;500;600&display=swap"
        rel="stylesheet"
    >

    <link rel="stylesheet" href="../assets/css/auth.css?v=<?= $cssVer ?>">
    <script src="../assets/js/auth.js?v=<?= $jsVer ?>" defer></script>
    <link rel="stylesheet" href="../assets/css/animasi.css?v=<?= (int) @filemtime(__DIR__ . '/../assets/css/animasi.css') ?>">
    <script src="../assets/js/animasi.js?v=<?= (int) @filemtime(__DIR__ . '/../assets/js/animasi.js') ?>" defer></script>
</head>

<body class="auth-page">
    <main class="auth-layout">

        <aside class="auth-visual" aria-hidden="true">
            <img
                src="../assets/img/banner.png"
                alt=""
                width="345"
                height="722"
            >
        </aside>

        <section class="auth-panel">
            <div class="auth-content">

                <h1 class="brand">
                    <a href="../index.php">SIMTUMAS</a>
                </h1>

                <?php if ($error !== ''): ?>
                    <div class="alert error" role="alert">
                        <?= e($error) ?>
                    </div>
                <?php endif; ?>

                <form class="auth-form" method="POST" action="">
                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= e(csrf_token()) ?>"
                    >

                    <label for="nama">Nama</label>
                    <input
                        type="text"
                        id="nama"
                        name="nama"
                        maxlength="100"
                        autocomplete="name"
                        value="<?= e($nama) ?>"
                        required
                    >

                    <label for="email">Email</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        maxlength="150"
                        autocomplete="email"
                        value="<?= e($email) ?>"
                        required
                    >

                    <label for="password">Password</label>
                    <div class="password-field">
                        <input
                            type="password"
                            id="password"
                            name="password"
                            minlength="8"
                            autocomplete="new-password"
                            required
                        >
                    </div>

                    <label for="konfirmasi_password">
                        Konfirmasi password
                    </label>
                    <div class="password-field">
                        <input
                            type="password"
                            id="konfirmasi_password"
                            name="konfirmasi_password"
                            minlength="8"
                            autocomplete="new-password"
                            data-match="password"
                            required
                        >
                    </div>

                    <button type="submit" class="btn-primary">
                        Daftar sekarang
                    </button>
                </form>

                <p class="auth-footer">
                    Sudah memiliki akun?
                    <a href="login.php">login di sini</a>
                </p>

            </div>
        </section>

    </main>
</body>
</html>

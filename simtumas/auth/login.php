<?php
session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (!empty($_SESSION['mahasiswa_id'])) {
    header('Location: ../mahasiswa/dashboard.php');
    exit;
}

$email = '';
$error = '';

$berhasil = isset($_GET['daftar'])
    && $_GET['daftar'] === 'berhasil';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (
        !filter_var($email, FILTER_VALIDATE_EMAIL)
        || $password === ''
    ) {
        $error = 'Email atau password tidak valid.';
    } else {
        $stmt = $pdo->prepare(
            'SELECT id, nama, email, password
             FROM mahasiswa
             WHERE email = ?
             LIMIT 1'
        );

        $stmt->execute([$email]);
        $mahasiswa = $stmt->fetch();

        if (
            $mahasiswa &&
            password_verify($password, $mahasiswa['password'])
        ) {
            session_regenerate_id(true);

            $_SESSION['mahasiswa_id'] = $mahasiswa['id'];
            $_SESSION['mahasiswa_nama'] = $mahasiswa['nama'];
            $_SESSION['mahasiswa_email'] = $mahasiswa['email'];

            // Token formulir dibuat ulang setelah login.
            unset($_SESSION['csrf_token']);

            header('Location: ../mahasiswa/dashboard.php');
            exit;
        } else {
            $error = 'Email atau password salah.';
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

    <title>Login Mahasiswa - SIMTUMAS</title>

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

                <?php if ($berhasil): ?>
                    <div class="alert success" role="status">
                        Registrasi berhasil. Silakan login.
                    </div>
                <?php endif; ?>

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

                    <label for="email">Email</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        autocomplete="email"
                        maxlength="150"
                        value="<?= e($email) ?>"
                        required
                    >

                    <label for="password">Password</label>
                    <div class="password-field">
                        <input
                            type="password"
                            id="password"
                            name="password"
                            autocomplete="current-password"
                            required
                        >
                    </div>

                    <p class="forgot-password">
                        <a href="lupa_password.php">Lupa password?</a>
                    </p>

                    <button type="submit" class="btn-primary">
                        Log in
                    </button>
                </form>

                <p class="auth-footer">
                    Belum punya akun?
                    <a href="registrasi.php">daftar di sini</a>
                </p>

            </div>
        </section>

    </main>
</body>
</html>

<?php

use PHPMailer\PHPMailer\PHPMailer;

session_start();

// Memuat library PHPMailer dan koneksi database
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config/database.php';

// Memuat konfigurasi email
$mailConfig = require __DIR__ . '/../config/mail.php';

// Membuat token CSRF untuk melindungi formulir
if (empty($_SESSION['csrf_lupa_password'])) {
    $_SESSION['csrf_lupa_password'] = bin2hex(random_bytes(32));
}

$pesan = '';
$tipePesan = 'error';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    $email = trim($_POST['email'] ?? '');

    // Validasi token CSRF
    if (
        !is_string($csrf) ||
        !hash_equals($_SESSION['csrf_lupa_password'], $csrf)
    ) {
        $pesan = 'Permintaan tidak valid. Silakan muat ulang halaman.';
    } elseif (
        !is_string($email) ||
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        strlen($email) > 150
    ) {
        $pesan = 'Masukkan alamat email yang valid.';
    } else {
        try {
            // Mencari mahasiswa berdasarkan alamat email
            $stmt = $pdo->prepare(
                'SELECT id FROM mahasiswa WHERE email = :email LIMIT 1'
            );

            $stmt->execute(['email' => $email]);
            $mahasiswa = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($mahasiswa) {
                // Membuat token acak yang aman
                $token = bin2hex(random_bytes(32));
                $tokenHash = hash('sha256', $token);

                // Menghapus token lama yang belum digunakan
                $hapus = $pdo->prepare(
                    'DELETE FROM password_resets
                     WHERE mahasiswa_id = :id
                     AND used_at IS NULL'
                );

                $hapus->execute([
                    'id' => $mahasiswa['id']
                ]);

                // Menyimpan hash token dengan masa berlaku 30 menit
                $simpan = $pdo->prepare(
                    'INSERT INTO password_resets
                     (mahasiswa_id, token_hash, expires_at)
                     VALUES (
                         :id,
                         :token_hash,
                         DATE_ADD(NOW(), INTERVAL 30 MINUTE)
                     )'
                );

                $simpan->execute([
                    'id' => $mahasiswa['id'],
                    'token_hash' => $tokenHash
                ]);

                try {
                    // Konfigurasi SMTP Gmail
                    $mail = new PHPMailer(true);

                    $mail->isSMTP();
                    $mail->Host       = $mailConfig['host'];
                    $mail->SMTPAuth   = true;
                    $mail->Username   = $mailConfig['username'];
                    $mail->Password   = $mailConfig['password'];
                    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                    $mail->Port       = (int) $mailConfig['port'];
                    $mail->CharSet    = 'UTF-8';

                    // Identitas pengirim
                    $mail->setFrom(
                        $mailConfig['from_email'],
                        $mailConfig['from_name']
                    );

                    // Alamat email penerima
                    $mail->addAddress($email);

                    // Membuat tautan reset password
                    $baseUrl = rtrim(
                        $mailConfig['base_url'] ?? 'https://www.simtumas.web.id',
                        '/'
                    );
                    $resetLink =
                        $baseUrl . '/auth/reset_password.php?token='
                        . urlencode($token);

                    $linkAman = htmlspecialchars(
                        $resetLink,
                        ENT_QUOTES,
                        'UTF-8'
                    );

                    $mail->isHTML(true);
                    $mail->Subject = 'Reset Password SIMTUMAS';

                    $mail->Body = '
                        <div style="font-family:Arial,sans-serif;
                                    max-width:600px;margin:auto;">
                            <h2>Permintaan Reset Password</h2>

                            <p>
                                Kami menerima permintaan untuk mengatur
                                ulang password akun SIMTUMAS Anda.
                            </p>

                            <p>
                                Klik tombol di bawah ini untuk membuat
                                password baru.
                            </p>

                            <p>
                                <a href="' . $linkAman . '"
                                   style="display:inline-block;
                                          padding:12px 20px;
                                          background:#2563eb;
                                          color:#ffffff;
                                          text-decoration:none;
                                          border-radius:6px;">
                                    Reset Password
                                </a>
                            </p>

                            <p>
                                Tautan berlaku selama 30 menit dan hanya
                                dapat digunakan sekali.
                            </p>

                            <p>
                                Jika Anda tidak meminta reset password,
                                abaikan email ini.
                            </p>
                        </div>
                    ';

                    $mail->AltBody =
                        "Reset password SIMTUMAS melalui tautan berikut:\n"
                        . $resetLink
                        . "\nTautan berlaku selama 30 menit.";

                    // Mengirim email
                    $mail->send();

                } catch (\Throwable $e) {
                    // Mencatat detail error di log server
                    error_log(
                        'Gagal mengirim email reset SIMTUMAS: '
                        . (isset($mail) ? $mail->ErrorInfo : '')
                        . ' | '
                        . $e->getMessage()
                    );

                    // Menghapus token jika email gagal dikirim
                    $hapusToken = $pdo->prepare(
                        'DELETE FROM password_resets
                         WHERE token_hash = :token_hash'
                    );

                    $hapusToken->execute([
                        'token_hash' => $tokenHash
                    ]);
                }
            }

            // Pesan umum untuk email terdaftar maupun tidak terdaftar
            $tipePesan = 'success';
            $pesan =
                'Jika email terdaftar, instruksi pemulihan akan dikirim. '
                . 'Silakan periksa kotak masuk atau folder spam email Anda.';

        } catch (\Throwable $e) {
            // Mencatat error tanpa menampilkan detail teknis kepada pengguna
            error_log(
                'Lupa password SIMTUMAS: ' . $e->getMessage()
            );

            $pesan =
                'Terjadi kesalahan pada sistem. Silakan coba kembali.';
        }
    }

    // Mengganti token CSRF setelah permintaan diproses
    $_SESSION['csrf_lupa_password'] = bin2hex(random_bytes(32));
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

    <title>Lupa Password - SIMTUMAS</title>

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

                <h1 class="page-title">Lupa kata sandi?</h1>

                <p class="page-desc">
                    Masukkan alamat email yang Anda gunakan saat
                    mendaftar akun SIMTUMAS.
                </p>

                <?php if ($pesan !== ''): ?>
                    <div class="alert <?= $tipePesan === 'success' ? 'success' : 'error' ?>"
                         role="<?= $tipePesan === 'success' ? 'status' : 'alert' ?>">
                        <?= htmlspecialchars(
                            $pesan,
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                    </div>
                <?php endif; ?>

                <form class="auth-form" method="POST" action="">
                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars(
                            $_SESSION['csrf_lupa_password'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>"
                    >

                    <label for="email">Alamat email</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        placeholder="nama@email.com"
                        autocomplete="email"
                        maxlength="150"
                        required
                    >

                    <button type="submit" class="btn-primary">
                        Kirim link reset password
                    </button>
                </form>

                <a class="back-link" href="login.php">Kembali</a>

            </div>
        </section>

    </main>
</body>
</html>

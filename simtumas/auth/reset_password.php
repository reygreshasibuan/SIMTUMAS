<?php

session_start();

require_once __DIR__ . '/../config/database.php';

// Mengambil token dari tautan email
$token = $_GET['token'] ?? '';

$pesan = '';
$berhasil = false;
$tokenValid = false;
$resetData = null;

// Memastikan token berbentuk string heksadesimal sepanjang 64 karakter
if (
    is_string($token) &&
    preg_match('/\A[a-f0-9]{64}\z/', $token)
) {
    $tokenHash = hash('sha256', $token);

    try {
        // Mencari token yang belum digunakan dan belum kedaluwarsa
        $stmt = $pdo->prepare(
            'SELECT id, mahasiswa_id
             FROM password_resets
             WHERE token_hash = :token_hash
               AND used_at IS NULL
               AND expires_at > NOW()
             LIMIT 1'
        );

        $stmt->execute([
            'token_hash' => $tokenHash
        ]);

        $resetData = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($resetData) {
            $tokenValid = true;
        } else {
            $pesan =
                'Tautan reset password tidak valid, sudah digunakan, '
                . 'atau telah kedaluwarsa. Silakan minta tautan baru.';
        }
    } catch (PDOException $e) {
        error_log('Validasi token reset SIMTUMAS: ' . $e->getMessage());

        $pesan = 'Terjadi kesalahan pada sistem. Silakan coba kembali.';
    }
} else {
    $pesan = 'Tautan reset password tidak valid.';
}

// Membuat token CSRF untuk formulir
if (empty($_SESSION['csrf_reset_password'])) {
    $_SESSION['csrf_reset_password'] = bin2hex(random_bytes(32));
}

// Memproses formulir password baru
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $tokenValid) {
    $csrf = $_POST['csrf_token'] ?? '';
    $password = $_POST['password'] ?? '';
    $konfirmasi = $_POST['konfirmasi_password'] ?? '';

    if (
        !is_string($csrf) ||
        !hash_equals($_SESSION['csrf_reset_password'], $csrf)
    ) {
        $pesan = 'Permintaan tidak valid. Silakan muat ulang halaman.';
    } elseif (
        !is_string($password) ||
        !is_string($konfirmasi)
    ) {
        $pesan = 'Data password tidak valid.';
    } elseif (strlen($password) < 8) {
        $pesan = 'Password minimal harus 8 karakter.';
    } elseif (strlen($password) > 72) {
        $pesan = 'Password tidak boleh lebih dari 72 byte.';
    } elseif ($password !== $konfirmasi) {
        $pesan = 'Konfirmasi password tidak cocok.';
    } else {
        try {
            // Hash password baru
            $passwordHash = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            // Transaksi agar pembaruan password dan token konsisten
            $pdo->beginTransaction();

            // Mengunci token agar tidak dipakai bersamaan
            $stmt = $pdo->prepare(
                'SELECT id, mahasiswa_id
                 FROM password_resets
                 WHERE id = :id
                   AND token_hash = :token_hash
                   AND used_at IS NULL
                   AND expires_at > NOW()
                 FOR UPDATE'
            );

            $stmt->execute([
                'id' => $resetData['id'],
                'token_hash' => hash('sha256', $token)
            ]);

            $tokenSaatIni = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$tokenSaatIni) {
                $pdo->rollBack();

                $tokenValid = false;
                $pesan =
                    'Tautan sudah digunakan atau kedaluwarsa. '
                    . 'Silakan minta tautan reset baru.';
            } else {
                // Memperbarui password mahasiswa
                $update = $pdo->prepare(
                    'UPDATE mahasiswa
                     SET password = :password
                     WHERE id = :mahasiswa_id'
                );

                $update->execute([
                    'password' => $passwordHash,
                    'mahasiswa_id' => $tokenSaatIni['mahasiswa_id']
                ]);

                if ($update->rowCount() !== 1) {
                    throw new RuntimeException(
                        'Password mahasiswa gagal diperbarui.'
                    );
                }

                // Menandai token sebagai sudah digunakan
                $updateToken = $pdo->prepare(
                    'UPDATE password_resets
                     SET used_at = NOW()
                     WHERE id = :id
                       AND used_at IS NULL'
                );

                $updateToken->execute([
                    'id' => $tokenSaatIni['id']
                ]);

                if ($updateToken->rowCount() !== 1) {
                    throw new RuntimeException(
                        'Token reset gagal ditandai.'
                    );
                }

                $pdo->commit();

                $berhasil = true;
                $tokenValid = false;

                $pesan =
                    'Password berhasil diubah. Silakan login '
                    . 'menggunakan password baru.';

                // Mengganti token CSRF setelah berhasil
                $_SESSION['csrf_reset_password'] =
                    bin2hex(random_bytes(32));
            }
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log('Reset password SIMTUMAS: ' . $e->getMessage());

            $pesan =
                'Terjadi kesalahan saat mengubah password. '
                . 'Silakan coba kembali.';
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

    <title>Reset Password - SIMTUMAS</title>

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

                <h1 class="page-title">Reset password Anda</h1>

                <?php if ($berhasil): ?>
                    <!-- Konfirmasi: password berhasil diubah -->
                    <p class="page-desc">
                        Selamat, password berhasil diubah. Silakan login
                        kembali dengan password baru Anda.
                    </p>

                    <a class="btn-primary" href="login.php">Login</a>

                <?php else: ?>

                    <?php if ($tokenValid): ?>
                        <p class="page-desc">Ingat password baru Anda.</p>
                    <?php endif; ?>

                    <?php if ($pesan !== ''): ?>
                        <div class="alert error" role="alert">
                            <?= htmlspecialchars($pesan, ENT_QUOTES, 'UTF-8') ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($tokenValid): ?>
                        <form class="auth-form" method="POST"
                              action="<?= htmlspecialchars(
                                  'reset_password.php?token=' . urlencode($token),
                                  ENT_QUOTES,
                                  'UTF-8'
                              ) ?>">

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= htmlspecialchars(
                                    $_SESSION['csrf_reset_password'],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>"
                            >

                            <label for="password">Password baru</label>
                            <div class="password-field">
                                <input
                                    type="password"
                                    id="password"
                                    name="password"
                                    minlength="8"
                                    maxlength="72"
                                    autocomplete="new-password"
                                    required
                                >
                            </div>

                            <label for="konfirmasi_password">
                                Konfirmasi password baru
                            </label>
                            <div class="password-field">
                                <input
                                    type="password"
                                    id="konfirmasi_password"
                                    name="konfirmasi_password"
                                    minlength="8"
                                    maxlength="72"
                                    autocomplete="new-password"
                                    data-match="password"
                                    required
                                >
                            </div>

                            <button type="submit" class="btn-primary">
                                Reset password
                            </button>
                        </form>
                    <?php else: ?>
                        <!-- Tautan tidak valid / kedaluwarsa -->
                        <a class="btn-primary" href="lupa_password.php">
                            Minta tautan baru
                        </a>
                    <?php endif; ?>

                    <a class="back-link" href="login.php">Kembali</a>

                <?php endif; ?>

            </div>
        </section>

    </main>
</body>
</html>

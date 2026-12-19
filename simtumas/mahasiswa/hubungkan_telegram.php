<?php
date_default_timezone_set('Asia/Jakarta');
session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Pastikan mahasiswa sudah login
require_login();

$mahasiswa_id = (int) $_SESSION['mahasiswa_id'];
$kode = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validasi token CSRF
    verify_csrf();

    // Buat kode penghubung acak
    $kode = strtoupper(bin2hex(random_bytes(4)));

    // Kode berlaku selama 10 menit
    $expires_at = date('Y-m-d H:i:s', time() + 600);

    // Simpan kode penghubung ke database
    $stmt = $pdo->prepare(
        "INSERT INTO telegram_link_codes
            (mahasiswa_id, kode, expires_at)
         VALUES
            (:mahasiswa_id, :kode, :expires_at)"
    );

    $stmt->execute([
        ':mahasiswa_id' => $mahasiswa_id,
        ':kode' => $kode,
        ':expires_at' => $expires_at
    ]);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hubungkan Telegram - SIMTUMAS</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Comfortaa:wght@500&family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/telegram.css">
    <script>
        // Samakan tema dengan dashboard.
        try {
            if (localStorage.getItem('simtumas-tema') === 'dark') {
                document.documentElement.setAttribute('data-theme', 'dark');
            }
        } catch (e) {}
    </script>
    <link rel="stylesheet" href="../assets/css/animasi.css?v=<?= (int) @filemtime(__DIR__ . '/../assets/css/animasi.css') ?>">
    <script src="../assets/js/animasi.js?v=<?= (int) @filemtime(__DIR__ . '/../assets/js/animasi.js') ?>" defer></script>
</head>
<body>

<main class="telegram-page">
    <h1>Hubungkan akun telegram anda</h1>

    <?php if ($kode !== ''): ?>
        <section class="code-block" aria-live="polite">
            <p class="code-label">Kode penghubung anda :</p>
            <div class="code-box"><?= e($kode) ?></div>
            <p class="code-note">Kode ini hanya berlaku 10 menit</p>
        </section>

        <div class="telegram-actions">
            <a href="dashboard.php" class="btn-blue">kembali</a>
        </div>
    <?php else: ?>
        <div class="telegram-actions">
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <button type="submit" class="btn-blue">Buat kode penghubung</button>
            </form>
            <a href="dashboard.php" class="btn-blue">kembali</a>
        </div>
    <?php endif; ?>
</main>

</body>
</html>
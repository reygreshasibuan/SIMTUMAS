<?php
/**
 * Endpoint webhook Telegram untuk SIMTUMAS (untuk hosting / cPanel).
 *
 * Telegram akan mengirim setiap pesan masuk ke file ini lewat HTTPS.
 * Berbeda dengan telegram_bot.php (loop tanpa henti, hanya untuk lokal),
 * file ini memproses satu pesan lalu selesai, sehingga aman di shared hosting.
 *
 * Pendaftaran webhook: lihat set_webhook.php atau README.md.
 */
date_default_timezone_set('Asia/Jakarta');
header('Content-Type: text/plain; charset=utf-8');

/**
 * Mencatat jejak kejadian ke config/webhook.log (folder config diblokir dari web).
 * TIDAK mencatat token, secret, isi pesan, maupun ID chat.
 */
function catat($pesan)
{
    $file = __DIR__ . '/config/webhook.log';

    // Batasi ukuran log (maks. sekitar 200 KB), lalu mulai dari awal.
    if (is_file($file) && filesize($file) > 200000) {
        @file_put_contents($file, '');
    }

    @file_put_contents(
        $file,
        date('Y-m-d H:i:s') . ' ' . $pesan . "\n",
        FILE_APPEND | LOCK_EX
    );
}

// Hanya menerima POST dari Telegram.
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    catat('GET/lainnya ditolak (405)');
    http_response_code(405);
    header('Allow: POST');
    exit('Method not allowed');
}

$telegramConfig = require __DIR__ . '/config/telegram.php';
$botToken = $telegramConfig['bot_token'] ?? '';
$webhookSecret = $telegramConfig['webhook_secret'] ?? '';

if (
    $botToken === '' ||
    $botToken === 'MASUKKAN_TOKEN_API_BOT_KAMU' ||
    $webhookSecret === '' ||
    $webhookSecret === 'MASUKKAN_SECRET_WEBHOOK'
) {
    error_log('Webhook Telegram: bot_token / webhook_secret belum diatur.');
    catat('ERROR 500: bot_token / webhook_secret belum diatur di config/telegram.php');
    http_response_code(500);
    exit('Server belum dikonfigurasi');
}

// Pastikan permintaan benar-benar berasal dari Telegram.
$headerSecret = $_SERVER['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN'] ?? '';

if ($headerSecret === '' && function_exists('getallheaders')) {
    foreach (getallheaders() as $nama => $nilai) {
        if (strcasecmp($nama, 'X-Telegram-Bot-Api-Secret-Token') === 0) {
            $headerSecret = $nilai;
            break;
        }
    }
}

if (!hash_equals($webhookSecret, (string) $headerSecret)) {
    catat('DITOLAK 403: secret tidak cocok (header secret ' . ($headerSecret === '' ? 'TIDAK ada' : 'ada tapi beda') . ')');
    http_response_code(403);
    exit('Forbidden');
}

// Baca isi update dari Telegram.
$update = json_decode(file_get_contents('php://input'), true);

if (!is_array($update)) {
    catat('DITOLAK 400: isi bukan JSON');
    http_response_code(400);
    exit('Bad request');
}

// Dari sini seterusnya selalu membalas 200 agar Telegram tidak mengulang kiriman.
$message = $update['message'] ?? null;
catat('Update diterima dari Telegram (secret cocok)');

if (!is_array($message)) {
    exit('OK');
}

// Hanya layani chat pribadi dengan bot (abaikan grup/channel).
if (($message['chat']['type'] ?? '') !== 'private') {
    exit('OK');
}

$chatId = $message['chat']['id'] ?? null;
$text = trim((string) ($message['text'] ?? ''));

if ($chatId === null || $text === '') {
    exit('OK');
}

// Memanggil Telegram Bot API.
function telegramRequest($method, $params = [])
{
    global $botToken;

    $ch = curl_init("https://api.telegram.org/bot{$botToken}/{$method}");

    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $params,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 20
    ]);

    $response = curl_exec($ch);
    $error = curl_error($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    curl_close($ch);

    if ($response === false) {
        error_log('Telegram cURL error: ' . $error);
        catat('GAGAL kirim ke Telegram (cURL): ' . $error);
        return null;
    }

    $data = json_decode($response, true);

    if ($httpCode !== 200 || !is_array($data) || empty($data['ok'])) {
        error_log('Telegram API gagal: HTTP ' . $httpCode);
        catat('GAGAL dari API Telegram: HTTP ' . $httpCode . ' - '
            . (is_array($data) ? ($data['description'] ?? '?') : '?'));
        return null;
    }

    catat('Berhasil memanggil Telegram: ' . $method);

    return $data;
}

// Mengirim balasan ke pengguna Telegram.
function kirimPesan($chatId, $pesan)
{
    telegramRequest('sendMessage', [
        'chat_id' => $chatId,
        'text' => $pesan
    ]);
}

// Memproses kode penghubung mahasiswa.
function prosesKode($chatId, $kode, $pdo)
{
    $kode = strtoupper(trim($kode));

    // Cari kode yang belum digunakan dan belum kedaluwarsa.
    $stmt = $pdo->prepare(
        "SELECT id, mahasiswa_id
         FROM telegram_link_codes
         WHERE kode = :kode
           AND used_at IS NULL
           AND expires_at > NOW()
         LIMIT 1"
    );

    $stmt->execute([':kode' => $kode]);
    $data = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$data) {
        kirimPesan(
            $chatId,
            "Kode tidak valid, sudah digunakan, atau kedaluwarsa.\n"
            . "Silakan buat kode baru melalui SIMTUMAS."
        );
        return;
    }

    // Pastikan kode hanya bisa digunakan sekali.
    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare(
            "SELECT mahasiswa_id
             FROM telegram_link_codes
             WHERE id = :id
               AND used_at IS NULL
               AND expires_at > NOW()
             FOR UPDATE"
        );

        $stmt->execute([':id' => $data['id']]);
        $kodeValid = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$kodeValid) {
            $pdo->rollBack();

            kirimPesan(
                $chatId,
                "Kode sudah tidak berlaku. Silakan buat kode baru."
            );
            return;
        }

        // Hubungkan chat Telegram ke akun mahasiswa.
        $stmt = $pdo->prepare(
            "UPDATE mahasiswa
             SET telegram_chat_id = :chat_id
             WHERE id = :mahasiswa_id"
        );

        $stmt->execute([
            ':chat_id' => (string) $chatId,
            ':mahasiswa_id' => $kodeValid['mahasiswa_id']
        ]);

        if ($stmt->rowCount() === 0) {
            // Periksa apakah mahasiswa memang masih ada.
            $stmt = $pdo->prepare(
                "SELECT id FROM mahasiswa WHERE id = :id"
            );

            $stmt->execute([':id' => $kodeValid['mahasiswa_id']]);

            if (!$stmt->fetch()) {
                throw new RuntimeException('Akun mahasiswa tidak ditemukan.');
            }
        }

        // Tandai kode sebagai sudah digunakan.
        $stmt = $pdo->prepare(
            "UPDATE telegram_link_codes
             SET used_at = NOW()
             WHERE id = :id"
        );

        $stmt->execute([':id' => $data['id']]);

        $pdo->commit();

        kirimPesan(
            $chatId,
            "Berhasil! Akun Telegram kamu sudah terhubung "
            . "dengan SIMTUMAS.\n\n"
            . "Kamu dapat menerima pengingat tenggat tugas "
            . "melalui bot ini."
        );

    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        error_log('Gagal menghubungkan Telegram: ' . $e->getMessage());

        kirimPesan(
            $chatId,
            "Terjadi kesalahan saat menghubungkan akun. "
            . "Silakan coba kembali."
        );
    }
}

// Perintah /start (termasuk bentuk /start@namabot).
if (preg_match('/^\/start(@\w+)?(\s|$)/i', $text)) {
    catat('Pesan: /start');
    kirimPesan(
        $chatId,
        "Halo! Ini bot pengingat tugas SIMTUMAS.\n\n"
        . "Untuk menghubungkan akun, login ke SIMTUMAS, "
        . "buat kode penghubung, lalu kirim kode tersebut "
        . "ke chat ini."
    );
    exit('OK');
}

// Kode penghubung 8 karakter heksadesimal.
if (preg_match('/^[A-F0-9]{8}$/i', $text)) {
    // Koneksi database hanya dibuka bila benar-benar dibutuhkan.
    catat('Pesan: kode penghubung');
    require_once __DIR__ . '/config/database.php';
    prosesKode($chatId, $text, $pdo);
} else {
    catat('Pesan: teks lain');
    kirimPesan(
        $chatId,
        "Kirim kode penghubung 8 karakter dari SIMTUMAS, "
        . "atau ketik /start untuk melihat petunjuk."
    );
}

exit('OK');

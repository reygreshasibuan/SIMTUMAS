<?php
date_default_timezone_set('Asia/Jakarta');
// HANYA UNTUK PENGEMBANGAN LOKAL (loop long polling tanpa henti).
// Di hosting/cPanel gunakan telegram_webhook.php. Jangan jalankan file ini
// dengan token bot yang sama bila webhook sedang aktif (akan bentrok).
// Script ini dijalankan melalui terminal, bukan browser.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Script ini hanya boleh dijalankan melalui terminal.');
}

require_once __DIR__ . '/config/database.php';

$telegramConfig = require __DIR__ . '/config/telegram.php';
$botToken = $telegramConfig['bot_token'] ?? '';

if ($botToken === '' || $botToken === 'MASUKKAN_TOKEN_API_BOT_KAMU') {
    exit("Token bot Telegram belum diatur.\n");
}

if (!extension_loaded('curl')) {
    exit("Ekstensi cURL PHP belum aktif.\n");
}

// Memanggil Telegram Bot API.
function telegramRequest($method, $params = [])
{
    global $botToken;

    $url = "https://api.telegram.org/bot{$botToken}/{$method}";

    $ch = curl_init($url);

    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $params,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 40
    ]);

    $response = curl_exec($ch);
    $error = curl_error($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    curl_close($ch);

    if ($response === false) {
        error_log("Telegram cURL error: " . $error);
        return null;
    }

    $data = json_decode($response, true);

    if ($httpCode !== 200 || !is_array($data) || empty($data['ok'])) {
        error_log("Telegram API gagal: " . $response);
        return null;
    }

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

            $stmt->execute([
                ':id' => $kodeValid['mahasiswa_id']
            ]);

            if (!$stmt->fetch()) {
                throw new RuntimeException(
                    'Akun mahasiswa tidak ditemukan.'
                );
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

        error_log("Gagal menghubungkan Telegram: " . $e->getMessage());

        kirimPesan(
            $chatId,
            "Terjadi kesalahan saat menghubungkan akun. "
            . "Silakan coba kembali."
        );
    }
}

echo "Bot SIMTUMAS berjalan. Tekan Ctrl+C untuk menghentikan.\n";

$offset = 0;

while (true) {
    $result = telegramRequest('getUpdates', [
        'offset' => $offset,
        'timeout' => 25,
        'allowed_updates' => json_encode(['message'])
    ]);

    if (!$result) {
        sleep(3);
        continue;
    }

    foreach ($result['result'] as $update) {
        $offset = $update['update_id'] + 1;

        if (!isset($update['message'])) {
            continue;
        }

        $message = $update['message'];
        $chatId = $message['chat']['id'] ?? null;
        $text = trim($message['text'] ?? '');

        if ($chatId === null || $text === '') {
            continue;
        }

        if ($text === '/start') {
            kirimPesan(
                $chatId,
                "Halo! Ini bot pengingat tugas SIMTUMAS.\n\n"
                . "Untuk menghubungkan akun, login ke SIMTUMAS, "
                . "buat kode penghubung, lalu kirim kode tersebut "
                . "ke chat ini."
            );
            continue;
        }

        if (preg_match('/^[A-F0-9]{8}$/i', $text)) {
            prosesKode($chatId, $text, $pdo);
        } else {
            kirimPesan(
                $chatId,
                "Kirim kode penghubung 8 karakter dari SIMTUMAS, "
                . "atau ketik /start untuk melihat petunjuk."
            );
        }
    }
}

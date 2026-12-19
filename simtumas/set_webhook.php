<?php
/**
 * Alat bantu mengatur webhook Telegram. Jalankan lewat terminal (CLI).
 *
 *   php set_webhook.php secret
 *       Membuat rahasia acak untuk 'webhook_secret' di config/telegram.php
 *
 *   php set_webhook.php set https://domainanda.com/telegram_webhook.php
 *       Mendaftarkan webhook ke Telegram (cukup sekali)
 *
 *   php set_webhook.php info
 *       Melihat status webhook (URL, error terakhir, pesan tertunda)
 *
 *   php set_webhook.php delete
 *       Menghapus webhook
 *
 * Skrip ini hanya memanggil API Telegram, jadi boleh dijalankan dari
 * komputer Anda sendiri (tidak harus di server hosting).
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Script ini hanya boleh dijalankan melalui terminal.');
}

$perintah = $argv[1] ?? '';

if ($perintah === 'secret') {
    echo bin2hex(random_bytes(32)) . "\n";
    exit(0);
}

if (!extension_loaded('curl')) {
    exit("Ekstensi cURL PHP belum aktif.\n");
}

$config = require __DIR__ . '/config/telegram.php';
$botToken = $config['bot_token'] ?? '';
$secret = $config['webhook_secret'] ?? '';

if ($botToken === '' || $botToken === 'MASUKKAN_TOKEN_API_BOT_KAMU') {
    exit("bot_token di config/telegram.php belum diatur.\n");
}

function panggilTelegram($method, $params = [])
{
    global $botToken;

    $ch = curl_init("https://api.telegram.org/bot{$botToken}/{$method}");

    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $params,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 30
    ]);

    $response = curl_exec($ch);
    $error = curl_error($ch);
    curl_close($ch);

    if ($response === false) {
        exit("Gagal terhubung ke Telegram: {$error}\n");
    }

    return json_decode($response, true);
}

switch ($perintah) {
    case 'set':
        $url = $argv[2] ?? '';

        if (strpos($url, 'https://') !== 0) {
            exit("URL harus diawali https:// (Telegram menolak HTTP).\n");
        }

        if (!preg_match('/^[A-Za-z0-9_-]{16,256}$/', $secret)) {
            exit(
                "webhook_secret belum valid. Isi dengan 16-256 karakter "
                . "(huruf, angka, _ atau -).\n"
                . "Buat otomatis dengan: php set_webhook.php secret\n"
            );
        }

        $hasil = panggilTelegram('setWebhook', [
            'url' => $url,
            'secret_token' => $secret,
            'allowed_updates' => json_encode(['message']),
            'max_connections' => 10,
            'drop_pending_updates' => 'true'
        ]);

        echo ($hasil['ok'] ?? false)
            ? "Webhook berhasil didaftarkan:\n{$url}\n"
            : "Gagal: " . ($hasil['description'] ?? 'tidak diketahui') . "\n";
        break;

    case 'info':
        $hasil = panggilTelegram('getWebhookInfo');
        $info = $hasil['result'] ?? [];

        echo "URL webhook     : " . ($info['url'] ?: '(belum diatur)') . "\n";
        echo "Pesan tertunda  : " . ($info['pending_update_count'] ?? 0) . "\n";

        if (!empty($info['last_error_message'])) {
            echo "Error terakhir  : " . $info['last_error_message'] . "\n";
            echo "Waktu error     : "
                . date('Y-m-d H:i:s', $info['last_error_date'] ?? time()) . "\n";
        } else {
            echo "Error terakhir  : (tidak ada)\n";
        }
        break;

    case 'delete':
        $hasil = panggilTelegram('deleteWebhook');

        echo ($hasil['ok'] ?? false)
            ? "Webhook dihapus.\n"
            : "Gagal: " . ($hasil['description'] ?? 'tidak diketahui') . "\n";
        break;

    default:
        echo "Perintah:\n"
            . "  php set_webhook.php secret\n"
            . "  php set_webhook.php set https://domainanda.com/telegram_webhook.php\n"
            . "  php set_webhook.php info\n"
            . "  php set_webhook.php delete\n";
}

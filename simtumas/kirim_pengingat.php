<?php

date_default_timezone_set('Asia/Jakarta');

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Jalankan skrip ini melalui terminal.\n");
}

require_once __DIR__ . '/config/database.php';

$config = require __DIR__ . '/config/telegram.php';
$botToken = $config['bot_token'] ?? '';

if (
    $botToken === '' ||
    $botToken === 'MASUKKAN_TOKEN_API_BOT_KAMU'
) {
    exit("Token bot Telegram belum dikonfigurasi.\n");
}

if (!extension_loaded('curl')) {
    exit("Ekstensi cURL PHP belum aktif.\n");
}

/*
 * ===================== PENGATURAN PENGINGAT =====================
 * Tentukan kapan pengingat dikirim. Pilihan yang diizinkan hanya
 * angka 24 dan 3 (jam sebelum tenggat):
 *
 *   [24]      SATU kali: saat tenggat sudah kurang dari 24 jam.  (bawaan)
 *   [3]       SATU kali: saat tenggat sudah kurang dari 3 jam.
 *   [24, 3]   DUA kali : kurang dari 24 jam, lalu kurang dari 3 jam.
 *
 * Mengubah pengaturan ini tidak perlu mengubah jadwal cron.
 * ================================================================
 */
$jamPengingat = [24];

// Validasi pengaturan: hanya 24 dan 3 yang dipakai.
$jamPengingat = array_values(array_unique(array_filter(
    array_map('intval', $jamPengingat),
    function ($jam) {
        return $jam === 24 || $jam === 3;
    }
)));

if (!$jamPengingat) {
    $jamPengingat = [24];
}

sort($jamPengingat);
$jamTerjauh = max($jamPengingat);
$hanyaSekali = count($jamPengingat) === 1;

// Mengirim pesan menggunakan Telegram Bot API.
function kirimPesanTelegram($chatId, $pesan)
{
    global $botToken;

    $url = "https://api.telegram.org/bot{$botToken}/sendMessage";

    $ch = curl_init($url);

    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => [
            'chat_id' => $chatId,
            'text' => $pesan
        ],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 20
    ]);

    $response = curl_exec($ch);
    $error = curl_error($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    curl_close($ch);

    if ($response === false) {
        error_log("Telegram cURL error: " . $error);
        return false;
    }

    $data = json_decode($response, true);

    if (
        $httpCode !== 200 ||
        !is_array($data) ||
        empty($data['ok'])
    ) {
        error_log("Telegram API gagal: HTTP " . $httpCode);
        return false;
    }

    return true;
}

echo "SIMTUMAS - Pengiriman pengingat tugas\n";
echo "Waktu: " . date('Y-m-d H:i:s') . "\n";
echo "Mode: " . ($hanyaSekali ? 'satu kali' : 'dua kali')
    . " (" . implode(', ', $jamPengingat) . " jam sebelum tenggat)\n\n";

// Cari tugas yang tenggatnya masih dalam jendela pengingat.
$sql = "
    SELECT
        t.id,
        t.mahasiswa_id,
        t.nama_tugas,
        t.tenggat_waktu,
        t.status,
        m.nama,
        m.telegram_chat_id,
        TIMESTAMPDIFF(MINUTE, NOW(), t.tenggat_waktu) AS sisa_menit
    FROM tugas t
    INNER JOIN mahasiswa m
        ON m.id = t.mahasiswa_id
    WHERE t.status IN ('belum dikerjakan', 'sedang dikerjakan')
      AND t.tenggat_waktu > NOW()
      AND t.tenggat_waktu <= DATE_ADD(NOW(), INTERVAL " . (int) $jamTerjauh . " HOUR)
      AND m.telegram_chat_id IS NOT NULL
      AND m.telegram_chat_id <> ''
    ORDER BY t.tenggat_waktu ASC
";

$stmt = $pdo->query($sql);
$tugasList = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (!$tugasList) {
    echo "Tidak ada tugas yang perlu diingatkan.\n";
    exit;
}

foreach ($tugasList as $tugas) {
    $tugasId = (int) $tugas['id'];
    $sisaMenit = max(0, (int) $tugas['sisa_menit']);

    // Pilih ambang terkecil yang masih memenuhi sisa waktu.
    $jam = $jamTerjauh;

    foreach ($jamPengingat as $ambang) {
        if ($sisaMenit <= $ambang * 60) {
            $jam = $ambang;
            break;
        }
    }

    $jenis = $jam . '_jam';

    // Periksa apakah pengingat sudah pernah dikirim.
    if ($hanyaSekali) {
        // Mode satu kali: jenis pengingat apa pun yang sudah tercatat
        // berarti tugas ini sudah pernah diingatkan.
        $cek = $pdo->prepare(
            "SELECT id
             FROM telegram_reminders
             WHERE tugas_id = :tugas_id
             LIMIT 1"
        );

        $cek->execute([':tugas_id' => $tugasId]);
    } else {
        $cek = $pdo->prepare(
            "SELECT id
             FROM telegram_reminders
             WHERE tugas_id = :tugas_id
               AND jenis_pengingat = :jenis
             LIMIT 1"
        );

        $cek->execute([
            ':tugas_id' => $tugasId,
            ':jenis' => $jenis
        ]);
    }

    if ($cek->fetch()) {
        echo "Dilewati: tugas #{$tugasId} sudah pernah diingatkan.\n";
        continue;
    }

    $tenggat = date(
        'd-m-Y H:i',
        strtotime($tugas['tenggat_waktu'])
    );

    $sisaJam = intdiv($sisaMenit, 60);
    $sisaMnt = $sisaMenit % 60;
    $sisaTeks = $sisaJam > 0
        ? "{$sisaJam} jam {$sisaMnt} menit"
        : "{$sisaMnt} menit";

    if ($jam <= 3) {
        $keterangan = "Tenggat tugas kurang dari {$jam} jam lagi!";
    } else {
        $keterangan = "Tenggat tugas kurang dari {$jam} jam lagi.";
    }

    $pesan = "PENGINGAT TUGAS SIMTUMAS\n\n"
        . "Halo, {$tugas['nama']}!\n"
        . "{$keterangan}\n\n"
        . "Nama tugas: {$tugas['nama_tugas']}\n"
        . "Tenggat: {$tenggat}\n"
        . "Sisa waktu: sekitar {$sisaTeks}\n"
        . "Status: {$tugas['status']}\n\n"
        . "Jangan lupa menyelesaikan tugasmu tepat waktu.";

    echo "Mengirim pengingat tugas #{$tugasId} "
        . "({$jenis})... ";

    $berhasil = kirimPesanTelegram(
        $tugas['telegram_chat_id'],
        $pesan
    );

    if (!$berhasil) {
        echo "GAGAL. Pengingat tidak dicatat.\n";
        continue;
    }

    // Catat hanya setelah Telegram mengonfirmasi keberhasilan.
    try {
        $catat = $pdo->prepare(
            "INSERT INTO telegram_reminders
                (tugas_id, jenis_pengingat)
             VALUES
                (:tugas_id, :jenis)"
        );

        $catat->execute([
            ':tugas_id' => $tugasId,
            ':jenis' => $jenis
        ]);

        echo "BERHASIL.\n";

    } catch (PDOException $e) {
        error_log(
            "Gagal mencatat pengingat tugas #{$tugasId}: "
            . $e->getMessage()
        );

        echo "Pesan terkirim, tetapi pencatatan gagal. "
            . "Periksa tabel telegram_reminders.\n";
    }
}

echo "\nPemeriksaan selesai.\n";

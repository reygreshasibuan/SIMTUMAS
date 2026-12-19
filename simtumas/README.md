# SIMTUMAS

Sistem informasi manajemen tugas mahasiswa berbasis **PHP native + MySQL**,
dengan reset password via email (PHPMailer) dan pengingat tugas via bot Telegram.

## Kebutuhan
- PHP 8.1+ (ekstensi: `pdo_mysql`, `curl`, `mbstring`, `openssl`)
- MySQL / MariaDB
- Composer

## Instalasi
1. Clone repositori ini, lalu masuk ke foldernya.
2. Pasang dependensi:
   ```bash
   composer install
   ```
3. Salin file konfigurasi, lalu isi dengan data Anda sendiri:
   ```bash
   cp config/database.example.php config/database.php
   cp config/mail.example.php     config/mail.php
   cp config/telegram.example.php config/telegram.php
   ```
4. Buat database MySQL dan impor skema/tabel proyek ini.
5. Jalankan di server lokal (XAMPP/Laragon) atau upload ke hosting.

## Integrasi Telegram

Fitur Telegram terdiri dari tiga bagian:

| File | Fungsi | Cara menjalankan |
|---|---|---|
| `mahasiswa/hubungkan_telegram.php` | Membuat kode penghubung | Halaman web biasa |
| `telegram_webhook.php` | Menerima pesan dari Telegram dan menghubungkan akun | **Webhook** (untuk hosting) |
| `kirim_pengingat.php` | Mengirim pengingat tenggat tugas | **Cron job** |

`telegram_bot.php` adalah versi *long polling* (loop tanpa henti) yang **hanya untuk
pengembangan lokal**. Jangan dipakai di hosting.

### Di hosting (cPanel)
1. Pastikan situs sudah HTTPS (AutoSSL di cPanel).
2. Buat rahasia webhook, lalu isi `webhook_secret` di `config/telegram.php`:
   ```bash
   php set_webhook.php secret
   ```
3. Daftarkan webhook (cukup sekali, boleh dari komputer sendiri):
   ```bash
   php set_webhook.php set https://domainanda.com/telegram_webhook.php
   php set_webhook.php info      # cek status, harus tanpa "Error terakhir"
   ```
4. Tambahkan Cron Job di cPanel (mis. tiap 15 menit) untuk pengingat:
   ```
   */15 * * * * /usr/local/bin/php /home/USERNAME_CPANEL/public_html/kirim_pengingat.php
   ```

### Di lokal
Jalankan `php telegram_bot.php` dengan token bot **khusus pengembangan**
(jangan token yang webhook-nya sedang aktif, karena `getUpdates` dan webhook tidak bisa dipakai bersamaan).

## Keamanan
File `config/database.php`, `config/mail.php`, dan `config/telegram.php`
**tidak** disertakan di repositori (lihat `.gitignore`). Jangan pernah meng-commit
password database, App Password email, maupun token bot.

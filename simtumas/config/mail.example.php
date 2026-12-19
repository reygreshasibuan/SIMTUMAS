<?php

// Salin file ini menjadi mail.php lalu isi dengan data SMTP Anda.
// Untuk Gmail, gunakan "App Password" (bukan password akun biasa).
return [
    'host'       => 'smtp.gmail.com',
    'username'   => 'EMAIL_PENGIRIM@gmail.com',
    'password'   => 'APP_PASSWORD_GMAIL',
    'port'       => 587,
    'from_email' => 'EMAIL_PENGIRIM@gmail.com',
    'from_name'  => 'SIMTUMAS',

    // Alamat situs (tanpa garis miring di akhir), dipakai untuk tautan reset password.
    'base_url'   => 'https://domainanda.com'
];

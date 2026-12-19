<?php
session_start();

// Pengguna yang sudah masuk langsung menuju dashboard.
if (!empty($_SESSION['mahasiswa_id'])) {
    header('Location: mahasiswa/dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#ffffff">
    <title>SIMTUMAS - Sistem Informasi Manajemen Tugas Mahasiswa</title>

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        html, body {
            width: 100%;
            min-height: 100%;
        }

        body {
            min-height: 100vh;
            font-family: Arial, Helvetica, sans-serif;
            background: #ffffff;
            color: #111111;
        }

        .landing-page {
            width: 100%;
            min-height: 100vh;
            display: grid;
            grid-template-columns: minmax(0, 1.08fr) minmax(320px, 0.92fr);
            align-items: center;
            gap: clamp(24px, 4vw, 64px);
            padding: clamp(24px, 4vw, 64px);
            overflow: hidden;
        }

        .illustration {
            display: flex;
            align-items: center;
            justify-content: center;
            min-width: 0;
            height: 100%;
        }

        .illustration img {
            display: block;
            width: 100%;
            max-width: 680px;
            max-height: 84vh;
            object-fit: contain;
            object-position: center;
        }

        .welcome-panel {
            width: 100%;
            max-width: 520px;
            justify-self: center;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: clamp(28px, 4vw, 48px);
            padding: 24px 12px;
        }

        .brand-logo {
            display: flex;
            justify-content: center;
            align-items: center;
            width: 100%;
        }

        .brand-logo img {
            display: block;
            width: min(100%, 440px);
            max-height: 390px;
            object-fit: contain;
        }

        .action-buttons {
            width: min(100%, 310px);
            display: flex;
            flex-direction: column;
            gap: clamp(22px, 4vw, 40px);
        }

        .action-button {
            width: 100%;
            min-height: 76px;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 14px 24px;
            background: #dedede;
            color: #080808;
            text-decoration: none;
            font-size: clamp(22px, 2.8vw, 34px);
            font-weight: 400;
            letter-spacing: 0.5px;
            border: 2px solid transparent;
            border-radius: 0;
            transition: background-color 0.2s ease,
                        color 0.2s ease,
                        transform 0.2s ease,
                        border-color 0.2s ease;
        }

        .action-button:hover {
            background: #1e4779;
            color: #ffffff;
            border-color: #1e4779;
            transform: translateY(-3px);
        }

        .action-button:focus-visible {
            outline: 3px solid #1e4779;
            outline-offset: 4px;
        }

        /* Laptop dengan tinggi layar yang relatif pendek */
        @media (max-height: 700px) and (min-width: 769px) {
            .landing-page {
                padding-top: 20px;
                padding-bottom: 20px;
            }

            .illustration img {
                max-height: 88vh;
            }

            .brand-logo img {
                max-height: 270px;
            }

            .welcome-panel {
                gap: 22px;
            }

            .action-button {
                min-height: 62px;
            }

            .action-buttons {
                gap: 20px;
            }
        }

        /* Tablet dan layar ponsel */
        @media (max-width: 768px) {
            .landing-page {
                min-height: 100svh;
                grid-template-columns: 1fr;
                grid-template-rows: auto 1fr;
                gap: 8px;
                padding: 24px 20px 36px;
                overflow: visible;
            }

            .illustration {
                height: auto;
                min-height: 0;
            }

            .illustration img {
                width: min(100%, 470px);
                max-height: 43svh;
            }

            .welcome-panel {
                max-width: 420px;
                gap: 24px;
                padding: 8px 0 0;
            }

            .brand-logo img {
                width: min(78%, 300px);
                max-height: 220px;
            }

            .action-buttons {
                width: min(100%, 300px);
                gap: 18px;
            }

            .action-button {
                min-height: 60px;
                font-size: clamp(21px, 5vw, 28px);
            }
        }

        /* Ponsel dengan layar kecil */
        @media (max-width: 380px) {
            .landing-page {
                padding: 18px 16px 28px;
                gap: 4px;
            }

            .illustration img {
                max-height: 38svh;
            }

            .welcome-panel {
                gap: 18px;
            }

            .brand-logo img {
                width: min(76%, 240px);
                max-height: 175px;
            }

            .action-buttons {
                gap: 14px;
            }

            .action-button {
                min-height: 54px;
                font-size: 21px;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .action-button {
                transition: none;
            }

            .illustration img,
            .brand-logo img,
            .action-button {
                animation: none;
            }
        }

        /* ===== Animasi masuk (hanya saat halaman dibuka) ===== */
        @keyframes masukKiri {
            from { opacity: 0; transform: translateX(-60px); }
            to   { opacity: 1; transform: translateX(0); }
        }

        @keyframes pantul {
            0%   { opacity: 0; transform: scale(0.6); }
            60%  { opacity: 1; transform: scale(1.05); }
            100% { transform: scale(1); }
        }

        @keyframes naik {
            from { opacity: 0; transform: translateY(32px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        .illustration img {
            animation: masukKiri 0.9s cubic-bezier(0.22, 1, 0.36, 1) backwards;
        }

        .brand-logo img {
            animation: pantul 0.8s cubic-bezier(0.34, 1.56, 0.64, 1) 0.25s backwards;
        }

        .action-button {
            animation: naik 0.7s cubic-bezier(0.22, 1, 0.36, 1) backwards;
        }

        .action-button:nth-child(1) { animation-delay: 0.55s; }
        .action-button:nth-child(2) { animation-delay: 0.7s; }
    </style>
</head>
<body>
    <main class="landing-page">
        <section class="illustration" aria-label="Ilustrasi mahasiswa wisuda">
            <!-- Ganti alamat file ini sesuai lokasi dan nama gambar ilustrasi milikmu. -->
            <img
                src="assets/img/banner.png"
                alt="Ilustrasi dua mahasiswa yang telah menyelesaikan pendidikan"
            >
        </section>

        <section class="welcome-panel" aria-label="Menu utama SIMTUMAS">
            <div class="brand-logo">
                <!-- Ganti alamat file ini sesuai lokasi dan nama logo SIMTUMAS milikmu. -->
                <img src="assets/img/logo.png" alt="Logo SIMTUMAS">
            </div>

            <nav class="action-buttons" aria-label="Navigasi akun">
                <a class="action-button" href="auth/registrasi.php">DAFTAR</a>
                <a class="action-button" href="auth/login.php">LOGIN</a>
            </nav>
        </section>
    </main>
</body>
</html>
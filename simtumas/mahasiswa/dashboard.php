<?php
session_start();
date_default_timezone_set('Asia/Jakarta');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

require_login();

$mahasiswaId = (int) $_SESSION['mahasiswa_id'];

// Batas waktu dihitung menggunakan waktu lokal Indonesia.
$sekarang = new DateTimeImmutable('now');
$waktuSekarang = $sekarang->format('Y-m-d H:i:s');
$batas24Jam = $sekarang->modify('+24 hours')->format('Y-m-d H:i:s');

// Statistik tugas milik mahasiswa yang login.
$sqlStatistik = "
    SELECT
        COUNT(*) AS total_tugas,
        COALESCE(SUM(CASE WHEN status = 'selesai' THEN 1 ELSE 0 END), 0) AS tugas_selesai,
        COALESCE(SUM(CASE WHEN status <> 'selesai' THEN 1 ELSE 0 END), 0) AS tugas_belum_selesai,
        COALESCE(SUM(
            CASE
                WHEN status <> 'selesai'
                 AND tenggat_waktu >= :sekarang_dekat
                 AND tenggat_waktu <= :batas_dekat
                THEN 1 ELSE 0
            END
        ), 0) AS mendekati_tenggat,
        COALESCE(SUM(
            CASE
                WHEN status <> 'selesai'
                 AND tenggat_waktu < :sekarang_terlambat
                THEN 1 ELSE 0
            END
        ), 0) AS tugas_terlambat
    FROM tugas
    WHERE mahasiswa_id = :mahasiswa_id
";

$stmt = $pdo->prepare($sqlStatistik);
$stmt->execute([
    'sekarang_dekat'     => $waktuSekarang,
    'batas_dekat'        => $batas24Jam,
    'sekarang_terlambat' => $waktuSekarang,
    'mahasiswa_id'       => $mahasiswaId
]);
$statistik = $stmt->fetch();

// Semua tenggat tugas yang belum selesai, untuk ditandai pada kalender.
$stmt = $pdo->prepare("
    SELECT nama_tugas, tenggat_waktu
    FROM tugas
    WHERE mahasiswa_id = :mahasiswa_id
      AND status <> 'selesai'
    ORDER BY tenggat_waktu ASC
");
$stmt->execute(['mahasiswa_id' => $mahasiswaId]);

$tenggatKalender = [];
foreach ($stmt->fetchAll() as $baris) {
    $dt = new DateTimeImmutable($baris['tenggat_waktu']);
    $tenggatKalender[$dt->format('Y-m-d')][] = [
        'nama' => $baris['nama_tugas'],
        'jam'  => $dt->format('H:i'),
    ];
}

$namaMahasiswa = $_SESSION['mahasiswa_nama'] ?? 'Mahasiswa';
$jumlahDekat   = (int) $statistik['mendekati_tenggat'];
$jumlahLambat  = (int) $statistik['tugas_terlambat'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - SIMTUMAS</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&family=Rajdhani:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <script>
        // Terapkan tema tersimpan sebelum halaman tampil (hindari kedipan).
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

<header class="topbar">
    <div class="topbar-inner">
        <a class="brand" href="dashboard.php">
            <svg class="brand-logo" viewBox="0 0 80 64" fill="none" aria-hidden="true">
                <path d="M40 4 4 20l36 16 36-16L40 4Z" fill="#2a5a9e"/>
                <path d="M18 30v14c0 6 10 12 22 12s22-6 22-12V30L40 42 18 30Z" fill="#1f4a86"/>
                <path d="m30 38 9 9 26-30" stroke="#3b82d6" stroke-width="7" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            <span>
                <span class="brand-name">SIMTUMAS</span>
                <span class="brand-sub">Sistem Manajemen Tugas Mahasiswa</span>
            </span>
        </a>

        <form class="search" action="tugas.php" method="GET" role="search">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true">
                <circle cx="10.5" cy="10.5" r="7"/><path d="m16 16 5 5"/>
            </svg>
            <input type="search" name="q" placeholder="Cari judul tugas, mata kuliah..."
                   aria-label="Cari judul tugas atau mata kuliah">
        </form>

        <div class="topbar-actions">
            <a href="hubungkan_telegram.php" class="icon-btn icon-telegram"
               aria-label="Hubungkan akun Telegram" title="Hubungkan Telegram">
                <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path d="M11.944 0A12 12 0 0 0 0 12a12 12 0 0 0 12 12 12 12 0 0 0 12-12A12 12 0 0 0 12 0a12 12 0 0 0-.056 0zm4.962 7.224c.1-.002.321.023.465.14a.506.506 0 0 1 .171.325c.016.093.036.306.02.472-.18 1.898-.962 6.502-1.36 8.627-.168.9-.499 1.201-.82 1.23-.696.065-1.225-.46-1.9-.902-1.056-.693-1.653-1.124-2.678-1.8-1.185-.78-.417-1.21.258-1.91.177-.184 3.247-2.977 3.307-3.23.007-.032.014-.15-.056-.212s-.174-.041-.249-.024c-.106.024-1.793 1.14-5.061 3.345-.48.33-.913.49-1.302.48-.428-.008-1.252-.241-1.865-.44-.752-.245-1.349-.374-1.297-.789.027-.216.325-.437.893-.663 3.498-1.524 5.83-2.529 6.998-3.014 3.332-1.386 4.025-1.627 4.476-1.635z"/>
                </svg>
            </a>

            <button type="button" class="icon-btn" id="tombolTema" aria-label="Ganti tema terang/gelap">
                <svg class="theme-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="4"/>
                    <path d="M12 2v3M12 19v3M2 12h3M19 12h3M4.9 4.9l2.1 2.1M17 17l2.1 2.1M4.9 19.1 7 17M17 7l2.1-2.1"/>
                </svg>
                <svg class="theme-moon" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path d="M21 13.5A9 9 0 1 1 10.5 3a7 7 0 0 0 10.5 10.5Z"/>
                </svg>
            </button>

            <details class="user-menu">
                <summary aria-label="Menu pengguna">
                    <span class="avatar">
                        <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <circle cx="12" cy="8" r="4.5"/><path d="M3 21c0-5 4-7.5 9-7.5s9 2.5 9 7.5Z"/>
                        </svg>
                    </span>
                    <span class="user-name"><?= e($namaMahasiswa) ?></span>
                </summary>
                <div class="user-dropdown">
                    <form action="../auth/logout.php" method="POST">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <button type="submit">Logout</button>
                    </form>
                </div>
            </details>
        </div>
    </div>
</header>

<main class="page">

    <section class="banner">
        <h1>Selesaikan Tugasmu, <?= e($namaMahasiswa) ?>!</h1>
        <p>
            <?php if ($jumlahDekat > 0): ?>
                Kamu memiliki <?= $jumlahDekat ?> tugas mendekati tenggat waktu. Segera selesaikan!
            <?php elseif ($jumlahLambat > 0): ?>
                Kamu memiliki <?= $jumlahLambat ?> tugas yang sudah lewat tenggat. Segera selesaikan!
            <?php else: ?>
                Tidak ada tugas yang mendekati tenggat waktu. Tetap semangat!
            <?php endif; ?>
        </p>
    </section>

    <section class="stats" aria-label="Ringkasan tugas">
        <article class="stat stat-total">
            <p>Total tugas</p>
            <strong><?= (int) $statistik['total_tugas'] ?></strong>
        </article>
        <article class="stat stat-pending">
            <p>Belum selesai</p>
            <strong><?= (int) $statistik['tugas_belum_selesai'] ?></strong>
        </article>
        <article class="stat stat-deadline">
            <p>Deadline</p>
            <strong><?= $jumlahDekat ?></strong>
        </article>
        <article class="stat stat-done">
            <p>Tugas selesai</p>
            <strong><?= (int) $statistik['tugas_selesai'] ?></strong>
        </article>
    </section>

    <div class="main-grid">
        <nav class="menu" aria-label="Menu utama">
            <a href="mata_kuliah.php?aksi=tambah" class="menu-link">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 4v16M4 12h16"/></svg>
                <span>Tambah mata kuliah</span>
            </a>
            <a href="mata_kuliah.php" class="menu-link">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M9 6h12M9 12h12M9 18h12"/><circle cx="4" cy="6" r="1"/><circle cx="4" cy="12" r="1"/><circle cx="4" cy="18" r="1"/></svg>
                <span>Daftar mata kuliah</span>
            </a>
            <a href="tugas.php?aksi=tambah" class="menu-link">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 4v16M4 12h16"/></svg>
                <span>Tambah tugas</span>
            </a>
            <a href="tugas.php" class="menu-link">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M9 6h12M9 12h12M9 18h12"/><circle cx="4" cy="6" r="1"/><circle cx="4" cy="12" r="1"/><circle cx="4" cy="18" r="1"/></svg>
                <span>Daftar tugas</span>
            </a>
        </nav>

        <section class="calendar" aria-label="Kalender tenggat tugas">
            <div class="cal-head">
                <button type="button" class="cal-nav" id="calPrev" aria-label="Bulan sebelumnya">&lsaquo;</button>
                <h2 class="cal-title" id="calTitle">Kalender</h2>
                <button type="button" class="cal-nav" id="calNext" aria-label="Bulan berikutnya">&rsaquo;</button>
            </div>
            <div class="cal-grid" id="calGrid"></div>
            <div class="cal-detail" id="calDetail" aria-live="polite">
            </div>
        </section>
    </div>
</main>

<script>
// ----- Ganti tema -----
document.getElementById('tombolTema').addEventListener('click', function () {
    var root = document.documentElement;
    var gelap = root.getAttribute('data-theme') === 'dark';
    if (gelap) { root.removeAttribute('data-theme'); } else { root.setAttribute('data-theme', 'dark'); }
    try { localStorage.setItem('simtumas-tema', gelap ? 'light' : 'dark'); } catch (e) {}
});

// ----- Kalender -----
(function () {
    var tenggat = <?= json_encode($tenggatKalender, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    var bulanNama = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    var hariNama = ['Sen','Sel','Rab','Kam','Jum','Sab','Min'];
    var sekarang = new Date(<?= (int) $sekarang->format('Y') ?>, <?= (int) $sekarang->format('n') - 1 ?>, <?= (int) $sekarang->format('j') ?>);
    var tampil = new Date(sekarang.getFullYear(), sekarang.getMonth(), 1);
    var grid = document.getElementById('calGrid');
    var judul = document.getElementById('calTitle');
    var detail = document.getElementById('calDetail');

    function pad(n) { return n < 10 ? '0' + n : '' + n; }

    function teks(str) {
        var s = document.createElement('span');
        s.textContent = str;
        return s.innerHTML;
    }

    function gambar() {
        var th = tampil.getFullYear(), bl = tampil.getMonth();
        judul.textContent = bulanNama[bl] + ' ' + th;
        grid.innerHTML = '';

        hariNama.forEach(function (h) {
            var d = document.createElement('div');
            d.className = 'cal-dow';
            d.textContent = h;
            grid.appendChild(d);
        });

        var awal = (new Date(th, bl, 1).getDay() + 6) % 7; // Senin = 0
        var jumlah = new Date(th, bl + 1, 0).getDate();

        for (var i = 0; i < awal; i++) {
            var kosong = document.createElement('div');
            kosong.className = 'cal-day empty';
            grid.appendChild(kosong);
        }

        for (var tgl = 1; tgl <= jumlah; tgl++) {
            var kunci = th + '-' + pad(bl + 1) + '-' + pad(tgl);
            var tombol = document.createElement('button');
            tombol.type = 'button';
            tombol.className = 'cal-day';
            tombol.textContent = tgl;

            var cur = new Date(th, bl, tgl);
            if (cur.getTime() === sekarang.getTime()) tombol.classList.add('today');

            if (tenggat[kunci]) {
                tombol.classList.add('has-task');
                if (cur < sekarang) tombol.classList.add('has-late');
                tombol.setAttribute('aria-label', tgl + ' ' + bulanNama[bl] + ', ' + tenggat[kunci].length + ' tugas');
                tombol.addEventListener('click', (function (k, t, b) {
                    return function () {
                        var lama = grid.querySelector('.selected');
                        if (lama) lama.classList.remove('selected');
                        t.classList.add('selected');
                        var html = '<strong>' + b + '</strong><ul>';
                        tenggat[k].forEach(function (x) {
                            html += '<li>' + teks(x.jam) + ' &ndash; ' + teks(x.nama) + '</li>';
                        });
                        detail.innerHTML = html + '</ul>';
                    };
                })(kunci, tombol, tgl + ' ' + bulanNama[bl] + ' ' + th));
            }
            grid.appendChild(tombol);
        }
    }

    document.getElementById('calPrev').addEventListener('click', function () {
        tampil = new Date(tampil.getFullYear(), tampil.getMonth() - 1, 1); gambar();
    });
    document.getElementById('calNext').addEventListener('click', function () {
        tampil = new Date(tampil.getFullYear(), tampil.getMonth() + 1, 1); gambar();
    });
    gambar();
})();
</script>
</body>
</html>
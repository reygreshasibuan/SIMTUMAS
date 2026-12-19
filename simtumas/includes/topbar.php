<?php
/**
 * Header bersama (logo, pencarian, tema, Telegram, menu pengguna).
 * Variabel yang dibaca: $namaMahasiswa dan $nilaiCari (opsional).
 */
$namaMahasiswa = $namaMahasiswa ?? ($_SESSION['mahasiswa_nama'] ?? 'Mahasiswa');
$nilaiCari = $nilaiCari ?? '';
?>
<script>
    // Terapkan tema tersimpan (samakan dengan dashboard).
    try {
        if (localStorage.getItem('simtumas-tema') === 'dark') {
            document.documentElement.setAttribute('data-theme', 'dark');
        }
    } catch (e) {}
</script>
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
            <input type="search" name="q" value="<?= e($nilaiCari) ?>"
                   placeholder="Cari judul tugas, mata kuliah..."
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
<script>
    document.getElementById('tombolTema').addEventListener('click', function () {
        var root = document.documentElement;
        var gelap = root.getAttribute('data-theme') === 'dark';
        if (gelap) { root.removeAttribute('data-theme'); } else { root.setAttribute('data-theme', 'dark'); }
        try { localStorage.setItem('simtumas-tema', gelap ? 'light' : 'dark'); } catch (e) {}
    });
</script>
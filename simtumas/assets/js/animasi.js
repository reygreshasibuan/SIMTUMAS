/**
 * SIMTUMAS - Pendukung animasi
 *
 * Fitur:
 * 1. Angka statistik dashboard menghitung naik dari 0
 * 2. Baris tabel muncul bertahap
 * 3. Perpindahan tema terang/gelap yang halus + ikon berputar
 * 4. Transisi halus saat berpindah halaman
 *
 * Semua fitur hanya pelengkap tampilan. Jika JavaScript mati,
 * website tetap berfungsi normal.
 */
(function () {
    'use strict';

    var kurangiGerak = window.matchMedia &&
        window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    /* ---------- 1. Angka statistik menghitung naik ---------- */
    function initHitungNaik() {
        if (kurangiGerak) {
            return;
        }

        var angka = document.querySelectorAll('.stat strong');

        Array.prototype.forEach.call(angka, function (el, index) {
            var tujuan = parseInt(el.textContent, 10);

            if (isNaN(tujuan) || tujuan <= 0) {
                return;
            }

            var durasi = 900;
            var tunda = 350 + index * 100;
            var mulai = null;

            el.textContent = '0';

            function langkah(waktu) {
                if (mulai === null) {
                    mulai = waktu;
                }

                var progres = Math.min((waktu - mulai) / durasi, 1);
                var halus = 1 - Math.pow(1 - progres, 3); // easeOutCubic

                el.textContent = String(Math.round(tujuan * halus));

                if (progres < 1) {
                    window.requestAnimationFrame(langkah);
                } else {
                    el.textContent = String(tujuan);
                }
            }

            window.setTimeout(function () {
                window.requestAnimationFrame(langkah);
            }, tunda);
        });
    }

    /* ---------- 2. Baris tabel muncul bertahap ---------- */
    function initBarisTabel() {
        var baris = document.querySelectorAll('.tabel-daftar tbody tr');

        Array.prototype.forEach.call(baris, function (tr, index) {
            // Dibatasi agar daftar panjang tidak terasa lambat
            tr.style.setProperty('--i', Math.min(index, 12));
        });
    }

    /* ---------- 3. Tema terang / gelap ---------- */
    function initTema() {
        var tombol = document.getElementById('tombolTema');

        if (!tombol) {
            return;
        }

        tombol.addEventListener('click', function () {
            var root = document.documentElement;

            root.classList.add('ganti-tema');
            window.setTimeout(function () {
                root.classList.remove('ganti-tema');
            }, 600);

            if (!kurangiGerak) {
                tombol.classList.remove('putar');
                // Memaksa reflow agar animasi bisa diulang
                void tombol.offsetWidth;
                tombol.classList.add('putar');
            }
        });

        tombol.addEventListener('animationend', function () {
            tombol.classList.remove('putar');
        });
    }

    /* ---------- 4. Transisi saat berpindah halaman ---------- */
    function initTransisiHalaman() {
        if (kurangiGerak) {
            return;
        }

        document.addEventListener('click', function (e) {
            if (
                e.defaultPrevented ||
                e.button !== 0 ||
                e.metaKey || e.ctrlKey || e.shiftKey || e.altKey
            ) {
                return;
            }

            var a = e.target.closest ? e.target.closest('a[href]') : null;

            if (!a) {
                return;
            }

            var href = a.getAttribute('href');

            if (
                !href ||
                href.charAt(0) === '#' ||
                /^(mailto:|tel:|javascript:)/i.test(href) ||
                a.target === '_blank' ||
                a.hasAttribute('download') ||
                a.origin !== window.location.origin
            ) {
                return;
            }

            e.preventDefault();
            document.body.classList.add('halaman-keluar');

            window.setTimeout(function () {
                window.location.href = a.href;
            }, 190);
        });

        // Tombol "kembali" browser: pastikan halaman tidak tetap transparan
        window.addEventListener('pageshow', function () {
            document.body.classList.remove('halaman-keluar');
        });
    }

    function mulai() {
        initHitungNaik();
        initBarisTabel();
        initTema();
        initTransisiHalaman();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', mulai);
    } else {
        mulai();
    }
})();

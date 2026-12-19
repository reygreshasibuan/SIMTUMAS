/**
 * SIMTUMAS - Interaksi halaman autentikasi
 *
 * Fitur:
 * 1. Tombol tampilkan / sembunyikan password
 * 2. Validasi konfirmasi password secara langsung
 * 3. Mencegah formulir terkirim dua kali
 * 4. Merapikan spasi pada kolom email
 *
 * Semua fitur hanya pelengkap. Validasi utama tetap dilakukan di server (PHP).
 */
(function () {
    'use strict';

    var ICON_EYE =
        '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" ' +
        'stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' +
        '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>' +
        '<circle cx="12" cy="12" r="3"/></svg>';

    var ICON_EYE_OFF =
        '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" ' +
        'stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' +
        '<path d="M17.94 17.94A10.94 10.94 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/>' +
        '<path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/>' +
        '<path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"/>' +
        '<line x1="1" y1="1" x2="23" y2="23"/></svg>';

    /* ---------- 1. Tampilkan / sembunyikan password ---------- */
    function initPasswordToggle() {
        var wrappers = document.querySelectorAll('.password-field');

        Array.prototype.forEach.call(wrappers, function (wrapper) {
            var input = wrapper.querySelector('input');
            if (!input) {
                return;
            }

            var button = document.createElement('button');
            button.type = 'button';
            button.className = 'toggle-password';
            button.setAttribute('aria-label', 'Tampilkan password');
            button.setAttribute('aria-pressed', 'false');
            button.innerHTML = ICON_EYE;

            button.addEventListener('click', function () {
                var tampil = input.type === 'password';

                input.type = tampil ? 'text' : 'password';
                button.innerHTML = tampil ? ICON_EYE_OFF : ICON_EYE;
                button.setAttribute('aria-pressed', tampil ? 'true' : 'false');
                button.setAttribute(
                    'aria-label',
                    tampil ? 'Sembunyikan password' : 'Tampilkan password'
                );

                input.focus();
            });

            wrapper.appendChild(button);
        });
    }

    /* ---------- 2. Validasi konfirmasi password ---------- */
    function initConfirmMatch() {
        var konfirmasiList = document.querySelectorAll('input[data-match]');

        Array.prototype.forEach.call(konfirmasiList, function (konfirmasi) {
            var utama = document.getElementById(konfirmasi.getAttribute('data-match'));
            if (!utama) {
                return;
            }

            var pesanKolom = konfirmasi.closest('.password-field') || konfirmasi;
            var hint = document.createElement('small');
            hint.className = 'field-hint';
            hint.setAttribute('role', 'alert');
            hint.hidden = true;
            pesanKolom.parentNode.insertBefore(hint, pesanKolom.nextSibling);

            function periksa() {
                var tidakCocok =
                    konfirmasi.value !== '' && konfirmasi.value !== utama.value;

                konfirmasi.setCustomValidity(
                    tidakCocok ? 'Konfirmasi password tidak cocok.' : ''
                );
                konfirmasi.classList.toggle('is-invalid', tidakCocok);
                hint.textContent = tidakCocok
                    ? 'Konfirmasi password tidak cocok.'
                    : '';
                hint.hidden = !tidakCocok;
            }

            konfirmasi.addEventListener('input', periksa);
            utama.addEventListener('input', periksa);
        });
    }

    /* ---------- 3. Cegah kirim ganda ---------- */
    function initSubmitGuard() {
        var forms = document.querySelectorAll('form.auth-form');

        Array.prototype.forEach.call(forms, function (form) {
            var tombol = form.querySelector('button[type="submit"]');
            if (!tombol) {
                return;
            }

            var teksAwal = tombol.textContent;

            form.addEventListener('submit', function (event) {
                if (form.getAttribute('data-submitted') === '1') {
                    event.preventDefault();
                    return;
                }

                form.setAttribute('data-submitted', '1');
                tombol.classList.add('is-loading');
                tombol.setAttribute('aria-disabled', 'true');
                tombol.textContent = 'Memproses...';
            });

            // Pulihkan tombol bila pengguna menekan tombol "kembali" di browser
            window.addEventListener('pageshow', function (event) {
                if (event.persisted) {
                    form.removeAttribute('data-submitted');
                    tombol.classList.remove('is-loading');
                    tombol.removeAttribute('aria-disabled');
                    tombol.textContent = teksAwal;
                }
            });
        });
    }

    /* ---------- 4. Rapikan input email ---------- */
    function initEmailTrim() {
        var emails = document.querySelectorAll('input[type="email"]');

        Array.prototype.forEach.call(emails, function (input) {
            input.addEventListener('blur', function () {
                input.value = input.value.trim();
            });
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        initPasswordToggle();
        initConfirmMatch();
        initSubmitGuard();
        initEmailTrim();
    });
})();

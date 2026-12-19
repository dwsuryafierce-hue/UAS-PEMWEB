/* ==========================================================================
   RAMS — skrip.js  (Alvin)
   Interaksi di browser. Semua fitur bekerja lewat atribut/nama field yang sudah
   disepakati, jadi halaman tidak perlu menulis <script> sendiri.

   1. Subkategori dinamis   -> input[name="kategori"] (radio) atau select[name="kategori"]
                               dan select[name="subkategori"].
                               Nilai lama (halaman ubah / isian dikembalikan saat gagal)
                               dibaca dari atribut  data-terpilih="..."  pada select subkategori.
   2. Lihat/sembunyikan sandi -> button[data-lihat-sandi="ID_INPUT"]
   3. Konfirmasi              -> form[data-konfirmasi="Teks?"] atau button[data-konfirmasi="Teks?"]
                                 (tanpa teks: "Yakin hapus pengajuan ini?")
   4. Validasi ringan         -> alasan tolak tidak kosong; format URL untuk
                                 tautan_bukti / tautan_publikasi. Hanya bantuan di browser;
                                 validasi sebenarnya tetap di PHP.
   5. Pesan sekali tampil     -> tombol x menutup pesan
   6. Cegah kirim ganda       -> form yang sama tidak terkirim dua kali
   ========================================================================== */
(function () {
    'use strict';

    /* ------------------------------------------------------------------
       DAFTAR SUBKATEGORI — HARUS SAMA PERSIS dengan konfigurasi/fungsi.php
       (Surplag) dan validasi di aksi/ (Yusa). Ubah di tiga tempat sekaligus.
       ------------------------------------------------------------------ */
    var SUBKATEGORI = {
        akademik: [
            'Kompetisi pemrograman',
            'Karya tulis ilmiah',
            'Olimpiade',
            'Desain UI/UX',
            'Penghargaan makalah terbaik',
            'Inovasi'
        ],
        nonakademik: [
            'Olahraga',
            'Seni dan budaya',
            'Kewirausahaan',
            'Kepemimpinan',
            'Minat dan bakat'
        ]
    };

    function semua(selektor, akar) {
        return Array.prototype.slice.call((akar || document).querySelectorAll(selektor));
    }

    /* ---------------- 1. Subkategori dinamis ---------------- */
    function nilaiKategori() {
        var radio = document.querySelector('input[type="radio"][name="kategori"]:checked');
        if (radio) { return radio.value; }
        var pilih = document.querySelector('select[name="kategori"]');
        return pilih ? pilih.value : '';
    }

    function isiSubkategori(pilihSub, nilaiAwal) {
        var kategori = nilaiKategori();
        var daftar = Object.prototype.hasOwnProperty.call(SUBKATEGORI, kategori) ? SUBKATEGORI[kategori] : [];
        var dipilih = nilaiAwal !== undefined ? nilaiAwal : pilihSub.value;

        pilihSub.innerHTML = '';

        var kosong = document.createElement('option');
        kosong.value = '';
        kosong.textContent = daftar.length ? 'Pilih subkategori' : 'Pilih kategori dulu';
        pilihSub.appendChild(kosong);

        daftar.forEach(function (nama) {
            var opsi = document.createElement('option');
            opsi.value = nama;
            opsi.textContent = nama;
            if (nama === dipilih) { opsi.selected = true; }
            pilihSub.appendChild(opsi);
        });
        pilihSub.disabled = daftar.length === 0;
    }

    function pasangSubkategori() {
        var pilihSub = document.querySelector('select[name="subkategori"]');
        if (!pilihSub) { return; }

        // Nilai awal: dari data-terpilih (server) atau option yang sedang terpilih.
        var awal = pilihSub.getAttribute('data-terpilih');
        if (awal === null) { awal = pilihSub.value; }
        isiSubkategori(pilihSub, awal);

        semua('input[type="radio"][name="kategori"], select[name="kategori"]').forEach(function (el) {
            el.addEventListener('change', function () {
                isiSubkategori(pilihSub, '');   // kategori berganti: pilihan lama dibuang
                hapusGalat(pilihSub);
            });
        });
    }

    /* ---------------- 2. Lihat / sembunyikan sandi ---------------- */
    var IKON_MATA =
        '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' +
        '<path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg>';
    var IKON_MATA_CORET =
        '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' +
        '<path d="M17.94 17.94A10.9 10.9 0 0 1 12 19c-7 0-11-7-11-7a19.8 19.8 0 0 1 5.06-5.94M9.9 4.24A10.9 10.9 0 0 1 12 5c7 0 11 7 11 7a19.8 19.8 0 0 1-3.17 4.19M1 1l22 22"/>' +
        '<path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"/></svg>';

    function pasangLihatSandi() {
        semua('[data-lihat-sandi]').forEach(function (tombol) {
            var input = document.getElementById(tombol.getAttribute('data-lihat-sandi'));
            if (!input) { return; }
            if (tombol.getAttribute('type') !== 'button') { tombol.setAttribute('type', 'button'); }
            if (!tombol.innerHTML.trim()) { tombol.innerHTML = IKON_MATA; }
            tombol.setAttribute('aria-label', 'Tampilkan kata sandi');
            tombol.setAttribute('aria-pressed', 'false');

            tombol.addEventListener('click', function () {
                var tampil = input.type === 'password';
                input.type = tampil ? 'text' : 'password';
                tombol.setAttribute('aria-pressed', tampil ? 'true' : 'false');
                tombol.setAttribute('aria-label', tampil ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
                if (tombol.querySelector('svg')) { tombol.innerHTML = tampil ? IKON_MATA_CORET : IKON_MATA; }
                input.focus();
            });
        });
    }

    /* ---------------- 3. Konfirmasi ---------------- */
    function pasangKonfirmasi() {
        var bawaan = 'Yakin hapus pengajuan ini?';

        // Tombol ber-data-konfirmasi: ditanya saat diklik.
        document.addEventListener('click', function (e) {
            var tombol = e.target.closest ? e.target.closest('button[data-konfirmasi], a[data-konfirmasi], input[type="submit"][data-konfirmasi]') : null;
            if (!tombol) { return; }
            var teks = tombol.getAttribute('data-konfirmasi') || bawaan;
            if (!window.confirm(teks)) {
                e.preventDefault();
                e.stopPropagation();
            }
        }, true);

        // Form ber-data-konfirmasi: ditanya saat dikirim (kecuali tombolnya sudah bertanya).
        document.addEventListener('submit', function (e) {
            var form = e.target;
            if (!form.hasAttribute || !form.hasAttribute('data-konfirmasi')) { return; }
            var pengirim = e.submitter;
            if (pengirim && pengirim.hasAttribute('data-konfirmasi')) { return; }
            var teks = form.getAttribute('data-konfirmasi') || bawaan;
            if (!window.confirm(teks)) { e.preventDefault(); }
        });
    }

    /* ---------------- 4. Validasi ringan ---------------- */
    function bagianGrup(el) {
        return el.closest ? (el.closest('.form-grup') || el.parentNode) : el.parentNode;
    }

    function tampilGalat(el, teks) {
        hapusGalat(el);
        el.setAttribute('aria-invalid', 'true');
        var pesan = document.createElement('span');
        pesan.className = 'galat';
        pesan.setAttribute('role', 'alert');
        pesan.textContent = teks;
        var grup = bagianGrup(el);
        grup.appendChild(pesan);
    }

    function hapusGalat(el) {
        el.removeAttribute('aria-invalid');
        var grup = bagianGrup(el);
        semua('.galat', grup).forEach(function (n) { n.parentNode.removeChild(n); });
    }

    function urlSah(teks) {
        try {
            var u = new URL(teks);
            return (u.protocol === 'http:' || u.protocol === 'https:') && u.hostname.indexOf('.') > 0;
        } catch (err) {
            return false;
        }
    }

    function periksaForm(form) {
        var pertama = null;
        function catat(el, teks) {
            tampilGalat(el, teks);
            if (!pertama) { pertama = el; }
        }

        // Alasan penolakan wajib (form yang mengirim ke tolak_pengajuan.php).
        var aksi = form.getAttribute('action') || '';
        var catatan = form.querySelector('textarea[name="catatan"]');
        if (catatan && (/tolak_pengajuan/.test(aksi) || catatan.hasAttribute('data-wajib-isi'))) {
            if (catatan.value.trim() === '') { catat(catatan, 'Alasan penolakan wajib diisi.'); }
        }

        // Format URL.
        semua('input[name="tautan_bukti"], input[name="tautan_publikasi"]', form).forEach(function (el) {
            var nilai = el.value.trim();
            var wajib = el.name === 'tautan_publikasi' || el.hasAttribute('required');
            if (nilai === '') {
                if (wajib) { catat(el, 'Tautan wajib diisi.'); }
            } else if (!urlSah(nilai)) {
                catat(el, 'Tautan tidak valid. Awali dengan http:// atau https://');
            }
        });

        if (pertama) { pertama.focus(); return false; }
        return true;
    }

    function pasangValidasi() {
        semua('form').forEach(function (form) {
            // Form pencarian/filter (GET) dilewati.
            if ((form.getAttribute('method') || 'get').toLowerCase() !== 'post') { return; }
            form.setAttribute('novalidate', 'novalidate');   // pesan kita sendiri, bukan balon bawaan browser
            form.addEventListener('submit', function (e) {
                if (e.defaultPrevented) { return; }
                // Bidang required bawaan HTML tetap dicek lewat checkValidity.
                if (typeof form.checkValidity === 'function' && !form.checkValidity()) {
                    e.preventDefault();
                    if (typeof form.reportValidity === 'function') { form.reportValidity(); }
                    return;
                }
                if (!periksaForm(form)) { e.preventDefault(); }
            });
            form.addEventListener('input', function (e) {
                if (e.target && e.target.getAttribute && e.target.getAttribute('aria-invalid') === 'true') {
                    hapusGalat(e.target);
                }
            });
        });
    }

    /* ---------------- 5. Tutup pesan ---------------- */
    function pasangTutupPesan() {
        document.addEventListener('click', function (e) {
            var tombol = e.target.closest ? e.target.closest('[data-tutup-pesan]') : null;
            if (!tombol) { return; }
            var kotak = tombol.closest('.pesan');
            if (kotak && kotak.parentNode) { kotak.parentNode.removeChild(kotak); }
        });
    }

    /* ---------------- 6. Cegah kirim ganda ---------------- */
    function pasangCegahGanda() {
        document.addEventListener('submit', function (e) {
            var form = e.target;
            if (e.defaultPrevented || !form.getAttribute) { return; }
            if ((form.getAttribute('method') || 'get').toLowerCase() !== 'post') { return; }
            if (form.getAttribute('data-terkirim') === '1') {
                e.preventDefault();
                return;
            }
            form.setAttribute('data-terkirim', '1');
        });
        // Tombol Back dari cache: form boleh dipakai lagi.
        window.addEventListener('pageshow', function () {
            semua('form[data-terkirim]').forEach(function (f) { f.removeAttribute('data-terkirim'); });
        });
    }

    /* ---------------- Mulai ---------------- */
    function mulai() {
        pasangSubkategori();
        pasangLihatSandi();
        pasangKonfirmasi();
        pasangValidasi();
        pasangTutupPesan();
        pasangCegahGanda();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', mulai);
    } else {
        mulai();
    }
})();

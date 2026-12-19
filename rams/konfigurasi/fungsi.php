<?php
/**
 * Fungsi bantu dan daftar pilihan yang dipakai bersama.
 * Sudah otomatis dimuat oleh konfigurasi/basis_data.php.
 *
 * PENTING: daftar subkategori di bawah harus SAMA PERSIS dengan
 * aset/js/skrip.js (Alvin) dan validasi di folder aksi/ (Yusa).
 * Nilai kunci (huruf kecil) harus sama dengan nilai ENUM di rams.sql.
 */

// ---------------------------------------------------------------------
// Daftar pilihan (kunci = nilai yang disimpan, isi = teks tampilan)
// ---------------------------------------------------------------------

const DAFTAR_KATEGORI = [
    'akademik'    => 'Akademik',
    'nonakademik' => 'Nonakademik',
];

// Subkategori disimpan sebagai teks apa adanya (kolom VARCHAR).
const DAFTAR_SUBKATEGORI = [
    'akademik' => [
        'Kompetisi pemrograman',
        'Karya tulis ilmiah',
        'Olimpiade',
        'Desain UI/UX',
        'Penghargaan makalah terbaik',
        'Inovasi',
    ],
    'nonakademik' => [
        'Olahraga',
        'Seni dan budaya',
        'Kewirausahaan',
        'Kepemimpinan',
        'Minat dan bakat',
    ],
];

const DAFTAR_TINGKAT = [
    'institusi'      => 'Institusi',
    'kabupaten_kota' => 'Kabupaten/kota',
    'provinsi'       => 'Provinsi',
    'nasional'       => 'Nasional',
    'internasional'  => 'Internasional',
];

const DAFTAR_STATUS = [
    'terkirim' => 'Terkirim',
    'tolak'    => 'Tolak',
    'terbit'   => 'Terbit',
];

const DAFTAR_MEDIA = [
    'instagram' => 'Instagram',
    'situs_web' => 'Situs web',
    'facebook'  => 'Facebook',
    'lainnya'   => 'Lainnya',
];

const DAFTAR_PERAN = [
    'mahasiswa' => 'Mahasiswa',
    'media'     => 'Tim Media',
];

// ---------------------------------------------------------------------
// Keamanan tampilan
// ---------------------------------------------------------------------

/** Singkatan htmlspecialchars: bungkus SEMUA data yang ditampilkan ke layar. */
function e($teks): string
{
    return htmlspecialchars((string) ($teks ?? ''), ENT_QUOTES, 'UTF-8');
}

// ---------------------------------------------------------------------
// Validasi (dipakai di aksi/ sebelum menyimpan)
// ---------------------------------------------------------------------

function kategori_valid($kategori): bool
{
    return is_string($kategori) && array_key_exists($kategori, DAFTAR_KATEGORI);
}

/** Pasangan kategori–subkategori harus cocok, misalnya akademik + Olimpiade. */
function subkategori_valid($kategori, $subkategori): bool
{
    return kategori_valid($kategori)
        && is_string($subkategori)
        && in_array($subkategori, DAFTAR_SUBKATEGORI[$kategori], true);
}

function tingkat_valid($tingkat): bool
{
    return is_string($tingkat) && array_key_exists($tingkat, DAFTAR_TINGKAT);
}

function media_valid($media): bool
{
    return is_string($media) && array_key_exists($media, DAFTAR_MEDIA);
}

/** Tanggal dengan format Y-m-d (nilai dari <input type="date">) dan tanggalnya benar-benar ada. */
function tanggal_valid($tanggal): bool
{
    if (!is_string($tanggal)) {
        return false;
    }
    $d = DateTime::createFromFormat('Y-m-d', $tanggal);
    return $d !== false && $d->format('Y-m-d') === $tanggal;
}

/** URL http/https yang valid. */
function url_valid($url): bool
{
    return is_string($url)
        && filter_var($url, FILTER_VALIDATE_URL) !== false
        && preg_match('#^https?://#i', $url) === 1;
}

// ---------------------------------------------------------------------
// Label tampilan (nilai database -> teks yang rapi)
// ---------------------------------------------------------------------

function label_kategori($nilai): string
{
    return DAFTAR_KATEGORI[$nilai] ?? (string) $nilai;
}

function label_tingkat($nilai): string
{
    return DAFTAR_TINGKAT[$nilai] ?? (string) $nilai;
}

function label_status($nilai): string
{
    return DAFTAR_STATUS[$nilai] ?? (string) $nilai;
}

function label_media($nilai): string
{
    return DAFTAR_MEDIA[$nilai] ?? (string) $nilai;
}

function label_peran($nilai): string
{
    return DAFTAR_PERAN[$nilai] ?? (string) $nilai;
}

/**
 * Chip status berwarna, siap dicetak: <span class="chip chip-terkirim">Terkirim</span>
 * Kelas CSS chip-terkirim / chip-tolak / chip-terbit disiapkan Alvin di gaya.css.
 */
function chip_status($status): string
{
    return '<span class="chip chip-' . e($status) . '">' . e(label_status($status)) . '</span>';
}

/** Tanggal Indonesia: 2026-10-12 -> 12 Oktober 2026 (jam ikut tampil jika $dengan_jam). */
function format_tanggal($nilai, bool $dengan_jam = false): string
{
    if (empty($nilai)) {
        return '–';
    }
    $bulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
              'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $waktu = strtotime($nilai);
    if ($waktu === false) {
        return e($nilai);
    }
    $teks = date('j', $waktu) . ' ' . $bulan[(int) date('n', $waktu)] . ' ' . date('Y', $waktu);
    return $dengan_jam ? $teks . ', ' . date('H.i', $waktu) : $teks;
}

// ---------------------------------------------------------------------
// Pesan sekali tampil dan pengalihan
// ---------------------------------------------------------------------

/** Simpan pesan untuk ditampilkan sekali di halaman berikutnya (dibaca di navigasi.php). */
function atur_pesan(string $jenis, string $teks): void
{
    $_SESSION['pesan'] = ['jenis' => $jenis, 'teks' => $teks]; // jenis: 'sukses' atau 'gagal'
}

/** Redirect ke halaman di dalam aplikasi lalu berhenti, misalnya alihkan('mahasiswa/pengajuan.php'). */
function alihkan(string $tujuan): void
{
    header('Location: ' . BASE_URL . ltrim($tujuan, '/'));
    exit;
}

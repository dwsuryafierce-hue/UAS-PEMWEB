<?php
/**
 * komponen/navigasi.php  (Alvin)
 * Navbar hitam + pesan sekali tampil ($_SESSION['pesan']).
 *
 * - Sudah login  : navbar dengan menu sesuai $_SESSION['peran'], menu aktif
 *                  disorot otomatis dari alamat halaman, nama + peran + tombol Keluar.
 * - Belum login  : (halaman masuk/daftar) tidak ada navbar, hanya pesan.
 *
 * Opsional: isi $menu_aktif sebelum require untuk memaksa menu tertentu menyala
 * ('dasbor', 'pengajuan', 'pengajuan_baru', 'profil', 'publikasi', 'pengguna', 'laporan').
 */
require_once __DIR__ . '/../konfigurasi/basis_data.php';

if (!function_exists('tampilkan_pesan')) {
    /**
     * Mencetak pesan sekali tampil lalu menghapusnya dari sesi.
     * Bentuk: $_SESSION['pesan'] = ['jenis' => 'sukses' | 'gagal', 'teks' => '...'];
     * Boleh dipanggil langsung oleh halaman (mis. masuk.php) yang tidak memakai navbar.
     */
    function tampilkan_pesan(): void
    {
        if (empty($_SESSION['pesan']) || !is_array($_SESSION['pesan'])) {
            unset($_SESSION['pesan']);
            return;
        }
        $jenis = ($_SESSION['pesan']['jenis'] ?? '') === 'sukses' ? 'sukses' : 'gagal';
        $teks  = (string) ($_SESSION['pesan']['teks'] ?? '');
        unset($_SESSION['pesan']);
        if ($teks === '') {
            return;
        }
        $peran_aria = $jenis === 'gagal' ? 'alert' : 'status';
        echo '<div class="pesan pesan-' . $jenis . '" role="' . $peran_aria . '">'
           . '<span class="pesan-ikon" aria-hidden="true">' . ($jenis === 'sukses' ? '&#10003;' : '!') . '</span>'
           . '<span class="pesan-teks">' . htmlspecialchars($teks, ENT_QUOTES, 'UTF-8') . '</span>'
           . '<button type="button" class="pesan-tutup" aria-label="Tutup pesan" data-tutup-pesan>&times;</button>'
           . '</div>';
    }
}

$sudah_masuk = !empty($_SESSION['id_pengguna']) && !empty($_SESSION['peran']);

if (!$sudah_masuk) {
    // Halaman tamu (masuk/daftar): tanpa navbar.
    tampilkan_pesan();
    return;
}

$peran = $_SESSION['peran'] === 'media' ? 'media' : 'mahasiswa';
$nama  = (string) ($_SESSION['nama_lengkap'] ?? '');

// Menu per peran: kunci => [label, alamat relatif dari BASE_URL]
$daftar_menu = $peran === 'media'
    ? [
        'dasbor'    => ['Dasbor',       'media/dasbor.php'],
        'pengajuan' => ['Pengajuan',    'media/pengajuan.php'],
        'publikasi' => ['Publikasi',    'media/publikasi.php'],
        'pengguna'  => ['Pengguna',     'media/pengguna.php'],
        'laporan'   => ['Rekapitulasi', 'media/laporan.php'],
    ]
    : [
        'dasbor'         => ['Dasbor',         'mahasiswa/dasbor.php'],
        'pengajuan_baru' => ['Pengajuan baru', 'mahasiswa/tambah_pengajuan.php'],
        'pengajuan'      => ['Pengajuan saya', 'mahasiswa/pengajuan.php'],
        'profil'         => ['Profil',         'mahasiswa/profil.php'],
    ];

// Tentukan menu aktif dari nama file yang sedang dibuka.
if (!isset($menu_aktif) || !isset($daftar_menu[$menu_aktif])) {
    $berkas = basename($_SERVER['SCRIPT_NAME'] ?? '');
    $peta = [
        'dasbor.php'            => 'dasbor',
        'pengajuan.php'         => 'pengajuan',
        'detail_pengajuan.php'  => 'pengajuan',
        'ubah_pengajuan.php'    => 'pengajuan',
        'tambah_pengajuan.php'  => 'pengajuan_baru',
        'profil.php'            => 'profil',
        'publikasi.php'         => 'publikasi',
        'pengguna.php'          => 'pengguna',
        'laporan.php'           => 'laporan',
    ];
    $menu_aktif = $peta[$berkas] ?? '';
}

// Inisial untuk lingkaran avatar (maksimal 2 huruf).
$inisial = '';
foreach (preg_split('/\s+/u', trim($nama), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $kata) {
    $inisial .= mb_strtoupper(mb_substr($kata, 0, 1, 'UTF-8'), 'UTF-8');
    if (mb_strlen($inisial, 'UTF-8') >= 2) {
        break;
    }
}
if ($inisial === '') {
    $inisial = '?';
}

$label_peran = $peran === 'media' ? 'Tim Media' : 'Mahasiswa';
$h = static function ($teks) {
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
};
?>
<header class="navbar">
    <div class="navbar-isi">
        <a class="merek" href="<?= BASE_URL ?>index.php" aria-label="RAMS, ke beranda">
            <img src="<?= BASE_URL ?>aset/img/logo-undiksha.png" alt="" class="merek-logo" height="30" onerror="this.style.display='none'">
            <img src="<?= BASE_URL ?>aset/img/logo-prodi-si.png" alt="" class="merek-logo" height="30" onerror="this.style.display='none'">
            <span class="merek-teks">RAMS</span>
        </a>

        <nav class="menu" aria-label="Menu utama">
            <?php foreach ($daftar_menu as $kunci => $butir): ?>
                <a href="<?= BASE_URL . $h($butir[1]) ?>"<?= $kunci === $menu_aktif ? ' class="aktif" aria-current="page"' : '' ?>><?= $h($butir[0]) ?></a>
            <?php endforeach; ?>
        </nav>

        <div class="pengguna-info">
            <span class="avatar <?= $peran === 'media' ? 'avatar-putih' : '' ?>" aria-hidden="true"><?= $h($inisial) ?></span>
            <span class="pengguna-nama">
                <strong><?= $h($nama) ?></strong>
                <small><?= $label_peran ?></small>
            </span>
            <form method="post" action="<?= BASE_URL ?>keluar.php" class="form-keluar">
                <button type="submit" class="tombol-keluar">Keluar</button>
            </form>
        </div>
    </div>
</header>

<?php if (!empty($_SESSION['pesan'])): ?>
<div class="wadah wadah-pesan">
    <?php tampilkan_pesan(); ?>
</div>
<?php endif; ?>

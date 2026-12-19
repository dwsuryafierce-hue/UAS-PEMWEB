<?php
/**
 * pemeriksaan/cek_autentikasi.php  (Alvin)
 * Wajib sudah login. Panggil di BARIS PERTAMA setiap halaman/proses yang butuh login:
 *
 *   require_once __DIR__ . '/../pemeriksaan/cek_autentikasi.php';
 *
 * Sesi dan BASE_URL berasal dari konfigurasi/basis_data.php.
 */
require_once __DIR__ . '/../konfigurasi/basis_data.php';

// Halaman yang butuh login tidak boleh disimpan di cache browser, supaya setelah
// Keluar lalu tombol Back, isi halaman lama tidak muncul lagi.
if (!headers_sent()) {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');
}

$peran_sah = ['mahasiswa', 'media'];

if (
    empty($_SESSION['id_pengguna'])
    || empty($_SESSION['peran'])
    || !in_array($_SESSION['peran'], $peran_sah, true)
) {
    // Sesi tidak lengkap atau rusak: bersihkan lalu minta masuk lagi.
    unset($_SESSION['id_pengguna'], $_SESSION['nama_lengkap'], $_SESSION['peran']);
    $_SESSION['pesan'] = [
        'jenis' => 'gagal',
        'teks'  => 'Silakan masuk terlebih dahulu.',
    ];
    header('Location: ' . BASE_URL . 'masuk.php');
    exit;
}

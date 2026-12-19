<?php
/**
 * pemeriksaan/cek_media.php  (Alvin)
 * Wajib login DAN berperan Tim Media. Dipakai di semua file media/ dan aksi
 * yang hanya boleh dilakukan Tim Media (tolak, publikasi, simpan pengguna).
 *
 *   require_once __DIR__ . '/../pemeriksaan/cek_media.php';
 */
require_once __DIR__ . '/cek_autentikasi.php';

if ($_SESSION['peran'] !== 'media') {
    $_SESSION['pesan'] = [
        'jenis' => 'gagal',
        'teks'  => 'Halaman itu hanya untuk Tim Media.',
    ];
    header('Location: ' . BASE_URL . 'mahasiswa/dasbor.php');
    exit;
}

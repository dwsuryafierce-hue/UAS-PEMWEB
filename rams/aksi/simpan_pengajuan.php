<?php
session_start();
require_once __DIR__ . '/../konfigurasi/basis_data.php';

if (!isset($_SESSION['id_pengguna']) || ($_SESSION['peran'] ?? '') !== 'mahasiswa') {
    header('Location: ../masuk.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../mahasiswa/tambah_pengajuan.php');
    exit;
}

$id_pengguna      = (int) $_SESSION['id_pengguna'];
$kategori         = trim($_POST['kategori'] ?? '');
$subkategori      = trim($_POST['subkategori'] ?? '');
$judul            = trim($_POST['judul'] ?? '');
$nama_kegiatan    = trim($_POST['nama_kegiatan'] ?? '');
$penyelenggara    = trim($_POST['penyelenggara'] ?? '');
$tanggal_kegiatan = trim($_POST['tanggal_kegiatan'] ?? '');
$lokasi           = trim($_POST['lokasi'] ?? '');
$tingkat_kegiatan = trim($_POST['tingkat_kegiatan'] ?? '');
$capaian          = trim($_POST['capaian'] ?? '');
$deskripsi        = trim($_POST['deskripsi'] ?? '');
$tautan_bukti     = trim($_POST['tautan_bukti'] ?? '');

// Validasi pasangan kategori dan subkategori (sesuai spesifikasi)
$daftar_kategori = [
    'akademik' => [
        'Kompetisi pemrograman',
        'Karya tulis ilmiah',
        'Olimpiade',
        'Desain UI/UX',
        'Penghargaan makalah terbaik',
        'Inovasi'
    ],
    'nonakademik' => [
        'Olahraga',
        'Seni dan budaya',
        'Kewirausahaan',
        'Kepemimpinan',
        'Minat dan bakat'
    ]
];

$daftar_tingkat = ['institusi', 'kabupaten_kota', 'provinsi', 'nasional', 'internasional'];

if (
    !array_key_exists($kategori, $daftar_kategori) ||
    !in_array($subkategori, $daftar_kategori[$kategori], true) ||
    !in_array($tingkat_kegiatan, $daftar_tingkat, true) ||
    $judul === '' || $nama_kegiatan === '' || $penyelenggara === '' ||
    $tanggal_kegiatan === '' || $capaian === '' || $deskripsi === ''
) {
    $_SESSION['pesan_error'] = 'Mohon lengkapi seluruh kolom wajib dengan benar.';
    header('Location: ../mahasiswa/tambah_pengajuan.php');
    exit;
}

if ($tautan_bukti !== '' && !filter_var($tautan_bukti, FILTER_VALIDATE_URL)) {
    $_SESSION['pesan_error'] = 'Format tautan bukti pendukung tidak valid.';
    header('Location: ../mahasiswa/tambah_pengajuan.php');
    exit;
}

$lokasi_val = ($lokasi === '') ? null : $lokasi;
$bukti_val  = ($tautan_bukti === '') ? null : $tautan_bukti;
$status     = 'terkirim';

$stmt = $conn->prepare("
    INSERT INTO pengajuan 
    (id_pengguna, kategori, subkategori, judul, nama_kegiatan, penyelenggara, tanggal_kegiatan, lokasi, tingkat_kegiatan, capaian, deskripsi, tautan_bukti, status)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
");
$stmt->bind_param(
    "issssssssssss",
    $id_pengguna,
    $kategori,
    $subkategori,
    $judul,
    $nama_kegiatan,
    $penyelenggara,
    $tanggal_kegiatan,
    $lokasi_val,
    $tingkat_kegiatan,
    $capaian,
    $deskripsi,
    $bukti_val,
    $status
);

if ($stmt->execute()) {
    $_SESSION['pesan_sukses'] = 'Pengajuan prestasi berhasil dikirim.';
    header('Location: ../mahasiswa/pengajuan.php');
} else {
    $_SESSION['pesan_error'] = 'Gagal menyimpan pengajuan.';
    header('Location: ../mahasiswa/tambah_pengajuan.php');
}

$stmt->close();
$conn->close();
exit;

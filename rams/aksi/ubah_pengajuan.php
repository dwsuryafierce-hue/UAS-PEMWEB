<?php
session_start();
require_once __DIR__ . '/../konfigurasi/basis_data.php';

if (!isset($_SESSION['id_pengguna']) || ($_SESSION['peran'] ?? '') !== 'mahasiswa') {
    header('Location: ../masuk.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../mahasiswa/pengajuan.php');
    exit;
}

$id_pengguna      = (int) $_SESSION['id_pengguna'];
$id_pengajuan     = (int) ($_POST['id_pengajuan'] ?? 0);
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
    $id_pengajuan <= 0 ||
    !array_key_exists($kategori, $daftar_kategori) ||
    !in_array($subkategori, $daftar_kategori[$kategori], true) ||
    !in_array($tingkat_kegiatan, $daftar_tingkat, true) ||
    $judul === '' || $nama_kegiatan === '' || $penyelenggara === '' ||
    $tanggal_kegiatan === '' || $capaian === '' || $deskripsi === ''
) {
    $_SESSION['pesan_error'] = 'Data tidak lengkap atau tidak valid.';
    header("Location: ../mahasiswa/ubah_pengajuan.php?id={$id_pengajuan}");
    exit;
}

if ($tautan_bukti !== '' && !filter_var($tautan_bukti, FILTER_VALIDATE_URL)) {
    $_SESSION['pesan_error'] = 'Format tautan bukti pendukung tidak valid.';
    header("Location: ../mahasiswa/ubah_pengajuan.php?id={$id_pengajuan}");
    exit;
}

$conn->begin_transaction();

try {
    // Periksa kepemilikan, status aktual, dan riwayat keputusan
    $stmt_cek = $conn->prepare("
        SELECT p.status,
               (SELECT COUNT(*) FROM riwayat_verifikasi rv WHERE rv.id_pengajuan = p.id_pengajuan) AS jml_riwayat
        FROM pengajuan p
        WHERE p.id_pengajuan = ? AND p.id_pengguna = ?
        FOR UPDATE
    ");
    $stmt_cek->bind_param("ii", $id_pengajuan, $id_pengguna);
    $stmt_cek->execute();
    $hasil = $stmt_cek->get_result()->fetch_assoc();
    $stmt_cek->close();

    if (!$hasil) {
        throw new Exception('Pengajuan tidak ditemukan atau bukan milik Anda.');
    }

    $status_lama = $hasil['status'];
    $jml_riwayat = (int) $hasil['jml_riwayat'];

    if ($status_lama === 'terbit') {
        throw new Exception('Pengajuan yang sudah terbit tidak dapat diubah.');
    }

    if ($status_lama === 'terkirim' && $jml_riwayat > 0) {
        throw new Exception('Pengajuan yang sudah memiliki riwayat keputusan tidak dapat diubah.');
    }

    $lokasi_val = ($lokasi === '') ? null : $lokasi;
    $bukti_val  = ($tautan_bukti === '') ? null : $tautan_bukti;
    $status_baru = 'terkirim'; // Jika 'tolak', kirim ulang menjadi 'terkirim'

    $stmt_upd = $conn->prepare("
        UPDATE pengajuan
        SET kategori = ?, subkategori = ?, judul = ?, nama_kegiatan = ?, penyelenggara = ?,
            tanggal_kegiatan = ?, lokasi = ?, tingkat_kegiatan = ?, capaian = ?,
            deskripsi = ?, tautan_bukti = ?, status = ?
        WHERE id_pengajuan = ? AND id_pengguna = ?
    ");
    $stmt_upd->bind_param(
        "ssssssssssssii",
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
        $status_baru,
        $id_pengajuan,
        $id_pengguna
    );

    if (!$stmt_upd->execute()) {
        throw new Exception('Gagal memperbarui data pengajuan.');
    }
    $stmt_upd->close();

    $conn->commit();
    $_SESSION['pesan_sukses'] = ($status_lama === 'tolak')
        ? 'Pengajuan berhasil diperbaiki dan dikirim ulang.'
        : 'Pengajuan berhasil diperbarui.';
    header('Location: ../mahasiswa/pengajuan.php');
} catch (Exception $e) {
    $conn->rollback();
    $_SESSION['pesan_error'] = $e->getMessage();
    header("Location: ../mahasiswa/ubah_pengajuan.php?id={$id_pengajuan}");
}

$conn->close();
exit;

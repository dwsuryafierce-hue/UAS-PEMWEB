<?php
session_start();
require_once __DIR__ . '/../konfigurasi/basis_data.php';

if (!isset($_SESSION['id_pengguna']) || ($_SESSION['peran'] ?? '') !== 'media') {
    header('Location: ../masuk.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../media/pengajuan.php');
    exit;
}

$id_penerbit      = (int) $_SESSION['id_pengguna'];
$id_pengajuan     = (int) ($_POST['id_pengajuan'] ?? 0);
$media_publikasi  = trim($_POST['media_publikasi'] ?? '');
$tautan_publikasi = trim($_POST['tautan_publikasi'] ?? '');
$diterbitkan_pada = trim($_POST['diterbitkan_pada'] ?? '');
$catatan          = trim($_POST['catatan'] ?? '');

$daftar_media = ['instagram', 'situs_web', 'facebook', 'lainnya'];

if ($id_pengajuan <= 0 || !in_array($media_publikasi, $daftar_media, true)) {
    $_SESSION['pesan_error'] = 'Data publikasi tidak valid.';
    header("Location: ../media/detail_pengajuan.php?id={$id_pengajuan}");
    exit;
}

if ($tautan_publikasi === '' || !filter_var($tautan_publikasi, FILTER_VALIDATE_URL)) {
    $_SESSION['pesan_error'] = 'Tautan publikasi wajib diisi dengan URL yang valid.';
    header("Location: ../media/detail_pengajuan.php?id={$id_pengajuan}");
    exit;
}

// Jika tanggal publikasi kosong, gunakan waktu sekarang
if ($diterbitkan_pada === '') {
    $diterbitkan_pada = date('Y-m-d H:i:s');
} else {
    $timestamp = strtotime($diterbitkan_pada);
    $diterbitkan_pada = $timestamp ? date('Y-m-d H:i:s', $timestamp) : date('Y-m-d H:i:s');
}

$conn->begin_transaction();

try {
    $stmt_cek = $conn->prepare("SELECT status FROM pengajuan WHERE id_pengajuan = ? FOR UPDATE");
    $stmt_cek->bind_param("i", $id_pengajuan);
    $stmt_cek->execute();
    $hasil = $stmt_cek->get_result()->fetch_assoc();
    $stmt_cek->close();

    if (!$hasil) {
        throw new Exception('Pengajuan tidak ditemukan.');
    }

    $status_sekarang = $hasil['status'];
    if ($status_sekarang === 'tolak') {
        throw new Exception('Pengajuan yang berstatus Tolak tidak dapat dipublikasikan.');
    }

    // Simpan ke tabel publikasi
    $stmt_pub = $conn->prepare("
        INSERT INTO publikasi (id_pengajuan, id_penerbit, media_publikasi, tautan_publikasi, diterbitkan_pada)
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt_pub->bind_param("iisss", $id_pengajuan, $id_penerbit, $media_publikasi, $tautan_publikasi, $diterbitkan_pada);
    if (!$stmt_pub->execute()) {
        throw new Exception('Gagal menyimpan data publikasi.');
    }
    $stmt_pub->close();

    // Jika status sebelumnya 'terkirim', ubah menjadi 'terbit' dan catat riwayat verifikasi
    if ($status_sekarang === 'terkirim') {
        $stmt_upd = $conn->prepare("UPDATE pengajuan SET status = 'terbit' WHERE id_pengajuan = ?");
        $stmt_upd->bind_param("i", $id_pengajuan);
        if (!$stmt_upd->execute()) {
            throw new Exception('Gagal memperbarui status menjadi terbit.');
        }
        $stmt_upd->close();

        $keputusan   = 'terbit';
        $catatan_val = ($catatan === '') ? 'Prestasi telah dipublikasikan.' : $catatan;
        $stmt_rv = $conn->prepare("
            INSERT INTO riwayat_verifikasi (id_pengajuan, id_pemeriksa, keputusan, catatan)
            VALUES (?, ?, ?, ?)
        ");
        $stmt_rv->bind_param("iiss", $id_pengajuan, $id_penerbit, $keputusan, $catatan_val);
        if (!$stmt_rv->execute()) {
            throw new Exception('Gagal mencatat riwayat publikasi.');
        }
        $stmt_rv->close();
    }

    $conn->commit();
    $_SESSION['pesan_sukses'] = ($status_sekarang === 'terkirim')
        ? 'Publikasi berhasil disimpan dan status pengajuan berubah menjadi Terbit.'
        : 'Tautan publikasi tambahan berhasil ditambahkan.';
    header("Location: ../media/detail_pengajuan.php?id={$id_pengajuan}");
} catch (Exception $e) {
    $conn->rollback();
    $_SESSION['pesan_error'] = $e->getMessage();
    header("Location: ../media/detail_pengajuan.php?id={$id_pengajuan}");
}

$conn->close();
exit;

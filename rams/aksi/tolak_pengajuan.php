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

$id_pemeriksa = (int) $_SESSION['id_pengguna'];
$id_pengajuan = (int) ($_POST['id_pengajuan'] ?? 0);
$catatan      = trim($_POST['catatan'] ?? '');

if ($id_pengajuan <= 0) {
    $_SESSION['pesan_error'] = 'ID pengajuan tidak valid.';
    header('Location: ../media/pengajuan.php');
    exit;
}

if ($catatan === '') {
    $_SESSION['pesan_error'] = 'Alasan penolakan wajib diisi.';
    header("Location: ../media/detail_pengajuan.php?id={$id_pengajuan}");
    exit;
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

    if ($hasil['status'] !== 'terkirim') {
        throw new Exception('Hanya pengajuan berstatus Terkirim yang dapat ditolak.');
    }

    // Update status pengajuan
    $stmt_upd = $conn->prepare("UPDATE pengajuan SET status = 'tolak' WHERE id_pengajuan = ?");
    $stmt_upd->bind_param("i", $id_pengajuan);
    if (!$stmt_upd->execute()) {
        throw new Exception('Gagal memperbarui status pengajuan.');
    }
    $stmt_upd->close();

    // Catat ke riwayat_verifikasi
    $keputusan = 'tolak';
    $stmt_rv = $conn->prepare("
        INSERT INTO riwayat_verifikasi (id_pengajuan, id_pemeriksa, keputusan, catatan)
        VALUES (?, ?, ?, ?)
    ");
    $stmt_rv->bind_param("iiss", $id_pengajuan, $id_pemeriksa, $keputusan, $catatan);
    if (!$stmt_rv->execute()) {
        throw new Exception('Gagal mencatat riwayat verifikasi.');
    }
    $stmt_rv->close();

    $conn->commit();
    $_SESSION['pesan_sukses'] = 'Pengajuan berhasil ditolak beserta alasannya.';
    header('Location: ../media/pengajuan.php');
} catch (Exception $e) {
    $conn->rollback();
    $_SESSION['pesan_error'] = $e->getMessage();
    header("Location: ../media/detail_pengajuan.php?id={$id_pengajuan}");
}

$conn->close();
exit;

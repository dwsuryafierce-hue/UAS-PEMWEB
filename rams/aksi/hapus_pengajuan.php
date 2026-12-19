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

$id_pengguna  = (int) $_SESSION['id_pengguna'];
$id_pengajuan = (int) ($_POST['id_pengajuan'] ?? 0);

if ($id_pengajuan <= 0) {
    $_SESSION['pesan_error'] = 'ID pengajuan tidak valid.';
    header('Location: ../mahasiswa/pengajuan.php');
    exit;
}

$conn->begin_transaction();

try {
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

    if ($hasil['status'] !== 'terkirim' || (int) $hasil['jml_riwayat'] > 0) {
        throw new Exception('Hanya pengajuan berstatus Terkirim tanpa riwayat keputusan yang dapat dihapus.');
    }

    $stmt_del = $conn->prepare("DELETE FROM pengajuan WHERE id_pengajuan = ? AND id_pengguna = ?");
    $stmt_del->bind_param("ii", $id_pengajuan, $id_pengguna);

    if (!$stmt_del->execute()) {
        throw new Exception('Gagal menghapus pengajuan.');
    }
    $stmt_del->close();

    $conn->commit();
    $_SESSION['pesan_sukses'] = 'Pengajuan berhasil dihapus.';
} catch (Exception $e) {
    $conn->rollback();
    $_SESSION['pesan_error'] = $e->getMessage();
}

$conn->close();
header('Location: ../mahasiswa/pengajuan.php');
exit;

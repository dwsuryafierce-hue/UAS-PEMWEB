<?php
session_start();
require_once __DIR__ . '/konfigurasi/basis_data.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: daftar.php');
    exit;
}

$nama_lengkap    = trim($_POST['nama_lengkap'] ?? '');
$nomor_identitas = trim($_POST['nomor_identitas'] ?? '');
$surel           = trim($_POST['surel'] ?? '');
$kata_sandi      = $_POST['kata_sandi'] ?? '';

if ($nama_lengkap === '' || $nomor_identitas === '' || $surel === '' || $kata_sandi === '') {
    $_SESSION['pesan_error'] = 'Semua kolom wajib diisi.';
    header('Location: daftar.php');
    exit;
}

if (!filter_var($surel, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['pesan_error'] = 'Format surel tidak valid.';
    header('Location: daftar.php');
    exit;
}

if (strlen($kata_sandi) < 6) {
    $_SESSION['pesan_error'] = 'Kata sandi minimal 6 karakter.';
    header('Location: daftar.php');
    exit;
}

// Cek apakah surel atau NIM sudah terdaftar
$stmt_cek = $conn->prepare("SELECT id_pengguna FROM pengguna WHERE surel = ? OR nomor_identitas = ? LIMIT 1");
$stmt_cek->bind_param("ss", $surel, $nomor_identitas);
$stmt_cek->execute();
$stmt_cek->store_result();

if ($stmt_cek->num_rows > 0) {
    $stmt_cek->close();
    $_SESSION['pesan_error'] = 'Surel atau NIM sudah terdaftar.';
    header('Location: daftar.php');
    exit;
}
$stmt_cek->close();

$hash_sandi = password_hash($kata_sandi, PASSWORD_DEFAULT);
$peran      = 'mahasiswa'; // Aturan bisnis: registrasi publik hanya menghasilkan peran mahasiswa

$stmt = $conn->prepare("INSERT INTO pengguna (nama_lengkap, nomor_identitas, surel, kata_sandi, peran) VALUES (?, ?, ?, ?, ?)");
$stmt->bind_param("sssss", $nama_lengkap, $nomor_identitas, $surel, $hash_sandi, $peran);

if ($stmt->execute()) {
    $_SESSION['pesan_sukses'] = 'Registrasi berhasil! Silakan masuk menggunakan akun Anda.';
    header('Location: masuk.php');
} else {
    $_SESSION['pesan_error'] = 'Terjadi kesalahan saat mendaftar. Silakan coba lagi.';
    header('Location: daftar.php');
}

$stmt->close();
$conn->close();
exit;

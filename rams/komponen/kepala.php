<?php
/**
 * komponen/kepala.php  (Alvin)
 * Bagian atas setiap halaman: <!DOCTYPE>, <head>, dan pembuka <body>.
 *
 * Variabel opsional yang diisi halaman SEBELUM require kepala.php:
 *   $judul_halaman  Judul tab, mis. 'Pengajuan Saya'  -> "Pengajuan Saya — RAMS"
 *   $kelas_body     Kelas CSS tambahan untuk <body>, mis. 'halaman-auth' (masuk/daftar)
 */
require_once __DIR__ . '/../konfigurasi/basis_data.php';

$judul_halaman = isset($judul_halaman) && $judul_halaman !== '' ? $judul_halaman : '';
$judul_tab     = $judul_halaman !== '' ? $judul_halaman . ' — RAMS' : 'RAMS — Rekognisi dan Prestasi';
$kelas_body    = isset($kelas_body) ? $kelas_body : '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($judul_tab, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>aset/css/gaya.css">
</head>
<body<?= $kelas_body !== '' ? ' class="' . htmlspecialchars($kelas_body, ENT_QUOTES, 'UTF-8') . '"' : '' ?>>

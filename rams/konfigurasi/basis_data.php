<?php
/**
 * Koneksi basis data RAMS (satu-satunya tempat koneksi dibuat).
 *
 * Cara pakai di setiap halaman/proses:
 *     require __DIR__ . '/../konfigurasi/basis_data.php';
 *
 * Setelah di-require tersedia:
 *   $koneksi   objek mysqli ke database `rams`
 *   BASE_URL   awalan URL untuk href, src, dan redirect, misalnya BASE_URL . 'masuk.php'
 *   sesi PHP   sudah aktif ($_SESSION siap dipakai)
 *   fungsi bantu dari konfigurasi/fungsi.php (e(), daftar kategori, label, dll.)
 */

// Aman jika file ini ter-require lebih dari sekali (misalnya lewat pemeriksaan/ lalu langsung).
if (defined('BASE_URL')) {
    return;
}

// Sesuaikan jika pengaturan MySQL di laptop berbeda (bawaan Laragon: root tanpa sandi).
const DB_HOST = 'localhost';
const DB_USER = 'root';
const DB_PASS = '';
const DB_NAME = 'rams';

// Alamat aplikasi: http://localhost/rams/
define('BASE_URL', '/rams/');

// Sesi dimulai sekali di sini saja.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Kesalahan query langsung menjadi exception, bukan diam-diam gagal.
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $koneksi = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    $koneksi->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    // Tampilkan pesan yang jelas, bukan halaman putih kosong.
    http_response_code(500);
    echo '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><title>Basis data tidak terhubung — RAMS</title></head>';
    echo '<body style="font-family:sans-serif;max-width:640px;margin:60px auto;padding:0 20px">';
    echo '<h1>Basis data tidak terhubung</h1>';
    echo '<p>Aplikasi RAMS tidak dapat terhubung ke database <code>' . DB_NAME . '</code>.</p>';
    echo '<p>Periksa: MySQL di Laragon sudah berjalan, database <code>' . DB_NAME . '</code> sudah dibuat dengan mengimpor <code>basis_data/rams.sql</code>, dan pengaturan di <code>konfigurasi/basis_data.php</code> sudah benar.</p>';
    echo '<p><small>Detail: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</small></p>';
    echo '</body></html>';
    exit;
}

// Fungsi bantu dan daftar pilihan ikut dimuat agar tersedia di semua file.
require_once __DIR__ . '/fungsi.php';

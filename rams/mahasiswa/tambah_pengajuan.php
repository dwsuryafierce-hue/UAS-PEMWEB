<?php
/**
 * Pengajuan baru: form mengirim prestasi.
 * Dikirim (POST) ke aksi/simpan_pengajuan.php (Yusa).
 * Pemilik: Surplag
 */
require __DIR__ . '/../konfigurasi/basis_data.php';
require __DIR__ . '/../pemeriksaan/cek_mahasiswa.php';

// Jika proses simpan gagal dan Yusa menyimpan isian sebelumnya di $_SESSION['isian_lama'],
// form diisi ulang supaya mahasiswa tidak mengetik dari awal.
$isian = $_SESSION['isian_lama'] ?? [];
unset($_SESSION['isian_lama']);

$aksi_form   = BASE_URL . 'aksi/simpan_pengajuan.php';
$teks_tombol = 'Kirim pengajuan';

$judul_halaman = 'Pengajuan Baru';
require __DIR__ . '/../komponen/kepala.php';
require __DIR__ . '/../komponen/navigasi.php';
?>
<main class="konten">

  <div class="kepala-halaman">
    <div>
      <h1>Pengajuan baru</h1>
      <p>Isi data prestasi dengan lengkap. Isian bertanda opsional boleh dikosongkan.</p>
    </div>
  </div>

  <?php require __DIR__ . '/form_pengajuan.php'; ?>

</main>
<?php require __DIR__ . '/../komponen/kaki.php'; ?>

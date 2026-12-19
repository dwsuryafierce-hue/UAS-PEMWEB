<?php
/**
 * Ubah / perbaiki pengajuan.
 * Boleh dibuka hanya jika: (status Terkirim DAN belum punya riwayat keputusan) ATAU status Tolak.
 * Dikirim (POST) ke aksi/ubah_pengajuan.php (Yusa), yang memeriksa ulang aturan ini saat menyimpan.
 * Pemilik: Surplag
 */
require __DIR__ . '/../konfigurasi/basis_data.php';
require __DIR__ . '/../pemeriksaan/cek_mahasiswa.php';

$id_pengguna  = (int) $_SESSION['id_pengguna'];
$id_pengajuan = (int) ($_GET['id'] ?? 0);

// Ambil pengajuan HANYA jika milik sendiri, sekaligus jumlah riwayat keputusannya
$q = $koneksi->prepare(
    'SELECT p.*,
            (SELECT COUNT(*) FROM riwayat_verifikasi r WHERE r.id_pengajuan = p.id_pengajuan) AS jumlah_riwayat
     FROM pengajuan p
     WHERE p.id_pengajuan = ? AND p.id_pengguna = ?'
);
$q->bind_param('ii', $id_pengajuan, $id_pengguna);
$q->execute();
$pengajuan = $q->get_result()->fetch_assoc();

if (!$pengajuan) {
    atur_pesan('gagal', 'Pengajuan tidak ditemukan.');
    alihkan('mahasiswa/pengajuan.php');
}

$boleh_ubah = ($pengajuan['status'] === 'terkirim' && (int) $pengajuan['jumlah_riwayat'] === 0)
           || $pengajuan['status'] === 'tolak';

if (!$boleh_ubah) {
    atur_pesan('gagal', $pengajuan['status'] === 'terbit'
        ? 'Pengajuan yang sudah Terbit tidak dapat diubah.'
        : 'Pengajuan ini sedang diproses Tim Media sehingga tidak dapat diubah.');
    alihkan('mahasiswa/detail_pengajuan.php?id=' . $id_pengajuan);
}

$ditolak = $pengajuan['status'] === 'tolak';
$alasan  = null;
if ($ditolak) {
    $q = $koneksi->prepare(
        "SELECT catatan, diperiksa_pada FROM riwayat_verifikasi
         WHERE id_pengajuan = ? AND keputusan = 'tolak'
         ORDER BY diperiksa_pada DESC, id_verifikasi DESC
         LIMIT 1"
    );
    $q->bind_param('i', $id_pengajuan);
    $q->execute();
    $alasan = $q->get_result()->fetch_assoc();
}

// Isian lama dari proses yang gagal (jika ada) diutamakan, selain itu data dari database
$isian = $_SESSION['isian_lama'] ?? $pengajuan;
unset($_SESSION['isian_lama']);

$aksi_form    = BASE_URL . 'aksi/ubah_pengajuan.php';
$teks_tombol  = $ditolak ? 'Kirim ulang' : 'Simpan perubahan';
$tautan_batal = BASE_URL . 'mahasiswa/detail_pengajuan.php?id=' . $id_pengajuan;

$judul_halaman = $ditolak ? 'Perbaiki Pengajuan' : 'Ubah Pengajuan';
require __DIR__ . '/../komponen/kepala.php';
require __DIR__ . '/../komponen/navigasi.php';
?>
<main class="konten">

  <div class="kepala-halaman">
    <div>
      <h1><?= $ditolak ? 'Perbaiki pengajuan' : 'Ubah pengajuan' ?></h1>
      <p><?= e($pengajuan['judul']) ?> · <?= chip_status($pengajuan['status']) ?></p>
    </div>
  </div>

  <?php if ($ditolak): ?>
    <section class="kotak kotak-tolak">
      <h2>Alasan penolakan</h2>
      <p><?= e($alasan['catatan'] ?? '–') ?></p>
      <?php if ($alasan): ?>
        <p><small>Diperiksa <?= format_tanggal($alasan['diperiksa_pada'], true) ?></small></p>
      <?php endif; ?>
      <p><small>Setelah dikirim ulang, status kembali menjadi Terkirim dan diperiksa lagi oleh Tim Media.</small></p>
    </section>
  <?php endif; ?>

  <?php require __DIR__ . '/form_pengajuan.php'; ?>

</main>
<?php require __DIR__ . '/../komponen/kaki.php'; ?>

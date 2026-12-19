<?php
/**
 * Dasbor mahasiswa: ringkasan pengajuan milik sendiri.
 * Pemilik: Surplag
 */
require __DIR__ . '/../konfigurasi/basis_data.php';
require __DIR__ . '/../pemeriksaan/cek_mahasiswa.php';

$id_pengguna = (int) $_SESSION['id_pengguna'];

// Data akun (nama + NIM) untuk banner
$q = $koneksi->prepare('SELECT nama_lengkap, nomor_identitas FROM pengguna WHERE id_pengguna = ?');
$q->bind_param('i', $id_pengguna);
$q->execute();
$akun = $q->get_result()->fetch_assoc();

// Jumlah per status (hanya milik sendiri)
$q = $koneksi->prepare(
    "SELECT COUNT(*)               AS total,
            SUM(status = 'terkirim') AS terkirim,
            SUM(status = 'tolak')    AS tolak,
            SUM(status = 'terbit')   AS terbit
     FROM pengajuan
     WHERE id_pengguna = ?"
);
$q->bind_param('i', $id_pengguna);
$q->execute();
$jumlah = array_map('intval', $q->get_result()->fetch_assoc());

// Pengajuan yang sedang ditolak + alasan penolakan terakhir
$q = $koneksi->prepare(
    "SELECT p.id_pengajuan, p.judul,
            (SELECT r.catatan FROM riwayat_verifikasi r
             WHERE r.id_pengajuan = p.id_pengajuan AND r.keputusan = 'tolak'
             ORDER BY r.diperiksa_pada DESC, r.id_verifikasi DESC
             LIMIT 1) AS alasan
     FROM pengajuan p
     WHERE p.id_pengguna = ? AND p.status = 'tolak'
     ORDER BY p.diubah_pada DESC"
);
$q->bind_param('i', $id_pengguna);
$q->execute();
$ditolak = $q->get_result()->fetch_all(MYSQLI_ASSOC);

// Lima pengajuan terbaru
$q = $koneksi->prepare(
    'SELECT id_pengajuan, judul, kategori, tingkat_kegiatan, tanggal_kegiatan, status
     FROM pengajuan
     WHERE id_pengguna = ?
     ORDER BY dibuat_pada DESC, id_pengajuan DESC
     LIMIT 5'
);
$q->bind_param('i', $id_pengguna);
$q->execute();
$terbaru = $q->get_result()->fetch_all(MYSQLI_ASSOC);

$judul_halaman = 'Dasbor';
require __DIR__ . '/../komponen/kepala.php';
require __DIR__ . '/../komponen/navigasi.php';
?>
<main class="konten">

  <section class="banner">
    <div>
      <h1>Halo, <?= e($akun['nama_lengkap'] ?? $_SESSION['nama_lengkap']) ?></h1>
      <p>NIM <?= e($akun['nomor_identitas'] ?? '–') ?></p>
    </div>
    <a class="tombol tombol-utama" href="<?= BASE_URL ?>mahasiswa/tambah_pengajuan.php">Ajukan prestasi</a>
  </section>

  <section class="grid-kartu">
    <div class="kartu kartu-angka">
      <span class="kartu-label">Total pengajuan</span>
      <strong class="kartu-nilai"><?= $jumlah['total'] ?></strong>
    </div>
    <div class="kartu kartu-angka kartu-terkirim">
      <span class="kartu-label">Terkirim</span>
      <strong class="kartu-nilai"><?= $jumlah['terkirim'] ?></strong>
    </div>
    <div class="kartu kartu-angka kartu-tolak">
      <span class="kartu-label">Tolak</span>
      <strong class="kartu-nilai"><?= $jumlah['tolak'] ?></strong>
    </div>
    <div class="kartu kartu-angka kartu-terbit">
      <span class="kartu-label">Terbit</span>
      <strong class="kartu-nilai"><?= $jumlah['terbit'] ?></strong>
    </div>
  </section>

  <?php if ($ditolak): ?>
    <section class="kotak kotak-tolak">
      <h2><?= count($ditolak) ?> pengajuan ditolak</h2>
      <?php foreach ($ditolak as $p): ?>
        <div class="kotak-baris">
          <div>
            <strong><?= e($p['judul']) ?></strong>
            <p>Alasan: <?= e($p['alasan'] ?? '–') ?></p>
          </div>
          <a class="tombol tombol-bahaya" href="<?= BASE_URL ?>mahasiswa/ubah_pengajuan.php?id=<?= (int) $p['id_pengajuan'] ?>">Perbaiki</a>
        </div>
      <?php endforeach; ?>
    </section>
  <?php endif; ?>

  <section class="kartu">
    <div class="kartu-kepala">
      <h2>Pengajuan terbaru</h2>
      <a href="<?= BASE_URL ?>mahasiswa/pengajuan.php">Lihat semua</a>
    </div>

    <?php if (!$terbaru): ?>
      <p class="kosong">Belum ada pengajuan. Ajukan prestasi pertamamu.</p>
    <?php else: ?>
      <div class="tabel-bungkus">
        <table class="tabel">
          <thead>
            <tr>
              <th>Judul prestasi</th>
              <th>Kategori</th>
              <th>Tingkat</th>
              <th>Tanggal kegiatan</th>
              <th>Status</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($terbaru as $p): ?>
              <tr>
                <td><?= e($p['judul']) ?></td>
                <td><?= e(label_kategori($p['kategori'])) ?></td>
                <td><?= e(label_tingkat($p['tingkat_kegiatan'])) ?></td>
                <td><?= format_tanggal($p['tanggal_kegiatan']) ?></td>
                <td><?= chip_status($p['status']) ?></td>
                <td><a class="tombol tombol-kedua" href="<?= BASE_URL ?>mahasiswa/detail_pengajuan.php?id=<?= (int) $p['id_pengajuan'] ?>">Detail</a></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>

</main>
<?php require __DIR__ . '/../komponen/kaki.php'; ?>

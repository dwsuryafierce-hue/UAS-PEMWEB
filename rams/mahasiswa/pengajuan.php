<?php
/**
 * Pengajuan saya: daftar semua pengajuan milik sendiri + pencarian.
 * Pemilik: Surplag
 */
require __DIR__ . '/../konfigurasi/basis_data.php';
require __DIR__ . '/../pemeriksaan/cek_mahasiswa.php';

$id_pengguna = (int) $_SESSION['id_pengguna'];
$cari = trim((string) ($_GET['cari'] ?? ''));

if ($cari !== '') {
    // Cari di judul atau nama kegiatan (sebagian kata pun ketemu)
    $pola = '%' . $cari . '%';
    $q = $koneksi->prepare(
        'SELECT id_pengajuan, judul, nama_kegiatan, kategori, subkategori, tingkat_kegiatan, tanggal_kegiatan, status
         FROM pengajuan
         WHERE id_pengguna = ? AND (judul LIKE ? OR nama_kegiatan LIKE ?)
         ORDER BY dibuat_pada DESC, id_pengajuan DESC'
    );
    $q->bind_param('iss', $id_pengguna, $pola, $pola);
} else {
    $q = $koneksi->prepare(
        'SELECT id_pengajuan, judul, nama_kegiatan, kategori, subkategori, tingkat_kegiatan, tanggal_kegiatan, status
         FROM pengajuan
         WHERE id_pengguna = ?
         ORDER BY dibuat_pada DESC, id_pengajuan DESC'
    );
    $q->bind_param('i', $id_pengguna);
}
$q->execute();
$daftar = $q->get_result()->fetch_all(MYSQLI_ASSOC);

$judul_halaman = 'Pengajuan Saya';
require __DIR__ . '/../komponen/kepala.php';
require __DIR__ . '/../komponen/navigasi.php';
?>
<main class="konten">

  <div class="kepala-halaman">
    <h1>Pengajuan saya</h1>
    <a class="tombol tombol-utama" href="<?= BASE_URL ?>mahasiswa/tambah_pengajuan.php">Ajukan prestasi</a>
  </div>

  <form class="form-cari" method="get" action="">
    <input type="search" name="cari" value="<?= e($cari) ?>" placeholder="Cari judul atau nama kegiatan">
    <button type="submit" class="tombol tombol-kedua">Cari</button>
    <?php if ($cari !== ''): ?>
      <a class="tombol tombol-kedua" href="<?= BASE_URL ?>mahasiswa/pengajuan.php">Reset</a>
    <?php endif; ?>
  </form>

  <section class="kartu">
    <?php if (!$daftar && $cari !== ''): ?>
      <p class="kosong">Tidak ada pengajuan yang cocok dengan "<?= e($cari) ?>".</p>

    <?php elseif (!$daftar): ?>
      <div class="kosong">
        <p>Belum ada pengajuan.</p>
        <a class="tombol tombol-utama" href="<?= BASE_URL ?>mahasiswa/tambah_pengajuan.php">Ajukan prestasi</a>
      </div>

    <?php else: ?>
      <div class="tabel-bungkus">
        <table class="tabel">
          <thead>
            <tr>
              <th>Judul prestasi</th>
              <th>Kegiatan</th>
              <th>Kategori</th>
              <th>Tingkat</th>
              <th>Tanggal kegiatan</th>
              <th>Status</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($daftar as $p): ?>
              <tr>
                <td><?= e($p['judul']) ?></td>
                <td><?= e($p['nama_kegiatan']) ?></td>
                <td><?= e(label_kategori($p['kategori'])) ?><br><small><?= e($p['subkategori']) ?></small></td>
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

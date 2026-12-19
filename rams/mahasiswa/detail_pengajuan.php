<?php
/**
 * Detail satu pengajuan milik sendiri: data lengkap, riwayat keputusan, tautan publikasi.
 * Tombol Ubah/Hapus hanya untuk Terkirim yang belum punya riwayat; tombol Perbaiki untuk Tolak.
 * Hapus dikirim (POST) ke aksi/hapus_pengajuan.php (Yusa).
 * Pemilik: Surplag
 */
require __DIR__ . '/../konfigurasi/basis_data.php';
require __DIR__ . '/../pemeriksaan/cek_mahasiswa.php';

$id_pengguna  = (int) $_SESSION['id_pengguna'];
$id_pengajuan = (int) ($_GET['id'] ?? 0);

// WHERE id_pengguna = ? -> mahasiswa lain tidak bisa melihat dengan mengganti ?id= di URL
$q = $koneksi->prepare('SELECT * FROM pengajuan WHERE id_pengajuan = ? AND id_pengguna = ?');
$q->bind_param('ii', $id_pengajuan, $id_pengguna);
$q->execute();
$p = $q->get_result()->fetch_assoc();

$riwayat = [];
$publikasi = [];
if ($p) {
    $q = $koneksi->prepare(
        'SELECT r.keputusan, r.catatan, r.diperiksa_pada, u.nama_lengkap AS pemeriksa
         FROM riwayat_verifikasi r
         JOIN pengguna u ON u.id_pengguna = r.id_pemeriksa
         WHERE r.id_pengajuan = ?
         ORDER BY r.diperiksa_pada DESC, r.id_verifikasi DESC'
    );
    $q->bind_param('i', $id_pengajuan);
    $q->execute();
    $riwayat = $q->get_result()->fetch_all(MYSQLI_ASSOC);

    $q = $koneksi->prepare(
        'SELECT media_publikasi, tautan_publikasi, diterbitkan_pada
         FROM publikasi
         WHERE id_pengajuan = ?
         ORDER BY diterbitkan_pada ASC, id_publikasi ASC'
    );
    $q->bind_param('i', $id_pengajuan);
    $q->execute();
    $publikasi = $q->get_result()->fetch_all(MYSQLI_ASSOC);
}

$boleh_ubah_hapus = $p && $p['status'] === 'terkirim' && count($riwayat) === 0;
$boleh_perbaiki   = $p && $p['status'] === 'tolak';

$judul_halaman = 'Detail Pengajuan';
require __DIR__ . '/../komponen/kepala.php';
require __DIR__ . '/../komponen/navigasi.php';
?>
<main class="konten">

<?php if (!$p): ?>
  <section class="kartu kosong">
    <h1>Pengajuan tidak ditemukan</h1>
    <p>Pengajuan ini tidak ada atau bukan milikmu.</p>
    <a class="tombol tombol-kedua" href="<?= BASE_URL ?>mahasiswa/pengajuan.php">Kembali ke pengajuan saya</a>
  </section>

<?php else: ?>
  <div class="kepala-halaman">
    <div>
      <a href="<?= BASE_URL ?>mahasiswa/pengajuan.php">&larr; Pengajuan saya</a>
      <h1><?= e($p['judul']) ?></h1>
      <p><?= chip_status($p['status']) ?></p>
    </div>

    <div class="grup-tombol">
      <?php if ($boleh_perbaiki): ?>
        <a class="tombol tombol-bahaya" href="<?= BASE_URL ?>mahasiswa/ubah_pengajuan.php?id=<?= (int) $p['id_pengajuan'] ?>">Perbaiki</a>
      <?php endif; ?>

      <?php if ($boleh_ubah_hapus): ?>
        <a class="tombol tombol-kedua" href="<?= BASE_URL ?>mahasiswa/ubah_pengajuan.php?id=<?= (int) $p['id_pengajuan'] ?>">Ubah</a>
        <!-- data-konfirmasi dibaca skrip.js (Alvin) untuk menampilkan konfirmasi sebelum form dikirim -->
        <form method="post" action="<?= BASE_URL ?>aksi/hapus_pengajuan.php" class="form-sebaris"
              data-konfirmasi="Yakin hapus pengajuan ini?">
          <input type="hidden" name="id_pengajuan" value="<?= (int) $p['id_pengajuan'] ?>">
          <button type="submit" class="tombol tombol-bahaya">Hapus</button>
        </form>
      <?php endif; ?>
    </div>
  </div>

  <?php if ($p['status'] === 'tolak' && $riwayat && $riwayat[0]['keputusan'] === 'tolak'): ?>
    <section class="kotak kotak-tolak">
      <h2>Pengajuan ditolak</h2>
      <p>Alasan: <?= e($riwayat[0]['catatan'] ?? '–') ?></p>
      <p><small>Perbaiki data lalu kirim ulang agar diperiksa kembali.</small></p>
    </section>
  <?php endif; ?>

  <?php if ($publikasi): ?>
    <section class="kotak kotak-terbit">
      <h2>Sudah dipublikasikan</h2>
      <ul class="daftar-tautan">
        <?php foreach ($publikasi as $pub): ?>
          <li>
            <strong><?= e(label_media($pub['media_publikasi'])) ?></strong> ·
            <a href="<?= e($pub['tautan_publikasi']) ?>" target="_blank" rel="noopener"><?= e($pub['tautan_publikasi']) ?></a>
            <small>(<?= format_tanggal($pub['diterbitkan_pada']) ?>)</small>
          </li>
        <?php endforeach; ?>
      </ul>
    </section>
  <?php endif; ?>

  <section class="kartu">
    <h2>Data prestasi</h2>
    <dl class="daftar-data">
      <dt>Kategori</dt>           <dd><?= e(label_kategori($p['kategori'])) ?> · <?= e($p['subkategori']) ?></dd>
      <dt>Nama kegiatan</dt>      <dd><?= e($p['nama_kegiatan']) ?></dd>
      <dt>Penyelenggara</dt>      <dd><?= e($p['penyelenggara']) ?></dd>
      <dt>Tanggal kegiatan</dt>   <dd><?= format_tanggal($p['tanggal_kegiatan']) ?></dd>
      <dt>Lokasi</dt>             <dd><?= $p['lokasi'] !== null && $p['lokasi'] !== '' ? e($p['lokasi']) : '–' ?></dd>
      <dt>Tingkat kegiatan</dt>   <dd><?= e(label_tingkat($p['tingkat_kegiatan'])) ?></dd>
      <dt>Capaian</dt>            <dd><?= e($p['capaian']) ?></dd>
      <dt>Deskripsi</dt>          <dd><?= nl2br(e($p['deskripsi'])) ?></dd>
      <dt>Tautan bukti</dt>
      <dd>
        <?php if (!empty($p['tautan_bukti'])): ?>
          <a href="<?= e($p['tautan_bukti']) ?>" target="_blank" rel="noopener"><?= e($p['tautan_bukti']) ?></a>
        <?php else: ?>
          –
        <?php endif; ?>
      </dd>
      <dt>Dikirim</dt>            <dd><?= format_tanggal($p['dibuat_pada'], true) ?></dd>
      <dt>Terakhir diubah</dt>    <dd><?= format_tanggal($p['diubah_pada'], true) ?></dd>
    </dl>
  </section>

  <section class="kartu">
    <h2>Riwayat keputusan</h2>
    <?php if (!$riwayat): ?>
      <p class="kosong">Belum ada keputusan. Pengajuan menunggu pemeriksaan Tim Media.</p>
    <?php else: ?>
      <div class="tabel-bungkus">
        <table class="tabel">
          <thead>
            <tr><th>Tanggal</th><th>Keputusan</th><th>Catatan</th><th>Pemeriksa</th></tr>
          </thead>
          <tbody>
            <?php foreach ($riwayat as $r): ?>
              <tr>
                <td><?= format_tanggal($r['diperiksa_pada'], true) ?></td>
                <td><?= chip_status($r['keputusan']) ?></td>
                <td><?= $r['catatan'] !== null && $r['catatan'] !== '' ? nl2br(e($r['catatan'])) : '–' ?></td>
                <td><?= e($r['pemeriksa']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>
<?php endif; ?>

</main>
<?php require __DIR__ . '/../komponen/kaki.php'; ?>

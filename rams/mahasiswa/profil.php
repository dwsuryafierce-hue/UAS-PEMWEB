<?php
/**
 * (+) Profil mahasiswa: lihat data akun, ubah nama, ganti kata sandi.
 * Dikirim (POST) ke aksi/ubah_profil.php (Yusa) dengan field:
 *   nama_lengkap, kata_sandi_lama, kata_sandi_baru (boleh kosong jika tidak ganti sandi)
 * Pemilik: Surplag
 */
require __DIR__ . '/../konfigurasi/basis_data.php';
require __DIR__ . '/../pemeriksaan/cek_mahasiswa.php';

$id_pengguna = (int) $_SESSION['id_pengguna'];

// Kolom kata_sandi sengaja tidak diambil
$q = $koneksi->prepare('SELECT nama_lengkap, nomor_identitas, surel, dibuat_pada FROM pengguna WHERE id_pengguna = ?');
$q->bind_param('i', $id_pengguna);
$q->execute();
$akun = $q->get_result()->fetch_assoc();

$judul_halaman = 'Profil';
require __DIR__ . '/../komponen/kepala.php';
require __DIR__ . '/../komponen/navigasi.php';
?>
<main class="konten">

  <div class="kepala-halaman">
    <h1>Profil</h1>
  </div>

  <div class="grid-dua">
    <section class="kartu">
      <h2>Data akun</h2>
      <dl class="daftar-data">
        <dt>Nama lengkap</dt> <dd><?= e($akun['nama_lengkap']) ?></dd>
        <dt>NIM</dt>          <dd><?= e($akun['nomor_identitas'] ?? '–') ?></dd>
        <dt>Surel</dt>        <dd><?= e($akun['surel']) ?></dd>
        <dt>Peran</dt>        <dd>Mahasiswa</dd>
        <dt>Terdaftar</dt>    <dd><?= format_tanggal($akun['dibuat_pada']) ?></dd>
      </dl>
      <p><small>NIM dan surel tidak dapat diubah.</small></p>
    </section>

    <section class="kartu">
      <h2>Ubah profil</h2>
      <form method="post" action="<?= BASE_URL ?>aksi/ubah_profil.php">
        <label for="nama_lengkap">Nama lengkap</label>
        <input type="text" id="nama_lengkap" name="nama_lengkap" maxlength="150" required
               value="<?= e($akun['nama_lengkap']) ?>">

        <h3>Ganti kata sandi</h3>
        <p><small>Kosongkan dua isian di bawah jika tidak ingin mengganti kata sandi.</small></p>

        <label for="kata_sandi_lama">Kata sandi lama</label>
        <input type="password" id="kata_sandi_lama" name="kata_sandi_lama" autocomplete="current-password">

        <label for="kata_sandi_baru">Kata sandi baru <small>(minimal 8 karakter)</small></label>
        <input type="password" id="kata_sandi_baru" name="kata_sandi_baru" minlength="8" autocomplete="new-password">

        <div class="form-tombol">
          <button type="submit" class="tombol tombol-utama">Simpan</button>
        </div>
      </form>
    </section>
  </div>

</main>
<?php require __DIR__ . '/../komponen/kaki.php'; ?>

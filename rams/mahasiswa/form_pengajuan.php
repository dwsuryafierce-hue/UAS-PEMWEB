<?php
/**
 * (+) Potongan form pengajuan yang dipakai bersama oleh
 *     tambah_pengajuan.php dan ubah_pengajuan.php supaya isiannya tidak ditulis dua kali.
 * Pemilik: Surplag. Tidak dibuka langsung lewat URL.
 *
 * Variabel yang harus disiapkan sebelum require:
 *   $isian        array nilai isian (kunci = nama field), boleh kosong
 *   $aksi_form    URL tujuan POST
 *   $teks_tombol  teks tombol kirim
 *   $id_pengajuan (opsional) diisi saat mengubah, dikirim sebagai field tersembunyi
 *
 * Nama field (name=) sesuai kontrak tabel 3.4 dengan Yusa:
 *   judul, kategori, subkategori, nama_kegiatan, penyelenggara, tanggal_kegiatan,
 *   lokasi, tingkat_kegiatan, capaian, deskripsi, tautan_bukti (+ id_pengajuan saat ubah)
 *
 * Subkategori: semua pilihan dicetak dengan atribut data-kategori, lalu skrip.js (Alvin)
 * menyembunyikan yang tidak sesuai dengan kategori terpilih. Tanpa JavaScript form tetap bisa
 * dipakai karena pilihan dikelompokkan dengan <optgroup>.
 */
if (!isset($isian, $aksi_form, $teks_tombol)) {
    http_response_code(404);
    exit;
}

$nilai = static fn(string $kunci): string => (string) ($isian[$kunci] ?? '');
?>
<form class="form-pengajuan" method="post" action="<?= e($aksi_form) ?>">
  <?php if (!empty($id_pengajuan)): ?>
    <input type="hidden" name="id_pengajuan" value="<?= (int) $id_pengajuan ?>">
  <?php endif; ?>

  <div class="form-tata">
    <div class="form-kolom-utama">

      <fieldset class="kartu">
        <legend>1. Jenis prestasi</legend>

        <label for="judul">Judul prestasi</label>
        <input type="text" id="judul" name="judul" maxlength="255" required
               value="<?= e($nilai('judul')) ?>" placeholder="Contoh: Juara II Gemastik Pemrograman 2026">

        <div class="form-grid">
          <div>
            <label for="kategori">Kategori</label>
            <select id="kategori" name="kategori" required>
              <option value="">Pilih kategori</option>
              <?php foreach (DAFTAR_KATEGORI as $kunci => $label): ?>
                <option value="<?= e($kunci) ?>" <?= $nilai('kategori') === $kunci ? 'selected' : '' ?>><?= e($label) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div>
            <label for="subkategori">Subkategori</label>
            <select id="subkategori" name="subkategori" required>
              <option value="">Pilih subkategori</option>
              <?php foreach (DAFTAR_SUBKATEGORI as $kategori => $daftar_sub): ?>
                <optgroup label="<?= e(label_kategori($kategori)) ?>" data-kategori="<?= e($kategori) ?>">
                  <?php foreach ($daftar_sub as $sub): ?>
                    <option value="<?= e($sub) ?>" data-kategori="<?= e($kategori) ?>"
                      <?= ($nilai('kategori') === $kategori && $nilai('subkategori') === $sub) ? 'selected' : '' ?>><?= e($sub) ?></option>
                  <?php endforeach; ?>
                </optgroup>
              <?php endforeach; ?>
            </select>
          </div>

          <div>
            <label for="tingkat_kegiatan">Tingkat kegiatan</label>
            <select id="tingkat_kegiatan" name="tingkat_kegiatan" required>
              <option value="">Pilih tingkat</option>
              <?php foreach (DAFTAR_TINGKAT as $kunci => $label): ?>
                <option value="<?= e($kunci) ?>" <?= $nilai('tingkat_kegiatan') === $kunci ? 'selected' : '' ?>><?= e($label) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div>
            <label for="capaian">Capaian</label>
            <input type="text" id="capaian" name="capaian" maxlength="150" required
                   value="<?= e($nilai('capaian')) ?>" placeholder="Contoh: Juara I atau Finalis">
          </div>
        </div>
      </fieldset>

      <fieldset class="kartu">
        <legend>2. Detail kegiatan</legend>

        <label for="nama_kegiatan">Nama kegiatan</label>
        <input type="text" id="nama_kegiatan" name="nama_kegiatan" maxlength="255" required
               value="<?= e($nilai('nama_kegiatan')) ?>">

        <div class="form-grid">
          <div>
            <label for="penyelenggara">Penyelenggara</label>
            <input type="text" id="penyelenggara" name="penyelenggara" maxlength="150" required
                   value="<?= e($nilai('penyelenggara')) ?>">
          </div>

          <div>
            <label for="tanggal_kegiatan">Tanggal kegiatan</label>
            <input type="date" id="tanggal_kegiatan" name="tanggal_kegiatan" required
                   value="<?= e($nilai('tanggal_kegiatan')) ?>">
          </div>

          <div>
            <label for="lokasi">Lokasi <small>(opsional)</small></label>
            <input type="text" id="lokasi" name="lokasi" maxlength="150"
                   value="<?= e($nilai('lokasi')) ?>">
          </div>

          <div>
            <label for="tautan_bukti">Tautan bukti pendukung <small>(opsional)</small></label>
            <input type="url" id="tautan_bukti" name="tautan_bukti" maxlength="500"
                   value="<?= e($nilai('tautan_bukti')) ?>" placeholder="https://...">
          </div>
        </div>

        <label for="deskripsi">Deskripsi/keterangan</label>
        <textarea id="deskripsi" name="deskripsi" rows="5" required><?= e($nilai('deskripsi')) ?></textarea>
      </fieldset>
    </div>

    <aside class="kartu kartu-gelap form-samping">
      <h3>Setelah dikirim</h3>
      <ol>
        <li>Pengajuan berstatus <strong>Terkirim</strong> dan menunggu pemeriksaan Tim Media.</li>
        <li>Jika ditolak, alasannya tampil di dasbor dan kamu bisa memperbaiki lalu mengirim ulang.</li>
        <li>Jika layak, Tim Media memublikasikannya dan status menjadi <strong>Terbit</strong> beserta tautannya.</li>
      </ol>
      <p><small>Pengajuan masih bisa diubah atau dihapus selama belum diperiksa Tim Media.</small></p>
    </aside>
  </div>

  <div class="form-tombol">
    <a class="tombol tombol-kedua" href="<?= e($tautan_batal ?? BASE_URL . 'mahasiswa/pengajuan.php') ?>">Batal</a>
    <button type="submit" class="tombol tombol-utama"><?= e($teks_tombol) ?></button>
  </div>
</form>

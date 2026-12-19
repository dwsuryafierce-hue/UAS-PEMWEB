-- =====================================================================
-- RAMS - Recognition and Achievement Management System
-- Skema basis data (bagian 9 spesifikasi) + data awal untuk demo
--
-- Cara impor: hapus dulu database `rams` lama (jika ada), lalu impor
-- file ini lewat HeidiSQL / phpMyAdmin / terminal:
--     mysql -u root < basis_data/rams.sql
--
-- Akun demo
--   Tim Media  : media@rams.test  / media123
--   Mahasiswa  : budi@rams.test   / mahasiswa123   (NIM 2215101001)
--   Mahasiswa  : sari@rams.test   / mahasiswa123   (NIM 2215101002)
--   (Mahasiswa kedua dipakai untuk uji: mahasiswa A tidak boleh
--    membuka pengajuan mahasiswa B.)
-- =====================================================================

CREATE DATABASE rams CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE rams;

-- ---------------------------------------------------------------------
-- Struktur tabel
-- ---------------------------------------------------------------------

CREATE TABLE pengguna (
  id_pengguna INT AUTO_INCREMENT PRIMARY KEY,
  nama_lengkap VARCHAR(150) NOT NULL,
  nomor_identitas VARCHAR(30) UNIQUE,
  surel VARCHAR(150) NOT NULL UNIQUE,
  kata_sandi VARCHAR(255) NOT NULL,
  peran ENUM('mahasiswa','media') NOT NULL,
  dibuat_pada DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE pengajuan (
  id_pengajuan INT AUTO_INCREMENT PRIMARY KEY,
  id_pengguna INT NOT NULL,
  kategori ENUM('akademik','nonakademik') NOT NULL,
  subkategori VARCHAR(100) NOT NULL,
  judul VARCHAR(255) NOT NULL,
  nama_kegiatan VARCHAR(255) NOT NULL,
  penyelenggara VARCHAR(150) NOT NULL,
  tanggal_kegiatan DATE NOT NULL,
  lokasi VARCHAR(150),
  tingkat_kegiatan ENUM('institusi','kabupaten_kota',
    'provinsi','nasional','internasional') NOT NULL,
  capaian VARCHAR(150) NOT NULL,
  deskripsi TEXT NOT NULL,
  tautan_bukti VARCHAR(500),
  status ENUM('terkirim','tolak','terbit')
    NOT NULL DEFAULT 'terkirim',
  dibuat_pada DATETIME DEFAULT CURRENT_TIMESTAMP,
  diubah_pada DATETIME DEFAULT CURRENT_TIMESTAMP
    ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY(id_pengguna) REFERENCES pengguna(id_pengguna)
) ENGINE=InnoDB;

CREATE TABLE riwayat_verifikasi (
  id_verifikasi INT AUTO_INCREMENT PRIMARY KEY,
  id_pengajuan INT NOT NULL,
  id_pemeriksa INT NOT NULL,
  keputusan ENUM('tolak','terbit') NOT NULL,
  catatan TEXT,
  diperiksa_pada DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY(id_pengajuan)
    REFERENCES pengajuan(id_pengajuan),
  FOREIGN KEY(id_pemeriksa) REFERENCES pengguna(id_pengguna)
) ENGINE=InnoDB;

CREATE TABLE publikasi (
  id_publikasi INT AUTO_INCREMENT PRIMARY KEY,
  id_pengajuan INT NOT NULL,
  id_penerbit INT NOT NULL,
  media_publikasi ENUM('instagram','situs_web',
    'facebook','lainnya') NOT NULL,
  tautan_publikasi VARCHAR(500) NOT NULL,
  diterbitkan_pada DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY(id_pengajuan)
    REFERENCES pengajuan(id_pengajuan),
  FOREIGN KEY(id_penerbit) REFERENCES pengguna(id_pengguna)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Data awal
-- ---------------------------------------------------------------------

-- Kata sandi di-hash dengan password_hash(..., PASSWORD_DEFAULT).
-- Tim Media tidak punya NIM, jadi nomor_identitas = NULL (bukan '').
INSERT INTO pengguna (id_pengguna, nama_lengkap, nomor_identitas, surel, kata_sandi, peran, dibuat_pada) VALUES
(1, 'Admin Tim Media', NULL,         'media@rams.test', '$2y$10$e24FyCuEmqUmLg0ubmlVF.ZslVjmoA7o4qZZzyT2lL0ustDNpaBnK', 'media',     '2026-09-01 08:00:00'),
(2, 'Budi Santoso',    '2215101001', 'budi@rams.test',  '$2y$10$7u6Lw53oEnn3mJYIt1e71ull0fMlEPsZLDuImumIH/9ggze2.0qmm', 'mahasiswa', '2026-09-02 09:15:00'),
(3, 'Sari Dewi',       '2215101002', 'sari@rams.test',  '$2y$10$7u6Lw53oEnn3mJYIt1e71ull0fMlEPsZLDuImumIH/9ggze2.0qmm', 'mahasiswa', '2026-09-03 10:30:00');

-- Enam pengajuan contoh yang mencakup ketiga status:
--   1 Budi  terbit   (riwayat terbit + 1 publikasi)
--   2 Budi  terkirim (belum ada riwayat -> masih boleh diubah/dihapus)
--   3 Budi  tolak    (riwayat tolak + catatan -> bisa diperbaiki)
--   4 Budi  terkirim (pernah ditolak lalu dikirim ulang -> tidak boleh diubah/dihapus)
--   5 Sari  terbit   (riwayat terbit + 2 publikasi)
--   6 Sari  terkirim (belum ada riwayat)
INSERT INTO pengajuan (id_pengajuan, id_pengguna, kategori, subkategori, judul, nama_kegiatan, penyelenggara, tanggal_kegiatan, lokasi, tingkat_kegiatan, capaian, deskripsi, tautan_bukti, status, dibuat_pada, diubah_pada) VALUES
(1, 2, 'akademik', 'Kompetisi pemrograman',
   'Juara II Gemastik Pemrograman 2026',
   'Gemastik XIX Divisi Pemrograman', 'Kementerian Pendidikan Tinggi, Sains, dan Teknologi',
   '2026-10-12', 'Surabaya', 'nasional', 'Juara II',
   'Tim beranggotakan tiga mahasiswa menyelesaikan 9 dari 12 soal pada babak final.',
   'https://example.com/bukti/gemastik-2026', 'terbit',
   '2026-10-20 10:00:00', '2026-10-25 14:00:00'),
(2, 2, 'akademik', 'Desain UI/UX',
   'Finalis Lomba Desain UI/UX Bali Digital Fest',
   'Bali Digital Fest 2026', 'Dinas Komunikasi dan Informatika Provinsi Bali',
   '2026-11-20', 'Denpasar', 'provinsi', 'Finalis',
   'Merancang aplikasi layanan desa wisata dan masuk 10 besar finalis.',
   NULL, 'terkirim',
   '2026-11-25 09:00:00', '2026-11-25 09:00:00'),
(3, 2, 'nonakademik', 'Olahraga',
   'Juara I Turnamen Futsal Antar Kampus',
   'Buleleng Futsal Cup 2026', 'KONI Kabupaten Buleleng',
   '2026-11-02', 'Singaraja', 'kabupaten_kota', 'Juara I',
   'Bermain sebagai kapten tim futsal prodi.',
   NULL, 'tolak',
   '2026-11-05 13:00:00', '2026-11-08 11:00:00'),
(4, 2, 'akademik', 'Karya tulis ilmiah',
   'Best Paper International Conference on Information Systems',
   'ICIS Asia 2026', 'Asosiasi Sistem Informasi Indonesia',
   '2026-09-18', 'Kuala Lumpur', 'internasional', 'Best Paper',
   'Makalah tentang sistem rekomendasi beasiswa berbasis data akademik. Bukti sertifikat sudah ditambahkan sesuai catatan Tim Media.',
   'https://example.com/bukti/icis-2026', 'terkirim',
   '2026-09-25 08:30:00', '2026-10-05 16:00:00'),
(5, 3, 'nonakademik', 'Seni dan budaya',
   'Juara I Lomba Tari Kreasi Bali',
   'Pekan Seni Mahasiswa Undiksha 2026', 'Universitas Pendidikan Ganesha',
   '2026-10-05', 'Singaraja', 'institusi', 'Juara I',
   'Menampilkan tari kreasi bertema pelestarian subak.',
   'https://example.com/bukti/peksiminas-2026', 'terbit',
   '2026-10-08 10:00:00', '2026-10-15 09:00:00'),
(6, 3, 'nonakademik', 'Kewirausahaan',
   'Pendanaan Program Kewirausahaan Mahasiswa',
   'Program Pembinaan Mahasiswa Wirausaha 2026', 'Direktorat Pembelajaran dan Kemahasiswaan',
   '2026-12-01', NULL, 'nasional', 'Penerima pendanaan',
   'Usaha kopi robusta lokal Buleleng lolos pendanaan tahap pertama.',
   'https://example.com/bukti/p2mw-2026', 'terkirim',
   '2026-12-05 15:00:00', '2026-12-05 15:00:00');

-- Riwayat keputusan Tim Media (id_pemeriksa = akun Tim Media)
INSERT INTO riwayat_verifikasi (id_verifikasi, id_pengajuan, id_pemeriksa, keputusan, catatan, diperiksa_pada) VALUES
(1, 1, 1, 'terbit', NULL, '2026-10-25 14:00:00'),
(2, 3, 1, 'tolak', 'Tautan bukti pendukung belum ada. Mohon lampirkan tautan foto sertifikat atau berita kegiatan.', '2026-11-08 11:00:00'),
(3, 4, 1, 'tolak', 'Nama penyelenggara dan tautan sertifikat belum dicantumkan.', '2026-10-01 10:00:00'),
(4, 5, 1, 'terbit', NULL, '2026-10-15 09:00:00');

-- Publikasi: setiap pengajuan Terbit punya minimal satu tautan
INSERT INTO publikasi (id_publikasi, id_pengajuan, id_penerbit, media_publikasi, tautan_publikasi, diterbitkan_pada) VALUES
(1, 1, 1, 'instagram', 'https://www.instagram.com/p/contoh-gemastik-2026/', '2026-10-25 14:00:00'),
(2, 5, 1, 'situs_web', 'https://example.com/berita/juara-tari-kreasi-2026', '2026-10-15 09:00:00'),
(3, 5, 1, 'facebook',  'https://www.facebook.com/contoh/posts/tari-kreasi-2026', '2026-10-16 08:00:00');

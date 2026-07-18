-- Membuat Database jika belum ada
CREATE DATABASE IF NOT EXISTS `db_jurnal_belajar`;
USE `db_jurnal_belajar`;

-- --------------------------------------------------------
-- Struktur Tabel `users`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) NOT NULL UNIQUE, -- NIS untuk siswa, NIP untuk guru
  `password` VARCHAR(255) NOT NULL,
  `nama` VARCHAR(100) NOT NULL,
  `role` ENUM('guru', 'siswa') NOT NULL,
  `kelas` VARCHAR(50) DEFAULT NULL, -- Hanya untuk siswa
  `mapel` VARCHAR(100) DEFAULT NULL, -- Hanya untuk guru (Mata Pelajaran yang diajar)
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Struktur Tabel `journals`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `journals` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `siswa_id` INT NOT NULL,
  `tanggal` DATE NOT NULL,
  `mata_pelajaran` VARCHAR(100) NOT NULL,
  `materi` TEXT NOT NULL,
  `kendala` TEXT NOT NULL,
  `berkas` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
  `catatan_guru` TEXT DEFAULT NULL,
  `validated_by` INT DEFAULT NULL,
  `validated_at` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`siswa_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`validated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Data Sampel untuk Tabel `users` (Kelas 12 RPL dan TKJ)
-- --------------------------------------------------------
-- Password untuk semua akun di bawah adalah: password123 (hashed menggunakan PASSWORD_DEFAULT)
-- Hash: $2y$10$kl.jSl34xQO7erOTFel0K.CGDUGG3kY1fPfy4f4SV9nJZspDtByE2
INSERT INTO `users` (`username`, `password`, `nama`, `role`, `kelas`, `mapel`) VALUES
('197508122003121002', '$2y$10$kl.jSl34xQO7erOTFel0K.CGDUGG3kY1fPfy4f4SV9nJZspDtByE2', 'Drs. Fahmi Zaitul Rahman, S.Pd.', 'guru', NULL, 'Pemrograman Web'),
('198204152009042003', '$2y$10$kl.jSl34xQO7erOTFel0K.CGDUGG3kY1fPfy4f4SV9nJZspDtByE2', 'Drs. Kuntum Khaira Ummah, S.Pd.', 'guru', NULL, 'Administrasi Infrastruktur Jaringan'),
('00001', '$2y$10$kl.jSl34xQO7erOTFel0K.CGDUGG3kY1fPfy4f4SV9nJZspDtByE2', 'Fahmi', 'siswa', 'XII RPL 1', NULL),
('00002', '$2y$10$kl.jSl34xQO7erOTFel0K.CGDUGG3kY1fPfy4f4SV9nJZspDtByE2', 'Khaira aja', 'siswa', 'XII RPL 1', NULL),
('00003', '$2y$10$kl.jSl34xQO7erOTFel0K.CGDUGG3kY1fPfy4f4SV9nJZspDtByE2', 'Kuntum Cantik', 'siswa', 'XII TKJ 2', NULL)
ON DUPLICATE KEY UPDATE 
  `password` = VALUES(`password`),
  `nama` = VALUES(`nama`),
  `role` = VALUES(`role`),
  `kelas` = VALUES(`kelas`),
  `mapel` = VALUES(`mapel`);

-- --------------------------------------------------------
-- Data Sampel untuk Tabel `journals`
-- --------------------------------------------------------
INSERT INTO `journals` (`siswa_id`, `tanggal`, `mata_pelajaran`, `materi`, `kendala`, `status`, `catatan_guru`, `validated_by`, `validated_at`) VALUES
-- Fahmi (id 3)
(3, '2026-07-09', 'Pemrograman Web', 'Membuat koneksi database dengan PHP PDO dan CRUD dasar.', 'Kesulitan memahami konsep OOP pada PDO di awal, namun teratasi setelah membaca dokumentasi.', 'approved', 'Kerja bagus, Fahmi! Kode CRUD-mu rapi dan terstruktur dengan baik. Lanjutkan.', 1, '2026-07-09 04:30:00'),
(3, '2026-07-10', 'Pemrograman Web', 'Merancang layout CSS Flexbox untuk mockup Dashboard Admin.', 'Bingung menyusun posisi menu sidebar agar responsif di HP.', 'pending', NULL, NULL, NULL),
-- Khaira aja (id 4)
(4, '2026-07-10', 'Pemrograman Web', 'Belajar transisi dan animasi CSS dasar.', 'Sering lupa memberikan durasi transition sehingga animasi tidak berjalan mulus.', 'approved', 'Sering-sering latihan layouting ya Khaira. Konsep transisi sangat penting.', 1, '2026-07-10 06:15:00'),
-- Kuntum Cantik (id 5)
(5, '2026-07-10', 'Administrasi Infrastruktur Jaringan', 'Konfigurasi Routing Statis di Cisco Packet Tracer.', 'Kesulitan menentukan IP Next Hop yang benar pada topologi bercabang.', 'rejected', 'Periksa kembali IP Next Hop di Router 2. Konfigurasi routingmu masih terputus.', 2, '2026-07-10 08:00:00'),
(5, '2026-07-11', 'Administrasi Infrastruktur Jaringan', 'Konfigurasi VLAN dasar pada Switch Cisco Catalyst.', 'Port switch tidak mau masuk ke keanggotaan VLAN, ternyata lupa no shutdown.', 'pending', NULL, NULL, NULL)
ON DUPLICATE KEY UPDATE `id` = `id`;

CREATE TABLE IF NOT EXISTS `setting_absensi` (
  `id_setting` int(11) NOT NULL AUTO_INCREMENT,
  `jam_masuk` time NOT NULL DEFAULT '08:00:00',
  `batas_terlambat` time NOT NULL DEFAULT '08:15:00',
  `jam_pulang` time NOT NULL DEFAULT '17:00:00',
  `batas_pulang_cepat` time NOT NULL DEFAULT '16:30:00',
  `aktif` enum('ya','tidak') NOT NULL DEFAULT 'ya',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_setting`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `setting_absensi` (`jam_masuk`, `batas_terlambat`, `jam_pulang`, `batas_pulang_cepat`, `aktif`)
SELECT '08:00:00', '08:15:00', '17:00:00', '16:30:00', 'ya'
WHERE NOT EXISTS (SELECT 1 FROM `setting_absensi` WHERE `aktif`='ya');

CREATE TABLE IF NOT EXISTS `absensi_karyawan` (
  `id_absensi` int(11) NOT NULL AUTO_INCREMENT,
  `id_karyawan` int(11) NOT NULL,
  `tanggal` date NOT NULL,
  `jam_masuk` time DEFAULT NULL,
  `foto_masuk` varchar(255) DEFAULT NULL,
  `status_masuk` enum('tepat_waktu','terlambat') DEFAULT NULL,
  `jam_pulang` time DEFAULT NULL,
  `foto_pulang` varchar(255) DEFAULT NULL,
  `status_pulang` enum('normal','pulang_cepat') DEFAULT NULL,
  `status_absensi` enum('hadir','izin','sakit','cuti','alpha') NOT NULL DEFAULT 'hadir',
  `keterangan` text DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id_absensi`),
  UNIQUE KEY `unik_absen_harian` (`id_karyawan`,`tanggal`),
  KEY `idx_tanggal` (`tanggal`),
  KEY `idx_id_karyawan` (`id_karyawan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

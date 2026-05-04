CREATE TABLE IF NOT EXISTS `setting_absensi` (
  `id_setting` INT NOT NULL AUTO_INCREMENT,
  `jam_masuk` TIME NOT NULL DEFAULT '08:00:00',
  `batas_terlambat` TIME NOT NULL DEFAULT '08:15:00',
  `jam_pulang` TIME NOT NULL DEFAULT '17:00:00',
  `batas_pulang_cepat` TIME NOT NULL DEFAULT '16:30:00',
  `aktif` ENUM('ya','tidak') NOT NULL DEFAULT 'ya',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_setting`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `setting_absensi` (`jam_masuk`, `batas_terlambat`, `jam_pulang`, `batas_pulang_cepat`, `aktif`)
SELECT '08:00:00', '08:15:00', '17:00:00', '16:30:00', 'ya'
WHERE NOT EXISTS (SELECT 1 FROM `setting_absensi` WHERE `aktif`='ya');

CREATE TABLE IF NOT EXISTS `absensi_karyawan` (
  `id_absensi` INT NOT NULL AUTO_INCREMENT,
  `id_karyawan` INT NOT NULL,
  `tanggal` DATE NOT NULL,
  `jam_masuk` TIME DEFAULT NULL,
  `foto_masuk` VARCHAR(255) DEFAULT NULL,
  `status_masuk` ENUM('tepat_waktu','terlambat') DEFAULT NULL,
  `jam_pulang` TIME DEFAULT NULL,
  `foto_pulang` VARCHAR(255) DEFAULT NULL,
  `status_pulang` ENUM('normal','pulang_cepat') DEFAULT NULL,
  `status_absensi` ENUM('hadir','izin','sakit','cuti','alpha') NOT NULL DEFAULT 'hadir',
  `keterangan` TEXT DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id_absensi`),
  UNIQUE KEY `unik_absen_harian` (`id_karyawan`, `tanggal`),
  KEY `idx_tanggal` (`tanggal`),
  KEY `idx_karyawan` (`id_karyawan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

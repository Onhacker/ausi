CREATE TABLE IF NOT EXISTS pos_refund (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 paid_id BIGINT UNSIGNED NOT NULL,
 expense_id BIGINT UNSIGNED NOT NULL UNIQUE,
 version_no INT UNSIGNED NOT NULL,
 status ENUM('partial_refunded','refunded') NOT NULL,
 amount INT UNSIGNED NOT NULL,
 reason VARCHAR(255) NOT NULL,
 operator_name VARCHAR(64) NOT NULL,
 points_removed INT UNSIGNED NOT NULL DEFAULT 0,
 UNIQUE KEY (paid_id,version_no),
 FOREIGN KEY (paid_id) REFERENCES pesanan_paid(id),
 FOREIGN KEY (expense_id) REFERENCES pengeluaran(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS pos_refund_item (
 refund_id BIGINT UNSIGNED NOT NULL,
 item_id BIGINT UNSIGNED NOT NULL,
 qty INT UNSIGNED NOT NULL,
 PRIMARY KEY (refund_id,item_id),
 FOREIGN KEY (refund_id) REFERENCES pos_refund(id),
 FOREIGN KEY (item_id) REFERENCES pesanan_item_paid(id)
) ENGINE=InnoDB;

INSERT INTO modul (nama_modul,username,link,static_content,gambar,publish,status,aktif,urutan,link_seo)
SELECT 'Refund POS','admin','admin_refund','','','Y','user','Y',0,''
WHERE NOT EXISTS (SELECT 1 FROM modul WHERE link='admin_refund');

INSERT INTO users_modul (id_umod,id_session,id_modul)
SELECT 0,u.id_session,m.id_modul FROM users u JOIN modul m ON m.link IN ('admin_refund','admin_pos_riwayat')
WHERE u.username IN ('admin','kasir') AND u.id_session <> ''
AND NOT EXISTS (SELECT 1 FROM users_modul x WHERE x.id_session=u.id_session AND x.id_modul=m.id_modul);

CREATE TABLE IF NOT EXISTS `tb_sop_approval_scope` (
  `id_sop` INT NOT NULL,
  `scope_type` ENUM('department','all') NOT NULL DEFAULT 'department',
  `department` VARCHAR(100) NOT NULL DEFAULT '',
  PRIMARY KEY (`id_sop`, `scope_type`, `department`),
  KEY `idx_sop_scope_type` (`scope_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `tb_sop_approval` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `id_sop` INT NOT NULL,
  `id_user` INT NOT NULL,
  `read_at` DATETIME NOT NULL,
  `approved_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_sop_approval` (`id_sop`, `id_user`),
  KEY `idx_sop_approval_user` (`id_user`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE `tb_sop` ADD COLUMN IF NOT EXISTS `created_by` INT DEFAULT NULL;

-- Default existing SOPs to their current department. Edit/delete rows to refine the audience.
INSERT IGNORE INTO `tb_sop_approval_scope` (`id_sop`, `scope_type`, `department`)
SELECT `id_sop`, 'department', `tipe_sop` FROM `tb_sop` WHERE `tipe_sop` IS NOT NULL AND TRIM(`tipe_sop`) <> '';

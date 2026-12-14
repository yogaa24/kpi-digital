-- Run once: adds app flags and grants all existing accounts access to both apps.
ALTER TABLE `tb_users`
  ADD COLUMN `user_kpi` TINYINT(1) NOT NULL DEFAULT 0 AFTER `status`,
  ADD COLUMN `user_karismaerp` TINYINT(1) NOT NULL DEFAULT 0 AFTER `user_kpi`;

UPDATE `tb_users`
SET `user_kpi` = 1, `user_karismaerp` = 1;

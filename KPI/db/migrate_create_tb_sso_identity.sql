-- Run once on the KPI production database before enabling Portal SSO.
CREATE TABLE IF NOT EXISTS `tb_sso_identity` (
  `id` int NOT NULL AUTO_INCREMENT,
  `provider` varchar(255) NOT NULL,
  `auth_source` varchar(100) NOT NULL,
  `external_sub` varchar(255) NOT NULL,
  `local_auth_table` varchar(100) NOT NULL,
  `local_user_id` int NOT NULL,
  `local_username` varchar(255) NOT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_sso_external_identity` (`provider`, `external_sub`, `local_auth_table`),
  UNIQUE KEY `uq_sso_local_identity` (`provider`, `local_auth_table`, `local_user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

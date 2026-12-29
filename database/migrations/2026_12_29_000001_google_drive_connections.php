<?php
return [
    'up' => [
        "CREATE TABLE IF NOT EXISTS `google_drive_connections` (
"
        . "  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
"
        . "  `owner_type` VARCHAR(24) NOT NULL,
"
        . "  `owner_id` VARCHAR(191) NOT NULL,
"
        . "  `google_email` VARCHAR(255) DEFAULT NULL,
"
        . "  `credentials_encrypted` MEDIUMTEXT NOT NULL,
"
        . "  `connected_at` DATETIME NOT NULL,
"
        . "  `updated_at` DATETIME NOT NULL,
"
        . "  PRIMARY KEY (`id`),
"
        . "  UNIQUE KEY `google_drive_owner_unique` (`owner_type`, `owner_id`),
"
        . "  KEY `google_drive_email_index` (`google_email`)
"
        . ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    ],
    'down' => [
        "DROP TABLE IF EXISTS `google_drive_connections`",
    ],
];

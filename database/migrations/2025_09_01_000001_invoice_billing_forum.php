<?php 
return [
    'up' => [
        "CREATE TABLE IF NOT EXISTS `forum_categories` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `name` VARCHAR(150) NOT NULL,
            `slug` VARCHAR(150) NOT NULL,
            `description` TEXT NULL,
            `position` INT NOT NULL DEFAULT 0,
            `is_active` TINYINT(1) NOT NULL DEFAULT 1,
            `created_at` DATETIME NOT NULL,
            `updated_at` DATETIME NOT NULL,
            UNIQUE KEY (`slug`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS `forum_topics` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `category_id` INT NOT NULL,
            `user_id` INT NOT NULL,
            `title` VARCHAR(200) NOT NULL,
            `slug` VARCHAR(200) NOT NULL,
            `is_locked` TINYINT(1) NOT NULL DEFAULT 0,
            `is_pinned` TINYINT(1) NOT NULL DEFAULT 0,
            `reply_count` INT NOT NULL DEFAULT 0,
            `last_post_at` DATETIME NOT NULL,
            `created_at` DATETIME NOT NULL,
            `updated_at` DATETIME NOT NULL,
            `deleted_at` DATETIME NULL,
            INDEX (`category_id`),
            INDEX (`user_id`),
            INDEX (`slug`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS `forum_posts` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `topic_id` INT NOT NULL,
            `user_id` INT NOT NULL,
            `body` TEXT NOT NULL,
            `created_at` DATETIME NOT NULL,
            `updated_at` DATETIME NOT NULL,
            `deleted_at` DATETIME NULL,
            INDEX (`topic_id`),
            INDEX (`user_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS `forum_post_edits` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `post_id` INT NOT NULL,
            `editor_id` INT NOT NULL,
            `previous_body` TEXT NOT NULL,
            `created_at` DATETIME NOT NULL,
            INDEX (`post_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    ],
    'down' => [
        "DROP TABLE IF EXISTS `forum_post_edits`",
        "DROP TABLE IF EXISTS `forum_posts`",
        "DROP TABLE IF EXISTS `forum_topics`",
        "DROP TABLE IF EXISTS `forum_categories`",
    ],
];

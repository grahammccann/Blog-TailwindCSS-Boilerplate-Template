-- phpMyAdmin SQL Dump
-- Database: `dev_blog`

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

-- Drop existing tables if any
DROP TABLE IF EXISTS `password_resets`;
DROP TABLE IF EXISTS `posts`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `settings`;

-- --------------------------------------------------------
-- Table structure for table `settings`
-- --------------------------------------------------------
CREATE TABLE `settings` (
  `id`                        INT(11)        NOT NULL AUTO_INCREMENT,
  `site_name`                 VARCHAR(255)   NOT NULL,
  `site_icon`                 VARCHAR(255)   NOT NULL DEFAULT 'fas fa-globe',
  `contact_email`             VARCHAR(255)   NOT NULL,
  `recaptcha_site_key`        VARCHAR(255)   NOT NULL,
  `recaptcha_secret_key`      VARCHAR(255)   NOT NULL,
  `tinymce_api_key`           VARCHAR(255)   DEFAULT NULL,
  `price_gbp`                 DECIMAL(10,2)  DEFAULT NULL,
  `stripe_mode`               ENUM('live','test') NOT NULL DEFAULT 'test',
  `stripe_test_secret_key`    VARCHAR(255)   DEFAULT NULL,
  `stripe_test_publishable_key` VARCHAR(255) DEFAULT NULL,
  `stripe_live_secret_key`    VARCHAR(255)   DEFAULT NULL,
  `stripe_live_publishable_key` VARCHAR(255) DEFAULT NULL,
  `facebook_link`             VARCHAR(255)   DEFAULT NULL,
  `x_link`                    VARCHAR(255)   DEFAULT NULL,
  `instagram_link`            VARCHAR(255)   DEFAULT NULL,
  `home_meta_title`           VARCHAR(255)   DEFAULT NULL,
  `home_meta_description`     TEXT           DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sample data for table `settings`
INSERT INTO `settings` (
  `site_name`,`site_icon`,`contact_email`,
  `recaptcha_site_key`,`recaptcha_secret_key`,`tinymce_api_key`,
  `price_gbp`,`stripe_mode`,
  `stripe_test_secret_key`,`stripe_test_publishable_key`,
  `stripe_live_secret_key`,`stripe_live_publishable_key`,
  `facebook_link`,`x_link`,`instagram_link`,
  `home_meta_title`,`home_meta_description`
) VALUES (
  'Example Site','fas fa-globe','info@example.com',
  '6LeIxAcTAAAAAJcZVRqyHh71UMIEGNQ_MXjiZKhI','6LeIxAcTAAAAAGG-vFI1TnRWxMZNFuojJ4WifJWe','your-tinymce-api-key',
  9.99,'test',
  'sk_test_51Hxxxxxxx_dummy','pk_test_51Hxxxxxxx_dummy',
  'sk_live_51Hxxxxxxx_dummy','pk_live_51Hxxxxxxx_dummy',
  'https://facebook.com/example','https://x.com/example','https://instagram.com/example',
  'Welcome to Example Site','This is a dummy description for the homepage metadata.'
);

-- --------------------------------------------------------
-- Table structure for table `users`
-- --------------------------------------------------------
CREATE TABLE `users` (
  `id`                  INT(11)        NOT NULL AUTO_INCREMENT,
  `email`               VARCHAR(255)   NOT NULL,
  `username`            VARCHAR(100)   NOT NULL,
  `password`            VARCHAR(255)   NOT NULL,
  `role`                ENUM('admin','user') NOT NULL DEFAULT 'user',
  `verification_token`  VARCHAR(64)    DEFAULT NULL,
  `is_active`           TINYINT(1)     NOT NULL DEFAULT 0,
  `created_at`          DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`          DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  UNIQUE KEY `uq_users_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `password_resets`
-- --------------------------------------------------------
CREATE TABLE `password_resets` (
  `id`          INT(11)     NOT NULL AUTO_INCREMENT,
  `user_id`     INT(11)     NOT NULL,
  `token`       VARCHAR(64) NOT NULL,
  `expires_at`  DATETIME    NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_pr_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Foreign key for password_resets
ALTER TABLE `password_resets`
  ADD CONSTRAINT `fk_pr_user` FOREIGN KEY (`user_id`)
    REFERENCES `users` (`id`)
    ON DELETE CASCADE;

-- --------------------------------------------------------
-- Table structure for table `categories`
-- --------------------------------------------------------
CREATE TABLE `categories` (
  `id`           INT(11)        NOT NULL AUTO_INCREMENT,
  `name`         VARCHAR(100)   NOT NULL,
  `slug`         VARCHAR(120)   NOT NULL,
  `description`  TEXT           DEFAULT NULL,
  `created_at`   DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_categories_slug` (`slug`),
  KEY `idx_categories_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sample data for table `categories`
INSERT INTO `categories` (`name`,`slug`,`description`)
VALUES
  ('General','general','Default category for posts');

-- --------------------------------------------------------
-- Table structure for table `posts`
-- --------------------------------------------------------
CREATE TABLE `posts` (
  `id`             INT(11)        NOT NULL AUTO_INCREMENT,
  `user_id`        INT(11)        DEFAULT NULL,
  `category_id`    INT(11)        NOT NULL,
  `title`          VARCHAR(255)   NOT NULL,
  `slug`           VARCHAR(255)   NOT NULL,
  `excerpt`        TEXT           DEFAULT NULL,
  `content`        MEDIUMTEXT     NOT NULL,
  `status`         ENUM('draft','published','archived') NOT NULL DEFAULT 'draft',
  `created_at`     DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`     DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_posts_slug` (`slug`),
  KEY `idx_posts_user` (`user_id`),
  KEY `idx_posts_category` (`category_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Foreign keys for posts
ALTER TABLE `posts`
  ADD CONSTRAINT `fk_posts_user` FOREIGN KEY (`user_id`)
    REFERENCES `users` (`id`)
    ON DELETE SET NULL,
  ADD CONSTRAINT `fk_posts_category` FOREIGN KEY (`category_id`)
    REFERENCES `categories` (`id`)
    ON DELETE CASCADE;

COMMIT;
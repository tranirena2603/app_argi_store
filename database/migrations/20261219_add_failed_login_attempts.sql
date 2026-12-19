ALTER TABLE `users`
  ADD COLUMN `failed_login_attempts` TINYINT UNSIGNED NOT NULL DEFAULT 0
  AFTER `status`;

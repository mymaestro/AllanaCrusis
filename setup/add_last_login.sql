-- Add last-login tracking to existing installations.
-- Safe to run more than once on MariaDB/MySQL versions that support ADD COLUMN IF NOT EXISTS.
ALTER TABLE users
  ADD COLUMN IF NOT EXISTS last_login_at datetime DEFAULT NULL
  COMMENT 'When the user last successfully signed in';

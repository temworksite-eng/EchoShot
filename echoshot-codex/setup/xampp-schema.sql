-- Fresh local installation. Existing databases must also run tools/migrate.php --apply.
CREATE DATABASE IF NOT EXISTS echoshot_local CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE echoshot_local;

CREATE TABLE IF NOT EXISTS accounts (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  provider ENUM('google', 'facebook', 'local') NOT NULL,
  provider_subject VARCHAR(191) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  display_name VARCHAR(191) NOT NULL,
  email VARCHAR(254) NULL,
  password_hash VARCHAR(255) NULL,
  login_email_key CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL,
  role ENUM('customer', 'staff', 'admin') NOT NULL DEFAULT 'customer',
  UNIQUE KEY account_identity (provider, provider_subject),
  UNIQUE KEY account_login_email (login_email_key)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS booking_calendar (
  event_date DATE NOT NULL PRIMARY KEY
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS bookings (
  reference CHAR(16) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY,
  owner_id BIGINT UNSIGNED NOT NULL,
  package_id VARCHAR(20) NOT NULL,
  event_date DATE NOT NULL,
  start_minute SMALLINT UNSIGNED NOT NULL,
  hours TINYINT UNSIGNED NOT NULL,
  event_type VARCHAR(30) NOT NULL,
  venue VARCHAR(120) NOT NULL,
  full_name VARCHAR(100) NOT NULL,
  phone VARCHAR(24) NOT NULL,
  notes VARCHAR(400) NOT NULL,
  custom_details VARCHAR(400) NOT NULL,
  status ENUM('pending', 'confirmed', 'declined', 'cancelled', 'completed') NOT NULL DEFAULT 'pending',
  revision INT UNSIGNED NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY owner_bookings (owner_id, created_at),
  KEY booking_slot (event_date, status, start_minute),
  CONSTRAINT booking_owner FOREIGN KEY (owner_id) REFERENCES accounts(id)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS availability_blocks (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  event_date DATE NOT NULL,
  start_minute SMALLINT UNSIGNED NOT NULL,
  end_minute SMALLINT UNSIGNED NOT NULL,
  reason VARCHAR(200) NOT NULL,
  revision INT UNSIGNED NOT NULL DEFAULT 0,
  created_by BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  removed_at TIMESTAMP NULL DEFAULT NULL,
  KEY blocked_period (event_date, removed_at, start_minute, end_minute),
  CONSTRAINT availability_creator FOREIGN KEY (created_by) REFERENCES accounts(id)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS booking_requests (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  booking_reference CHAR(16) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  customer_id BIGINT UNSIGNED NOT NULL,
  kind ENUM('change', 'cancel') NOT NULL,
  requested_data MEDIUMTEXT NULL,
  reason VARCHAR(1000) NOT NULL,
  status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
  booking_revision INT UNSIGNED NOT NULL,
  revision INT UNSIGNED NOT NULL DEFAULT 0,
  review_note VARCHAR(1000) NOT NULL DEFAULT '',
  reviewed_by BIGINT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  reviewed_at TIMESTAMP NULL DEFAULT NULL,
  KEY request_review (status, created_at),
  KEY booking_requests (booking_reference, status),
  CONSTRAINT request_booking FOREIGN KEY (booking_reference) REFERENCES bookings(reference),
  CONSTRAINT request_customer FOREIGN KEY (customer_id) REFERENCES accounts(id),
  CONSTRAINT request_reviewer FOREIGN KEY (reviewed_by) REFERENCES accounts(id)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS booking_events (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  booking_reference CHAR(16) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  actor_id BIGINT UNSIGNED NULL,
  actor_role VARCHAR(20) NOT NULL,
  event_type VARCHAR(40) NOT NULL,
  description VARCHAR(1000) NOT NULL,
  old_status VARCHAR(20) NULL,
  new_status VARCHAR(20) NULL,
  detail_json MEDIUMTEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY booking_history (booking_reference, created_at, id),
  CONSTRAINT event_booking FOREIGN KEY (booking_reference) REFERENCES bookings(reference),
  CONSTRAINT event_actor FOREIGN KEY (actor_id) REFERENCES accounts(id)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS auth_rate_limits (
  bucket_key CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY,
  window_start INT UNSIGNED NOT NULL,
  attempts INT UNSIGNED NOT NULL DEFAULT 0,
  expires_at INT UNSIGNED NOT NULL,
  KEY expired_auth_buckets (expires_at)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS push_subscriptions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  account_id BIGINT UNSIGNED NOT NULL,
  role ENUM('customer', 'staff', 'admin') NOT NULL,
  device_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
  endpoint_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
  endpoint VARCHAR(2048) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  p256dh VARCHAR(87) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  auth_secret VARCHAR(22) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  vapid_tag CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  KEY push_account (account_id, role),
  CONSTRAINT push_account_fk FOREIGN KEY (account_id) REFERENCES accounts(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS push_deliveries (
  event_id BIGINT UNSIGNED NOT NULL,
  subscription_id BIGINT UNSIGNED NOT NULL,
  attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
  available_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (event_id, subscription_id),
  KEY push_due (available_at, event_id),
  CONSTRAINT push_event_fk FOREIGN KEY (event_id) REFERENCES booking_events(id) ON DELETE CASCADE,
  CONSTRAINT push_subscription_fk FOREIGN KEY (subscription_id) REFERENCES push_subscriptions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS notification_reads (
  account_id BIGINT UNSIGNED NOT NULL,
  event_id BIGINT UNSIGNED NOT NULL,
  read_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (account_id, event_id),
  CONSTRAINT notification_read_account_fk FOREIGN KEY (account_id) REFERENCES accounts(id) ON DELETE CASCADE,
  CONSTRAINT notification_read_event_fk FOREIGN KEY (event_id) REFERENCES booking_events(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS notification_dismissals (
  account_id BIGINT UNSIGNED NOT NULL,
  event_id BIGINT UNSIGNED NOT NULL,
  undo_token CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NULL,
  PRIMARY KEY (account_id, event_id),
  KEY notification_undo (account_id, undo_token),
  CONSTRAINT notification_dismissal_account_fk FOREIGN KEY (account_id) REFERENCES accounts(id) ON DELETE CASCADE,
  CONSTRAINT notification_dismissal_event_fk FOREIGN KEY (event_id) REFERENCES booking_events(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS schema_migrations (
  version VARCHAR(100) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY,
  applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS site_settings (
  section ENUM('homepage','pricing','rules') NOT NULL PRIMARY KEY,
  settings_json TEXT NOT NULL,
  revision INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

INSERT IGNORE INTO site_settings (section, settings_json) VALUES
  ('homepage', '{}'), ('pricing', '{}'), ('rules', '{}');

CREATE TABLE IF NOT EXISTS site_photos (
  slot ENUM('hero','sessions','layouts') NOT NULL PRIMARY KEY,
  media_type VARCHAR(16) CHARACTER SET ascii NULL,
  image_data MEDIUMBLOB NULL,
  image_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL,
  width SMALLINT UNSIGNED NULL,
  height SMALLINT UNSIGNED NULL,
  alt_text VARCHAR(200) NOT NULL DEFAULT '',
  revision INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

INSERT IGNORE INTO site_photos (slot) VALUES ('hero'), ('sessions'), ('layouts');

INSERT IGNORE INTO schema_migrations (version) VALUES ('20261129_site_settings');

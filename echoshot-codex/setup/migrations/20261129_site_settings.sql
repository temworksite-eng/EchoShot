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

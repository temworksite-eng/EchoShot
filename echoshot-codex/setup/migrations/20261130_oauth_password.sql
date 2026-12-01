-- Apply once to an existing hosted database after backing it up and before uploading the updated PHP files.
ALTER TABLE accounts
  ADD COLUMN login_email_key CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL,
  ADD UNIQUE KEY account_login_email (login_email_key);

UPDATE accounts SET login_email_key = provider_subject
WHERE provider = 'local' AND password_hash IS NOT NULL AND login_email_key IS NULL;

INSERT IGNORE INTO schema_migrations (version) VALUES ('20261130_oauth_password');

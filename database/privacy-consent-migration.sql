-- À exécuter une fois sur une base existante.
ALTER TABLE users
  ADD COLUMN privacy_consent_at TIMESTAMP NULL DEFAULT NULL AFTER password_hash,
  ADD COLUMN privacy_policy_version VARCHAR(20) NOT NULL DEFAULT '' AFTER privacy_consent_at;

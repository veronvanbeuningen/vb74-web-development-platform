-- Mailinstellingen per vereniging en veilige wachtwoord-reset.
CREATE TABLE IF NOT EXISTS organization_mail_settings (
 organization_id BIGINT UNSIGNED PRIMARY KEY,
 smtp_host VARCHAR(190) NOT NULL,
 smtp_port SMALLINT UNSIGNED NOT NULL DEFAULT 587,
 smtp_security ENUM('tls','ssl','none') NOT NULL DEFAULT 'tls',
 smtp_username VARCHAR(190) NULL,
 smtp_password_encrypted TEXT NULL,
 from_name VARCHAR(120) NOT NULL DEFAULT 'Muziekvereniging Eendracht',
 from_email VARCHAR(190) NOT NULL,
 reply_to_email VARCHAR(190) NULL,
 notification_email VARCHAR(190) NULL,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY(organization_id) REFERENCES organizations(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS password_resets (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL,
 token_hash CHAR(64) NOT NULL UNIQUE,
 expires_at DATETIME NOT NULL,
 used_at DATETIME NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
 INDEX idx_password_reset_expiry(expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

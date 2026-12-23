-- Migration 021: configurable seasonal atmosphere for the Eendracht public website.
CREATE TABLE IF NOT EXISTS seasonal_atmosphere_settings (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 organization_id BIGINT UNSIGNED NOT NULL,
 theme VARCHAR(24) NOT NULL DEFAULT 'none',
 is_enabled TINYINT(1) NOT NULL DEFAULT 0,
 starts_at DATETIME NULL,
 ends_at DATETIME NULL,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 PRIMARY KEY (id),
 UNIQUE KEY uq_seasonal_atmosphere_organization (organization_id),
 CONSTRAINT fk_seasonal_atmosphere_organization FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Public form settings and submissions (Eendracht)
CREATE TABLE IF NOT EXISTS public_form_settings (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 organization_id BIGINT UNSIGNED NOT NULL,
 form_code VARCHAR(40) NOT NULL,
 destination_email VARCHAR(190) NULL,
 turnstile_site_key VARCHAR(255) NULL,
 turnstile_secret_encrypted TEXT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_public_form_settings_org_code (organization_id,form_code),
 CONSTRAINT fk_public_form_settings_org FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS public_form_submissions (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 organization_id BIGINT UNSIGNED NOT NULL,
 form_code VARCHAR(40) NOT NULL,
 name VARCHAR(190) NOT NULL,
 email VARCHAR(190) NOT NULL,
 phone VARCHAR(50) NULL,
 instrument VARCHAR(120) NULL,
 volunteer_interest VARCHAR(190) NULL,
 sponsorship_type VARCHAR(120) NULL,
 sponsor_for VARCHAR(255) NULL,
 sponsor_logo_path VARCHAR(255) NULL,
 message TEXT NULL,
 status VARCHAR(30) NOT NULL DEFAULT 'new',
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 INDEX idx_public_form_submissions_org_type_date (organization_id,form_code,created_at),
 INDEX idx_public_form_submissions_status (organization_id,status),
 CONSTRAINT fk_public_form_submissions_org FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

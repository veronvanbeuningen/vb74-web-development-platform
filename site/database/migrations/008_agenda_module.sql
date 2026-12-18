-- Eendracht agenda module. Apply after migrations 001-007.
CREATE TABLE IF NOT EXISTS agenda_events (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, organization_id BIGINT UNSIGNED NOT NULL,
 title VARCHAR(190) NOT NULL, event_date DATE NOT NULL, start_time TIME NULL, doors_open_time TIME NULL, end_time TIME NULL,
 venue_name VARCHAR(190) NULL, city VARCHAR(120) NULL, address VARCHAR(255) NULL, parts_json JSON NULL,
 ticket_url VARCHAR(1000) NULL, ticket_status VARCHAR(190) NULL, description TEXT NULL, photo_path VARCHAR(500) NULL,
 visibility ENUM('public','private') NOT NULL DEFAULT 'public', audience_groups_json JSON NULL, private_info TEXT NULL, program_text LONGTEXT NULL,
 is_published BOOLEAN NOT NULL DEFAULT TRUE, created_by BIGINT UNSIGNED NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, INDEX idx_agenda_public(organization_id,visibility,is_published,event_date),
 FOREIGN KEY(organization_id) REFERENCES organizations(id) ON DELETE CASCADE, FOREIGN KEY(created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS agenda_event_files (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, organization_id BIGINT UNSIGNED NOT NULL, event_id BIGINT UNSIGNED NOT NULL,
 original_name VARCHAR(255) NOT NULL, stored_name VARCHAR(500) NOT NULL, mime_type VARCHAR(120) NOT NULL,
 file_size BIGINT UNSIGNED NOT NULL, file_kind ENUM('photo','attachment') NOT NULL DEFAULT 'attachment', uploaded_by BIGINT UNSIGNED NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX idx_agenda_files_event(organization_id,event_id),
 FOREIGN KEY(organization_id) REFERENCES organizations(id) ON DELETE CASCADE,
 FOREIGN KEY(event_id) REFERENCES agenda_events(id) ON DELETE CASCADE,
 FOREIGN KEY(uploaded_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO roles(code,name) VALUES ('fanfare','Fanfare'),('slagwerk','Slagwerk');

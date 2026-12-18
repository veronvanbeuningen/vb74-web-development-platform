-- WebP media library for the public website CMS.
CREATE TABLE IF NOT EXISTS content_media (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 organization_id BIGINT UNSIGNED NOT NULL,
 original_name VARCHAR(255) NOT NULL,
 file_path VARCHAR(500) NOT NULL,
 mime_type VARCHAR(80) NOT NULL DEFAULT 'image/webp',
 width INT UNSIGNED NOT NULL,
 height INT UNSIGNED NOT NULL,
 file_size BIGINT UNSIGNED NOT NULL,
 uploaded_by BIGINT UNSIGNED NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_content_media_org_created (organization_id,created_at),
 UNIQUE KEY uq_content_media_path (organization_id,file_path),
 CONSTRAINT fk_content_media_org FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE,
 CONSTRAINT fk_content_media_user FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

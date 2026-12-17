-- Facebook news integration. Apply on TEST after migrations 001-005.
CREATE TABLE IF NOT EXISTS facebook_news_posts (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 organization_id BIGINT UNSIGNED NOT NULL,
 facebook_post_id VARCHAR(100) NOT NULL,
 message TEXT NULL,
 published_at DATETIME NOT NULL,
 permalink_url VARCHAR(1000) NULL,
 picture_url TEXT NULL,
 media_json LONGTEXT NULL,
 is_hidden BOOLEAN NOT NULL DEFAULT FALSE,
 synced_at DATETIME NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_facebook_post (organization_id, facebook_post_id),
 INDEX idx_facebook_news_public (organization_id, is_hidden, published_at),
 CONSTRAINT fk_facebook_news_org FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS facebook_news_sync_state (
 organization_id BIGINT UNSIGNED PRIMARY KEY,
 last_synced_at DATETIME NULL,
 last_error VARCHAR(1000) NULL,
 CONSTRAINT fk_facebook_news_sync_org FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

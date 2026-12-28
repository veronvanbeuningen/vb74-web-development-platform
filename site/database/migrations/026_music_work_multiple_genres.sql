-- Meerdere genre-tags per muziekstuk voor Eendracht.
CREATE TABLE IF NOT EXISTS music_work_genres (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 organization_id BIGINT UNSIGNED NOT NULL,
 work_id BIGINT UNSIGNED NOT NULL,
 genre VARCHAR(80) NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_music_work_genre (organization_id, work_id, genre),
 INDEX idx_music_work_genres_genre (organization_id, genre),
 CONSTRAINT fk_music_work_genres_organization FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE,
 CONSTRAINT fk_music_work_genres_work FOREIGN KEY (work_id) REFERENCES music_works(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Zet bestaande enkelvoudige genres om naar tags; de oude kolom blijft voorlopig
-- gevuld met het eerste genre voor compatibiliteit met oudere exports en koppelingen.
INSERT IGNORE INTO music_work_genres (organization_id, work_id, genre)
SELECT organization_id, id, TRIM(type)
FROM music_works
WHERE NULLIF(TRIM(type), '') IS NOT NULL;

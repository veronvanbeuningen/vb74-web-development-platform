-- Genrekeuzelijst en BUMA-uitvoeringsregistratie voor Eendracht.
CREATE TABLE IF NOT EXISTS music_genres (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 organization_id BIGINT UNSIGNED NOT NULL,
 genre VARCHAR(80) NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_music_genre (organization_id, genre),
 CONSTRAINT fk_music_genres_organization FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO music_genres (organization_id, genre)
SELECT o.id, g.genre
FROM organizations o
JOIN (
 SELECT 'Mars' AS genre UNION ALL SELECT 'Concertwerk' UNION ALL SELECT 'Klassiek'
 UNION ALL SELECT 'Pop' UNION ALL SELECT 'Rock' UNION ALL SELECT 'Film & TV'
 UNION ALL SELECT 'Musical' UNION ALL SELECT 'Jazz' UNION ALL SELECT 'Latin'
 UNION ALL SELECT 'Fanfare' UNION ALL SELECT 'Egerländer' UNION ALL SELECT 'Volksmuziek'
 UNION ALL SELECT 'Kerst' UNION ALL SELECT 'Carnaval' UNION ALL SELECT 'Religieus'
 UNION ALL SELECT 'Jeugd' UNION ALL SELECT 'Solowerk' UNION ALL SELECT 'Medley'
 UNION ALL SELECT 'Overig'
) g ON 1=1
WHERE o.code = 'eendracht';

-- Neem bestaande vrije genrewaarden over zodat de huidige catalogus intact blijft.
INSERT IGNORE INTO music_genres (organization_id, genre)
SELECT organization_id, TRIM(type)
FROM music_works
WHERE NULLIF(TRIM(type), '') IS NOT NULL;

CREATE TABLE IF NOT EXISTS music_work_performances (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 organization_id BIGINT UNSIGNED NOT NULL,
 work_id BIGINT UNSIGNED NOT NULL,
 performed_year SMALLINT UNSIGNED NOT NULL,
 concert_name VARCHAR(190) NOT NULL,
 created_by BIGINT UNSIGNED NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_music_work_performance (work_id, performed_year, concert_name),
 INDEX idx_music_performance_year (organization_id, performed_year, concert_name),
 CONSTRAINT fk_music_performance_organization FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE,
 CONSTRAINT fk_music_performance_work FOREIGN KEY (work_id) REFERENCES music_works(id) ON DELETE CASCADE,
 CONSTRAINT fk_music_performance_user FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

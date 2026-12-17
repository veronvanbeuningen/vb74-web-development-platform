-- Eendracht Digitaal uitbreiding: ledeninstrument, actieproducten en ordercontext.
-- Uitvoeren op TEST na migraties 001 en 002.
ALTER TABLE persons ADD COLUMN instrument VARCHAR(120) NULL;
ALTER TABLE events ADD COLUMN event_type VARCHAR(30) NOT NULL DEFAULT 'event';
CREATE TABLE IF NOT EXISTS event_products (
 event_id BIGINT UNSIGNED NOT NULL,
 product_id BIGINT UNSIGNED NOT NULL,
 sort_order INT NOT NULL DEFAULT 0,
 PRIMARY KEY(event_id,product_id),
 FOREIGN KEY(event_id) REFERENCES events(id) ON DELETE CASCADE,
 FOREIGN KEY(product_id) REFERENCES shop_products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

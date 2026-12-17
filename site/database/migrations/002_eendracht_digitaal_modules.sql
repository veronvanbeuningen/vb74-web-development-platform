-- Eendracht Digitaal modules: run after 001_initial_schema.sql on TEST first.
CREATE TABLE IF NOT EXISTS sheet_files (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, organization_id BIGINT UNSIGNED NOT NULL,
 work_id BIGINT UNSIGNED NULL, original_name VARCHAR(255) NOT NULL, stored_name VARCHAR(255) NOT NULL,
 mime_type VARCHAR(100) NOT NULL, file_size BIGINT UNSIGNED NOT NULL, uploaded_by BIGINT UNSIGNED NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(organization_id) REFERENCES organizations(id), FOREIGN KEY(work_id) REFERENCES music_works(id) ON DELETE SET NULL,
 FOREIGN KEY(uploaded_by) REFERENCES users(id) ON DELETE SET NULL, INDEX idx_sheet_work(work_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS shop_products (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, organization_id BIGINT UNSIGNED NOT NULL,
 name VARCHAR(190) NOT NULL, description TEXT NULL, price DECIMAL(10,2) NOT NULL,
 stock INT NULL, is_active BOOLEAN NOT NULL DEFAULT TRUE, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(organization_id) REFERENCES organizations(id), INDEX idx_product_active(organization_id,is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS events (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, organization_id BIGINT UNSIGNED NOT NULL,
 title VARCHAR(190) NOT NULL, description TEXT NULL, venue VARCHAR(190) NULL,
 starts_at DATETIME NOT NULL, ticket_price DECIMAL(10,2) NOT NULL DEFAULT 0,
 ticket_capacity INT NULL, sales_open BOOLEAN NOT NULL DEFAULT TRUE,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(organization_id) REFERENCES organizations(id), INDEX idx_event_date(organization_id,starts_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sales_orders (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, organization_id BIGINT UNSIGNED NOT NULL,
 order_number VARCHAR(60) NOT NULL, customer_name VARCHAR(190) NOT NULL, customer_email VARCHAR(190) NULL,
 order_type ENUM('product','ticket') NOT NULL, status ENUM('open','paid','cancelled','fulfilled') NOT NULL DEFAULT 'open',
 total_amount DECIMAL(10,2) NOT NULL DEFAULT 0, notes TEXT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_sales_order(organization_id,order_number), FOREIGN KEY(organization_id) REFERENCES organizations(id),
 INDEX idx_sales_status(organization_id,status,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sales_order_items (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, order_id BIGINT UNSIGNED NOT NULL,
 product_id BIGINT UNSIGNED NULL, event_id BIGINT UNSIGNED NULL, description VARCHAR(190) NOT NULL,
 quantity INT UNSIGNED NOT NULL DEFAULT 1, unit_price DECIMAL(10,2) NOT NULL, line_total DECIMAL(10,2) NOT NULL,
 FOREIGN KEY(order_id) REFERENCES sales_orders(id) ON DELETE CASCADE,
 FOREIGN KEY(product_id) REFERENCES shop_products(id) ON DELETE SET NULL,
 FOREIGN KEY(event_id) REFERENCES events(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS payments (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, order_id BIGINT UNSIGNED NOT NULL,
 amount DECIMAL(10,2) NOT NULL, method ENUM('cash','bank_transfer','pin','online','other') NOT NULL DEFAULT 'bank_transfer',
 status ENUM('pending','paid','refunded','failed') NOT NULL DEFAULT 'pending',
 reference VARCHAR(190) NULL, paid_at DATETIME NULL, recorded_by BIGINT UNSIGNED NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(order_id) REFERENCES sales_orders(id) ON DELETE CASCADE,
 FOREIGN KEY(recorded_by) REFERENCES users(id) ON DELETE SET NULL, INDEX idx_payment_status(order_id,status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

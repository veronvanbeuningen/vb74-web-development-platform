-- Import into a new TEST database first. Do not run against production data.
CREATE TABLE IF NOT EXISTS organizations (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, code VARCHAR(40) NOT NULL UNIQUE,
 name VARCHAR(190) NOT NULL, legal_name VARCHAR(190) NULL, organization_type VARCHAR(40) NOT NULL,
 brand_config JSON NULL, is_active BOOLEAN NOT NULL DEFAULT TRUE,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS persons (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, first_name VARCHAR(100) NOT NULL,
 middle_name VARCHAR(100) NULL,last_name VARCHAR(120) NOT NULL,email VARCHAR(190) NULL,phone VARCHAR(40) NULL,
 date_of_birth DATE NULL,address_line VARCHAR(190) NULL,postal_code VARCHAR(12) NULL,city VARCHAR(120) NULL,
 country_code CHAR(2) NOT NULL DEFAULT 'NL',created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 INDEX idx_person_name(last_name,first_name),INDEX idx_person_email(email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS users (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,person_id BIGINT UNSIGNED NULL,email VARCHAR(190) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL,status ENUM('invited','active','blocked') NOT NULL DEFAULT 'invited',
 last_login_at DATETIME NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(person_id) REFERENCES persons(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS roles (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,code VARCHAR(50) NOT NULL UNIQUE,name VARCHAR(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS organization_user_roles (
 organization_id BIGINT UNSIGNED NOT NULL,user_id BIGINT UNSIGNED NOT NULL,role_id BIGINT UNSIGNED NOT NULL,
 PRIMARY KEY(organization_id,user_id,role_id),
 FOREIGN KEY(organization_id) REFERENCES organizations(id) ON DELETE CASCADE,
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
 FOREIGN KEY(role_id) REFERENCES roles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS memberships (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,organization_id BIGINT UNSIGNED NOT NULL,person_id BIGINT UNSIGNED NOT NULL,
 membership_number VARCHAR(50) NULL,membership_type VARCHAR(80) NULL,status ENUM('pending','active','paused','ended') DEFAULT 'pending',
 start_date DATE NULL,end_date DATE NULL,notes TEXT NULL,UNIQUE KEY uq_membership_number(organization_id,membership_number),
 FOREIGN KEY(organization_id) REFERENCES organizations(id),FOREIGN KEY(person_id) REFERENCES persons(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS student_profiles (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,organization_id BIGINT UNSIGNED NOT NULL,person_id BIGINT UNSIGNED NOT NULL,
 guardian_person_id BIGINT UNSIGNED NULL,status ENUM('prospect','active','paused','finished') DEFAULT 'prospect',notes TEXT NULL,
 UNIQUE KEY uq_student(organization_id,person_id),FOREIGN KEY(organization_id) REFERENCES organizations(id),
 FOREIGN KEY(person_id) REFERENCES persons(id),FOREIGN KEY(guardian_person_id) REFERENCES persons(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS teachers (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,organization_id BIGINT UNSIGNED NOT NULL,person_id BIGINT UNSIGNED NOT NULL,
 expertise VARCHAR(255) NULL,contract_status VARCHAR(40) NULL,is_active BOOLEAN DEFAULT TRUE,
 UNIQUE KEY uq_teacher(organization_id,person_id),FOREIGN KEY(organization_id) REFERENCES organizations(id),
 FOREIGN KEY(person_id) REFERENCES persons(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS courses (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,organization_id BIGINT UNSIGNED NOT NULL,name VARCHAR(160) NOT NULL,
 instrument VARCHAR(120) NULL,course_type VARCHAR(80) NULL,description TEXT NULL,is_active BOOLEAN DEFAULT TRUE,
 FOREIGN KEY(organization_id) REFERENCES organizations(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS enrollments (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,organization_id BIGINT UNSIGNED NOT NULL,student_id BIGINT UNSIGNED NOT NULL,
 course_id BIGINT UNSIGNED NOT NULL,teacher_id BIGINT UNSIGNED NULL,start_date DATE NULL,end_date DATE NULL,
 status ENUM('requested','active','paused','completed','cancelled') DEFAULT 'requested',
 FOREIGN KEY(organization_id) REFERENCES organizations(id),FOREIGN KEY(student_id) REFERENCES student_profiles(id),
 FOREIGN KEY(course_id) REFERENCES courses(id),FOREIGN KEY(teacher_id) REFERENCES teachers(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS instruments (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,organization_id BIGINT UNSIGNED NOT NULL,inventory_code VARCHAR(60) NOT NULL,
 name VARCHAR(160) NOT NULL,brand VARCHAR(100) NULL,model VARCHAR(100) NULL,serial_number VARCHAR(120) NULL,
 condition_status VARCHAR(50) NULL,assigned_person_id BIGINT UNSIGNED NULL,purchase_date DATE NULL,notes TEXT NULL,
 UNIQUE KEY uq_instrument(organization_id,inventory_code),FOREIGN KEY(organization_id) REFERENCES organizations(id),
 FOREIGN KEY(assigned_person_id) REFERENCES persons(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS music_works (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,organization_id BIGINT UNSIGNED NOT NULL,title VARCHAR(190) NOT NULL,
 composer VARCHAR(160) NULL,arranger VARCHAR(160) NULL,publisher VARCHAR(160) NULL,catalogue_number VARCHAR(80) NULL,
 ensemble VARCHAR(100) NULL,storage_reference VARCHAR(255) NULL,notes TEXT NULL,
 FOREIGN KEY(organization_id) REFERENCES organizations(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS music_parts (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,work_id BIGINT UNSIGNED NOT NULL,part_name VARCHAR(120) NOT NULL,
 quantity INT UNSIGNED NOT NULL DEFAULT 1,available_quantity INT UNSIGNED NOT NULL DEFAULT 1,
 FOREIGN KEY(work_id) REFERENCES music_works(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS friends (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,organization_id BIGINT UNSIGNED NOT NULL,person_id BIGINT UNSIGNED NOT NULL,
 contribution_amount DECIMAL(10,2) NULL,contribution_frequency VARCHAR(30) NULL,status ENUM('prospect','active','ended') DEFAULT 'prospect',
 FOREIGN KEY(organization_id) REFERENCES organizations(id),FOREIGN KEY(person_id) REFERENCES persons(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS marketing_consents (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,organization_id BIGINT UNSIGNED NOT NULL,person_id BIGINT UNSIGNED NOT NULL,
 channel ENUM('email','post') NOT NULL DEFAULT 'email',purpose VARCHAR(100) NOT NULL,
 consent_status ENUM('granted','withdrawn','unknown') NOT NULL DEFAULT 'unknown',captured_at DATETIME NULL,source VARCHAR(160) NULL,
 INDEX idx_consent(organization_id,channel,consent_status),FOREIGN KEY(organization_id) REFERENCES organizations(id),
 FOREIGN KEY(person_id) REFERENCES persons(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS orders (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,organization_id BIGINT UNSIGNED NOT NULL,person_id BIGINT UNSIGNED NULL,
 order_number VARCHAR(60) NOT NULL,status ENUM('draft','placed','paid','fulfilled','cancelled') DEFAULT 'draft',
 total_amount DECIMAL(10,2) NOT NULL DEFAULT 0,placed_at DATETIME NULL,UNIQUE KEY uq_order(organization_id,order_number),
 FOREIGN KEY(organization_id) REFERENCES organizations(id),FOREIGN KEY(person_id) REFERENCES persons(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS order_items (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,order_id BIGINT UNSIGNED NOT NULL,description VARCHAR(190) NOT NULL,
 quantity DECIMAL(10,2) NOT NULL DEFAULT 1,unit_price DECIMAL(10,2) NOT NULL DEFAULT 0,line_total DECIMAL(10,2) NOT NULL DEFAULT 0,
 FOREIGN KEY(order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS audit_log (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,organization_id BIGINT UNSIGNED NULL,user_id BIGINT UNSIGNED NULL,
 action VARCHAR(100) NOT NULL,entity_type VARCHAR(100) NOT NULL,entity_id BIGINT UNSIGNED NULL,metadata JSON NULL,
 ip_address VARCHAR(45) NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_audit(organization_id,created_at),FOREIGN KEY(organization_id) REFERENCES organizations(id) ON DELETE SET NULL,
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT IGNORE INTO organizations(code,name,legal_name,organization_type,brand_config) VALUES
('eendracht','Muziekvereniging Eendracht','Muziekvereniging Eendracht Afferden','association','{"primary":"#174b86"}'),
('opmaat','Muziekschool OPMAAT','Stichting Muziekschool OPMAAT','foundation','{"primary":"#824c8c"}');
INSERT IGNORE INTO roles(code,name) VALUES
('platform_admin','Platformbeheerder'),('organization_admin','Organisatiebeheerder'),('board','Bestuur'),
('membership_admin','Ledenadministratie'),('finance','Financieel beheer'),('teacher','Docent'),
('conductor','Dirigent'),('music_manager','Muziekbeheer'),('member','Lid'),('student','Leerling');
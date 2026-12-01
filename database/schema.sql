-- OPTIONAL: the site creates all of this automatically on first visit.
-- Import this in phpMyAdmin only if you prefer to set up the database by hand.
CREATE DATABASE IF NOT EXISTS memora CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE memora;
CREATE TABLE IF NOT EXISTS visitors(id INT AUTO_INCREMENT PRIMARY KEY, full_name VARCHAR(120) NOT NULL, email VARCHAR(190) NULL, phone VARCHAR(30) NULL, visitor_token_hash CHAR(64) NOT NULL UNIQUE, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX(full_name)) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS consents(id INT AUTO_INCREMENT PRIMARY KEY, visitor_id INT NOT NULL, consent_text_version VARCHAR(20) NOT NULL, consent_status TINYINT(1) NOT NULL, consented_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, ip_address VARCHAR(45) NULL, FOREIGN KEY(visitor_id) REFERENCES visitors(id) ON DELETE CASCADE) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS photos(id INT AUTO_INCREMENT PRIMARY KEY, visitor_id INT NOT NULL, consent_id INT NULL, original_filename VARCHAR(255) NULL, stored_filename VARCHAR(60) NOT NULL UNIQUE, mime_type VARCHAR(40) NULL, file_size INT NULL, width INT NULL, height INT NULL, approval_status ENUM('pending','approved','hidden') NOT NULL DEFAULT 'approved', uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(visitor_id) REFERENCES visitors(id) ON DELETE CASCADE, FOREIGN KEY(consent_id) REFERENCES consents(id) ON DELETE SET NULL, INDEX(approval_status), INDEX(uploaded_at)) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS admins(id INT AUTO_INCREMENT PRIMARY KEY, username VARCHAR(60) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS slideshow_settings(id INT PRIMARY KEY, photo_duration INT NOT NULL DEFAULT 8, transition_type VARCHAR(20) NOT NULL DEFAULT 'fade', autoplay TINYINT(1) NOT NULL DEFAULT 1, require_approval TINYINT(1) NOT NULL DEFAULT 0) ENGINE=InnoDB;
INSERT IGNORE INTO slideshow_settings(id) VALUES(1);

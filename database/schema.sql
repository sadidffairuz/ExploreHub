CREATE DATABASE IF NOT EXISTS explorehub CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE explorehub;

CREATE TABLE IF NOT EXISTS users (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin','editor') NOT NULL DEFAULT 'editor',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS destinations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(190) NOT NULL UNIQUE,
  title VARCHAR(190) NOT NULL,
  category VARCHAR(80) NOT NULL,
  location VARCHAR(190) NOT NULL,
  region VARCHAR(120) NOT NULL,
  description TEXT NOT NULL,
  price_estimate INT UNSIGNED DEFAULT NULL,
  duration VARCHAR(80) DEFAULT NULL,
  difficulty VARCHAR(80) DEFAULT NULL,
  image_path VARCHAR(255) DEFAULT NULL,
  is_published TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_destinations_category (category),
  INDEX idx_destinations_region (region),
  INDEX idx_destinations_published (is_published)
);

CREATE TABLE IF NOT EXISTS bookings (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  reference_code VARCHAR(24) NOT NULL UNIQUE,
  destination_id BIGINT UNSIGNED DEFAULT NULL,
  activity VARCHAR(120) NOT NULL,
  destination_name VARCHAR(190) NOT NULL,
  travel_date DATE NOT NULL,
  participant_count SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  customer_name VARCHAR(120) NOT NULL,
  customer_phone VARCHAR(24) NOT NULL,
  notes TEXT DEFAULT NULL,
  status ENUM('pending','contacted','confirmed','cancelled') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_bookings_destination FOREIGN KEY (destination_id) REFERENCES destinations(id) ON DELETE SET NULL,
  INDEX idx_bookings_date (travel_date),
  INDEX idx_bookings_status (status)
);

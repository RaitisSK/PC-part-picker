-- PC Part Picker shēma. Der gan MariaDB (XAMPP), gan MySQL 8 (serveris).
-- Importē TUKŠĀ datu bāzē (phpMyAdmin: vispirms izvēlies datu bāzi kreisajā pusē, tad Import).
-- Tabulu nosaukumi (users, components, builds...) var sadurties ar jau esošām tabulām; ja datu bāzē jau kaut kas ir,
-- izveido atsevišķu datu bāzi. Lai sāktu no jauna, vispirms izpildi sql/reset.sql (DZĒŠ šīs lietotnes tabulas).
SET NAMES utf8mb4;

CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(190) NOT NULL UNIQUE,
  display_name VARCHAR(80) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('user','admin') NOT NULL DEFAULT 'user',
  email_verified_at DATETIME NULL,
  theme_bg CHAR(7) NULL,
  theme_text CHAR(7) NULL,
  theme_accent CHAR(7) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE email_verifications (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL UNIQUE,
  expires_at DATETIME NOT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE categories (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(30) NOT NULL UNIQUE,
  name VARCHAR(60) NOT NULL,
  sort_order TINYINT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE components (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category_id INT UNSIGNED NOT NULL,
  name VARCHAR(150) NOT NULL,
  brand VARCHAR(60) NOT NULL,
  summary VARCHAR(190) NOT NULL DEFAULT '',
  socket VARCHAR(20) NULL,
  memory_type VARCHAR(10) NULL,
  tdp_w SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  psu_w SMALLINT UNSIGNED NULL,
  length_mm SMALLINT UNSIGNED NULL,
  height_mm SMALLINT UNSIGNED NULL,
  max_gpu_mm SMALLINT UNSIGNED NULL,
  max_cooler_mm SMALLINT UNSIGNED NULL,
  requires_expo TINYINT(1) NOT NULL DEFAULT 0,
  cores TINYINT UNSIGNED NULL,
  threads TINYINT UNSIGNED NULL,
  boost_ghz DECIMAL(3,1) NULL,
  compare_url VARCHAR(500) NULL,
  image VARCHAR(120) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (category_id) REFERENCES categories(id),
  INDEX idx_components_category (category_id, brand)
) ENGINE=InnoDB;

CREATE TABLE component_images (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  component_id INT UNSIGNED NOT NULL,
  file VARCHAR(120) NOT NULL,
  sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_component_images (component_id, sort_order, id),
  FOREIGN KEY (component_id) REFERENCES components(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE retailer_prices (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  component_id INT UNSIGNED NOT NULL,
  store_name VARCHAR(60) NOT NULL,
  price DECIMAL(10,2) NOT NULL,
  url VARCHAR(500) NOT NULL DEFAULT '',
  source ENUM('manual','salidzini','shop') NOT NULL DEFAULT 'manual',
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_price (component_id, store_name, source),
  FOREIGN KEY (component_id) REFERENCES components(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE price_history (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  component_id INT UNSIGNED NOT NULL,
  store_name VARCHAR(60) NOT NULL,
  price DECIMAL(10,2) NOT NULL,
  recorded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_history (component_id, recorded_at),
  FOREIGN KEY (component_id) REFERENCES components(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE builds (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  name VARCHAR(80) NOT NULL,
  tag VARCHAR(60) NULL,
  description VARCHAR(200) NULL,
  budget DECIMAL(10,2) NULL,
  share_token CHAR(32) NULL UNIQUE,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE build_items (
  build_id INT UNSIGNED NOT NULL,
  slot ENUM('cpu','motherboard','ram','gpu','storage','storage2','psu','case','cooler') NOT NULL,
  component_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (build_id, slot),
  FOREIGN KEY (build_id) REFERENCES builds(id) ON DELETE CASCADE,
  FOREIGN KEY (component_id) REFERENCES components(id) ON DELETE CASCADE
) ENGINE=InnoDB;

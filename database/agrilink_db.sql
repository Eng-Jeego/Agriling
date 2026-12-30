-- AgriLink — Agricultural Market Price and Farmer Connection System
-- Database: agrilink_db  |  Import in phpMyAdmin (Import tab) or:
--   C:\xampp\mysql\bin\mysql.exe -u root < database/agrilink_db.sql
-- WARNING: re-importing DROPS existing AgriLink data.

DROP DATABASE IF EXISTS agrilink_db;
CREATE DATABASE agrilink_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE agrilink_db;

-- ---------------------------------------------------------------------------
-- Users (all roles). Passwords are hashed with password_hash().
-- Default password for every sample account: Password123
-- ---------------------------------------------------------------------------
CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  first_name VARCHAR(50) NOT NULL,
  last_name VARCHAR(50) NOT NULL,
  sex ENUM('Male','Female') NOT NULL,
  username VARCHAR(30) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  phone VARCHAR(20) NOT NULL,
  email VARCHAR(100) NOT NULL UNIQUE,
  profile_picture VARCHAR(255) DEFAULT NULL,
  user_type ENUM('admin','farmer','wholesaler','retailer','consumer') NOT NULL DEFAULT 'consumer',
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE farmer_profiles (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL UNIQUE,
  farm_name VARCHAR(100) NOT NULL,
  location VARCHAR(150) NOT NULL,
  description TEXT,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE categories (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(60) NOT NULL UNIQUE,
  description VARCHAR(255),
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Shared crop catalogue (used by farmer listings AND market prices)
CREATE TABLE commodities (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category_id INT UNSIGNED NOT NULL,
  name VARCHAR(80) NOT NULL UNIQUE,
  FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT,
  INDEX (category_id)
) ENGINE=InnoDB;

CREATE TABLE markets (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE,
  location VARCHAR(150) NOT NULL,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE units (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(30) NOT NULL UNIQUE,
  label VARCHAR(50) NOT NULL,
  kg_factor DECIMAL(10,4) DEFAULT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE products (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  farmer_id INT UNSIGNED NOT NULL,
  commodity_id INT UNSIGNED NOT NULL,
  name VARCHAR(100) NOT NULL,
  description TEXT,
  image VARCHAR(255) DEFAULT NULL,
  quantity DECIMAL(10,2) NOT NULL DEFAULT 0,
  unit VARCHAR(30) NOT NULL,
  price DECIMAL(10,2) NOT NULL,
  harvest_date DATE NOT NULL,
  status ENUM('available','upcoming','sold_out') NOT NULL DEFAULT 'available',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (farmer_id) REFERENCES users(id) ON DELETE RESTRICT,
  FOREIGN KEY (commodity_id) REFERENCES commodities(id) ON DELETE RESTRICT,
  INDEX (status, harvest_date),
  INDEX (farmer_id)
) ENGINE=InnoDB;

CREATE TABLE product_units (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id INT UNSIGNED NOT NULL,
  unit VARCHAR(30) NOT NULL,
  quantity DECIMAL(10,2) NOT NULL DEFAULT 1,
  price DECIMAL(10,2) NOT NULL,
  UNIQUE KEY uniq_prod_unit (product_id, unit),
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE market_prices (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  commodity_id INT UNSIGNED NOT NULL,
  market_id INT UNSIGNED NOT NULL,
  unit VARCHAR(30) NOT NULL,
  price DECIMAL(10,2) NOT NULL,
  recorded_date DATE NOT NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_price (commodity_id, market_id, unit, recorded_date),
  FOREIGN KEY (commodity_id) REFERENCES commodities(id) ON DELETE RESTRICT,
  FOREIGN KEY (market_id) REFERENCES markets(id) ON DELETE RESTRICT,
  INDEX (recorded_date)
) ENGINE=InnoDB;

CREATE TABLE buyer_requests (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  buyer_id INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  quantity DECIMAL(10,2) NOT NULL,
  notes VARCHAR(500),
  status ENUM('pending','accepted','rejected','cancelled') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (buyer_id) REFERENCES users(id) ON DELETE RESTRICT,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT,
  INDEX (status)
) ENGINE=InnoDB;

CREATE TABLE orders (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  buyer_id INT UNSIGNED NOT NULL,
  farmer_id INT UNSIGNED NOT NULL,
  request_id INT UNSIGNED UNIQUE DEFAULT NULL,
  total DECIMAL(12,2) NOT NULL DEFAULT 0,
  status ENUM('pending','confirmed','processing','completed','cancelled') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (buyer_id) REFERENCES users(id) ON DELETE RESTRICT,
  FOREIGN KEY (farmer_id) REFERENCES users(id) ON DELETE RESTRICT,
  FOREIGN KEY (request_id) REFERENCES buyer_requests(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE order_items (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  quantity DECIMAL(10,2) NOT NULL,
  unit_price DECIMAL(10,2) NOT NULL,
  UNIQUE KEY uniq_item (order_id, product_id),
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE shopping_lists (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  name VARCHAR(100) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE shopping_list_items (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  list_id INT UNSIGNED NOT NULL,
  commodity_id INT UNSIGNED NOT NULL,
  market_id INT UNSIGNED NOT NULL,
  unit VARCHAR(30) NOT NULL,
  quantity DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (list_id) REFERENCES shopping_lists(id) ON DELETE CASCADE,
  FOREIGN KEY (commodity_id) REFERENCES commodities(id) ON DELETE RESTRICT,
  FOREIGN KEY (market_id) REFERENCES markets(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE activity_logs (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED DEFAULT NULL,
  action VARCHAR(255) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
  INDEX (created_at)
) ENGINE=InnoDB;

CREATE TABLE auth_tokens (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  type ENUM('remember','reset') NOT NULL,
  token_hash CHAR(64) NOT NULL UNIQUE,
  expires_at DATETIME NOT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX (expires_at)
) ENGINE=InnoDB;

-- Sample accounts (password: Password123)
INSERT INTO users (first_name,last_name,sex,username,password_hash,phone,email,user_type,status) VALUES
('System','Admin','Male','admin','$2y$10$ExnnlTnK3pghb5rktcSPd.9bkoquH6TpMv2i7GSrsGUU86Wu1v8ri','0610000001','admin@agrilink.test','admin','active'),
('Amina','Farah','Female','farmer1','$2y$10$ExnnlTnK3pghb5rktcSPd.9bkoquH6TpMv2i7GSrsGUU86Wu1v8ri','0610000002','farmer@agrilink.test','farmer','active'),
('Hassan','Omar','Male','wholesale1','$2y$10$ExnnlTnK3pghb5rktcSPd.9bkoquH6TpMv2i7GSrsGUU86Wu1v8ri','0610000003','wholesale@agrilink.test','wholesaler','active'),
('Leyla','Ali','Female','retailer1','$2y$10$ExnnlTnK3pghb5rktcSPd.9bkoquH6TpMv2i7GSrsGUU86Wu1v8ri','0610000004','retailer@agrilink.test','retailer','active'),
('Yusuf','Mohamed','Male','consumer1','$2y$10$ExnnlTnK3pghb5rktcSPd.9bkoquH6TpMv2i7GSrsGUU86Wu1v8ri','0610000005','consumer@agrilink.test','consumer','active');

INSERT INTO farmer_profiles (user_id, farm_name, location, description) VALUES
(2, 'Afgooye Green Farm', 'Afgooye, Lower Shabelle', 'Family farm growing vegetables and bananas for Mogadishu markets.');

INSERT INTO categories (name, description) VALUES
('Vegetables', 'Fresh leafy and fruit vegetables'),
('Fruits', 'Seasonal fruits'),
('Grains', 'Cereals and dry grains'),
('Spices', 'Local herbs and spices');

INSERT INTO commodities (category_id, name) VALUES
(1, 'Tomato'),
(1, 'Onion'),
(1, 'Potato'),
(2, 'Banana'),
(2, 'Mango'),
(3, 'Maize'),
(3, 'Sorghum'),
(4, 'Coriander');

INSERT INTO markets (name, location, status) VALUES
('Bakara Market', 'Mogadishu', 'active'),
('Hamar Weyne Market', 'Mogadishu', 'active'),
('Suuqa Weyne', 'Afgooye', 'active'),
('Hargeisa Central Market', 'Hargeisa', 'active');

INSERT INTO units (code, label, kg_factor, is_active) VALUES
('KG', 'kg', 1.0000, 1),
('HALF_KG', '½ kg', 0.5000, 1),
('QUARTER_KG', '¼ kg', 0.2500, 1),
('PCS', 'pcs', NULL, 1);

INSERT INTO products (farmer_id, commodity_id, name, description, image, quantity, unit, price, harvest_date, status) VALUES
(2, 1, 'Fresh Tomatoes', 'Ripe greenhouse tomatoes, packed the same morning.', 'tomatoes.jpg', 250.00, 'KG', 1.10, '2026-12-20', 'available'),
(2, 2, 'Red Onions', 'Dry red onions suitable for wholesale.', 'onions.jpg', 400.00, 'KG', 0.85, '2026-12-18', 'available'),
(2, 4, 'Sweet Bananas', 'Cavendish bananas from Afgooye.', 'bananas.jpg', 600.00, 'KG', 0.70, '2026-12-22', 'available'),
(2, 5, 'Seasonal Mangoes', 'Kent mangoes — harvest starts next week.', 'mangoes.jpg', 120.00, 'KG', 1.50, '2026-12-30', 'upcoming');

INSERT INTO market_prices (commodity_id, market_id, unit, price, recorded_date) VALUES
(1, 1, 'KG', 1.20, '2026-12-26'),
(1, 2, 'KG', 1.35, '2026-12-26'),
(1, 3, 'KG', 1.05, '2026-12-26'),
(1, 4, 'KG', 1.40, '2026-12-26'),
(2, 1, 'KG', 0.90, '2026-12-26'),
(2, 2, 'KG', 0.95, '2026-12-26'),
(2, 3, 'KG', 0.80, '2026-12-26'),
(4, 1, 'KG', 0.80, '2026-12-26'),
(4, 2, 'KG', 0.90, '2026-12-26'),
(4, 3, 'KG', 0.65, '2026-12-26'),
(5, 1, 'KG', 1.60, '2026-12-26'),
(5, 2, 'KG', 1.75, '2026-12-26'),
(6, 1, 'KG', 0.55, '2026-12-26'),
(6, 4, 'KG', 0.60, '2026-12-26'),
(1, 1, 'HALF_KG', 0.65, '2026-12-26'),
(1, 1, 'QUARTER_KG', 0.35, '2026-12-26'),
(4, 1, 'PCS', 0.15, '2026-12-26');

INSERT INTO buyer_requests (buyer_id, product_id, quantity, notes, status) VALUES
(3, 1, 80.00, 'Need delivery to Bakara stall 12.', 'pending'),
(4, 3, 40.00, 'For retail shop in Hamar Weyne.', 'accepted');

INSERT INTO orders (buyer_id, farmer_id, request_id, total, status) VALUES
(4, 2, 2, 28.00, 'confirmed');

INSERT INTO order_items (order_id, product_id, quantity, unit_price) VALUES
(1, 3, 40.00, 0.70);

INSERT INTO shopping_lists (user_id, name) VALUES
(5, 'Weekly kitchen list');

INSERT INTO shopping_list_items (list_id, commodity_id, market_id, unit, quantity) VALUES
(1, 1, 1, 'KG', 3.00),
(1, 2, 1, 'KG', 2.00),
(1, 4, 1, 'KG', 5.00);

INSERT INTO activity_logs (user_id, action) VALUES
(1, 'System installed with sample data'),
(2, 'Published harvest products'),
(3, 'Submitted bulk tomato request');

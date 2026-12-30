-- Migration: Add dynamic units table and convert ENUM unit columns to VARCHAR(30)
-- Safe to run on an existing agrilink_db database without dropping data.
USE agrilink_db;

CREATE TABLE IF NOT EXISTS units (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(30) NOT NULL UNIQUE,
  label VARCHAR(50) NOT NULL,
  kg_factor DECIMAL(10,4) DEFAULT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT IGNORE INTO units (code, label, kg_factor, is_active) VALUES
('KG', 'kg', 1.0000, 1),
('HALF_KG', '½ kg', 0.5000, 1),
('QUARTER_KG', '¼ kg', 0.2500, 1),
('PCS', 'pcs', NULL, 1);

ALTER TABLE products MODIFY COLUMN unit VARCHAR(30) NOT NULL;
ALTER TABLE market_prices MODIFY COLUMN unit VARCHAR(30) NOT NULL;
ALTER TABLE shopping_list_items MODIFY COLUMN unit VARCHAR(30) NOT NULL;

CREATE TABLE IF NOT EXISTS product_units (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id INT UNSIGNED NOT NULL,
  unit VARCHAR(30) NOT NULL,
  quantity DECIMAL(10,2) NOT NULL DEFAULT 1,
  price DECIMAL(10,2) NOT NULL,
  UNIQUE KEY uniq_prod_unit (product_id, unit),
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

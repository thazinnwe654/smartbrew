CREATE DATABASE IF NOT EXISTS smartbrew_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE smartbrew_db;

CREATE TABLE IF NOT EXISTS customers (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  display_name VARCHAR(80) NOT NULL,
  qr_token CHAR(64) NOT NULL,
  is_demo TINYINT(1) NOT NULL DEFAULT 0,
  demo_key VARCHAR(40) NULL,
  is_seed TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  UNIQUE KEY uq_customers_qr (qr_token),
  UNIQUE KEY uq_customers_demo (demo_key)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS customer_preferences (
  customer_id INT UNSIGNED PRIMARY KEY,
  category VARCHAR(40) NOT NULL,
  temperature ENUM('hot','iced','either') NOT NULL DEFAULT 'either',
  sweetness ENUM('none','low','medium','high') NOT NULL DEFAULT 'medium',
  milk VARCHAR(20) NOT NULL DEFAULT 'dairy',
  CONSTRAINT fk_pref_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS products (
  id INT UNSIGNED PRIMARY KEY,
  sku VARCHAR(20) NOT NULL,
  name VARCHAR(80) NOT NULL,
  category VARCHAR(40) NOT NULL,
  description VARCHAR(400) NOT NULL,
  base_price_mmk INT UNSIGNED NOT NULL,
  image VARCHAR(120) NOT NULL,
  allow_size TINYINT(1) NOT NULL DEFAULT 1,
  temperatures VARCHAR(20) NOT NULL DEFAULT 'hot,iced',
  allow_sweet TINYINT(1) NOT NULL DEFAULT 1,
  allow_milk TINYINT(1) NOT NULL DEFAULT 1,
  allow_shot TINYINT(1) NOT NULL DEFAULT 1,
  allow_syrup TINYINT(1) NOT NULL DEFAULT 1,
  allow_whip TINYINT(1) NOT NULL DEFAULT 0,
  is_available TINYINT(1) NOT NULL DEFAULT 1,
  is_featured TINYINT(1) NOT NULL DEFAULT 0,
  UNIQUE KEY uq_products_sku (sku),
  KEY idx_products_category (category)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS orders (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_number VARCHAR(20) NOT NULL,
  customer_id INT UNSIGNED NOT NULL,
  status ENUM('confirmed','cancelled') NOT NULL DEFAULT 'confirmed',
  subtotal_mmk INT UNSIGNED NOT NULL,
  discount_mmk INT UNSIGNED NOT NULL DEFAULT 0,
  total_mmk INT UNSIGNED NOT NULL,
  points_earned INT UNSIGNED NOT NULL DEFAULT 0,
  reward_code VARCHAR(40) NULL,
  idempotency_key CHAR(48) NOT NULL,
  is_seed TINYINT(1) NOT NULL DEFAULT 0,
  prep_minutes TINYINT UNSIGNED NOT NULL DEFAULT 8,
  created_at DATETIME NOT NULL,
  UNIQUE KEY uq_orders_number (order_number),
  UNIQUE KEY uq_orders_idem (idempotency_key),
  KEY idx_orders_customer (customer_id, created_at),
  KEY idx_orders_created (created_at),
  CONSTRAINT fk_orders_customer FOREIGN KEY (customer_id) REFERENCES customers(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS order_items (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  product_name VARCHAR(80) NOT NULL,
  qty SMALLINT UNSIGNED NOT NULL,
  size_code CHAR(1) NULL,
  temperature VARCHAR(10) NULL,
  sweetness VARCHAR(10) NULL,
  milk VARCHAR(20) NULL,
  extras VARCHAR(160) NULL,
  unit_price_mmk INT UNSIGNED NOT NULL,
  line_total_mmk INT UNSIGNED NOT NULL,
  KEY idx_items_order (order_id),
  KEY idx_items_product (product_id),
  CONSTRAINT fk_items_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  CONSTRAINT fk_items_product FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS payments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id INT UNSIGNED NOT NULL,
  method ENUM('demo_cash','demo_card','demo_qr') NOT NULL,
  amount_mmk INT UNSIGNED NOT NULL,
  status ENUM('simulated') NOT NULL DEFAULT 'simulated',
  created_at DATETIME NOT NULL,
  KEY idx_payments_order (order_id),
  CONSTRAINT fk_payments_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS loyalty_transactions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  customer_id INT UNSIGNED NOT NULL,
  order_id INT UNSIGNED NULL,
  points_delta INT NOT NULL,
  balance_after INT UNSIGNED NOT NULL,
  reason VARCHAR(40) NOT NULL,
  note VARCHAR(160) NULL,
  is_seed TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  KEY idx_loyalty_customer (customer_id, id),
  CONSTRAINT fk_loyalty_customer FOREIGN KEY (customer_id) REFERENCES customers(id),
  CONSTRAINT fk_loyalty_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS loyalty_rewards (
  code VARCHAR(40) PRIMARY KEY,
  name VARCHAR(80) NOT NULL,
  description VARCHAR(220) NOT NULL,
  points_cost INT UNSIGNED NOT NULL,
  reward_type ENUM('discount_mmk','size_upgrade','free_drink') NOT NULL,
  reward_value INT UNSIGNED NOT NULL,
  sort_order TINYINT NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS reward_redemptions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  customer_id INT UNSIGNED NOT NULL,
  order_id INT UNSIGNED NOT NULL,
  reward_code VARCHAR(40) NOT NULL,
  points_spent INT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL,
  UNIQUE KEY uq_redemptions_order (order_id),
  CONSTRAINT fk_redemptions_customer FOREIGN KEY (customer_id) REFERENCES customers(id),
  CONSTRAINT fk_redemptions_order FOREIGN KEY (order_id) REFERENCES orders(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS recommendation_events (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  customer_id INT UNSIGNED NOT NULL,
  order_id INT UNSIGNED NULL,
  source ENUM('ml','baseline','php_fallback') NOT NULL,
  model_version VARCHAR(40) NULL,
  product_ids VARCHAR(80) NOT NULL,
  scores VARCHAR(80) NOT NULL,
  explanation_codes VARCHAR(255) NOT NULL,
  outcome ENUM('pending','accepted','customized','rejected','ignored') NOT NULL DEFAULT 'pending',
  accepted_product_id INT UNSIGNED NULL,
  inference_ms INT UNSIGNED NULL,
  is_seed TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  KEY idx_reco_customer (customer_id, id),
  KEY idx_reco_outcome (outcome),
  CONSTRAINT fk_reco_customer FOREIGN KEY (customer_id) REFERENCES customers(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS model_versions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  version VARCHAR(40) NOT NULL,
  algorithm VARCHAR(80) NOT NULL,
  metrics_json TEXT NOT NULL,
  trained_at DATETIME NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS demo_sessions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  started_at DATETIME NOT NULL,
  note VARCHAR(160) NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS application_settings (
  setting_key VARCHAR(60) PRIMARY KEY,
  setting_value VARCHAR(255) NOT NULL
) ENGINE=InnoDB;

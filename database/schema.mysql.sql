-- Wild N Out Cleaners - MySQL / MariaDB schema (InnoDB, utf8mb4)
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS login_attempts;
DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS waste_reports;
DROP TABLE IF EXISTS service_requests;
DROP TABLE IF EXISTS education_topics;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS locations;
DROP TABLE IF EXISTS users;

SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(120) NOT NULL,
  email VARCHAR(160) NOT NULL UNIQUE,
  phone VARCHAR(20) NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','staff') NOT NULL DEFAULT 'staff',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  must_change_password TINYINT(1) NOT NULL DEFAULT 0,
  last_login_at DATETIME NULL,
  created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE locations (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  county VARCHAR(60) NOT NULL,
  sub_county VARCHAR(80) NOT NULL,      -- "district"
  location VARCHAR(80) NOT NULL,
  ward VARCHAR(80) NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  UNIQUE KEY uq_location (county, sub_county, location, ward),
  KEY idx_county (county, sub_county)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE service_requests (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  ref_code VARCHAR(30) NOT NULL UNIQUE,
  request_type ENUM('pickup','water_filtration','product_enquiry') NOT NULL,
  full_name VARCHAR(120) NOT NULL,
  phone VARCHAR(20) NOT NULL,
  email VARCHAR(160) NULL,
  county VARCHAR(60) NOT NULL,
  sub_county VARCHAR(80) NOT NULL,
  location VARCHAR(80) NOT NULL,
  ward VARCHAR(80) NOT NULL,
  specifics VARCHAR(200) NOT NULL,
  waste_type VARCHAR(60) NULL,
  preferred_date DATE NULL,
  details TEXT NULL,
  status ENUM('new','scheduled','in_progress','completed','cancelled') NOT NULL DEFAULT 'new',
  assigned_to INT UNSIGNED NULL,
  admin_notes TEXT NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  KEY idx_status (status),
  KEY idx_type (request_type),
  CONSTRAINT fk_req_user FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE waste_reports (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  ref_code VARCHAR(30) NOT NULL UNIQUE,
  full_name VARCHAR(120) NOT NULL,
  phone VARCHAR(20) NOT NULL,
  email VARCHAR(160) NULL,
  county VARCHAR(60) NOT NULL,
  sub_county VARCHAR(80) NOT NULL,
  location VARCHAR(80) NOT NULL,
  ward VARCHAR(80) NOT NULL,
  specifics VARCHAR(200) NOT NULL,
  issue_type VARCHAR(60) NOT NULL,
  description TEXT NOT NULL,
  status ENUM('new','investigating','resolved','dismissed') NOT NULL DEFAULT 'new',
  assigned_to INT UNSIGNED NULL,
  admin_notes TEXT NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  KEY idx_status (status),
  CONSTRAINT fk_rep_user FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE products (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  category VARCHAR(40) NOT NULL,         -- Waste tools | Sanitary care | Health & safety | Water care
  purpose VARCHAR(160) NOT NULL,         -- what it is used for
  description VARCHAR(255) NOT NULL,
  unit_price INT UNSIGNED NOT NULL,      -- whole KES, 20..2500 (enforced in PHP and by CHECK)
  stock INT UNSIGNED NOT NULL DEFAULT 100,
  is_available TINYINT(1) NOT NULL DEFAULT 1,
  color VARCHAR(12) NOT NULL DEFAULT 'mint',
  icon VARCHAR(30) NOT NULL DEFAULT 'package',
  created_at DATETIME NOT NULL,
  CONSTRAINT chk_price CHECK (unit_price BETWEEN 20 AND 2500)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE orders (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  ref_code VARCHAR(30) NOT NULL UNIQUE,
  customer_name VARCHAR(120) NOT NULL,
  phone VARCHAR(20) NOT NULL,
  email VARCHAR(160) NULL,
  delivery_location VARCHAR(255) NULL,
  notes VARCHAR(255) NULL,
  total_amount INT UNSIGNED NOT NULL,
  amount_paid INT UNSIGNED NOT NULL DEFAULT 0,
  status ENUM('pending','partially_paid','paid','processing','delivered','cancelled') NOT NULL DEFAULT 'pending',
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  KEY idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE order_items (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  order_id INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NULL,
  product_name VARCHAR(120) NOT NULL,
  quantity INT UNSIGNED NOT NULL,
  unit_price INT UNSIGNED NOT NULL,
  CONSTRAINT fk_item_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  CONSTRAINT fk_item_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE payments (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  public_ref VARCHAR(40) NOT NULL UNIQUE,
  order_id INT UNSIGNED NULL,
  payer_name VARCHAR(120) NULL,
  phone VARCHAR(20) NOT NULL,
  amount INT UNSIGNED NOT NULL,
  account_ref VARCHAR(30) NOT NULL,
  description VARCHAR(80) NOT NULL,
  status ENUM('pending','success','failed','cancelled','timeout') NOT NULL DEFAULT 'pending',
  mode VARCHAR(12) NOT NULL DEFAULT 'simulation',
  merchant_request_id VARCHAR(60) NULL,
  checkout_request_id VARCHAR(80) NULL,
  mpesa_receipt VARCHAR(30) NULL,
  result_code INT NULL,
  result_desc VARCHAR(255) NULL,
  initiated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  completed_at DATETIME NULL,
  KEY idx_status (status),
  KEY idx_checkout (checkout_request_id),
  CONSTRAINT fk_pay_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE SET NULL,
  CONSTRAINT fk_pay_user FOREIGN KEY (initiated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE education_topics (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(140) NOT NULL,
  category VARCHAR(40) NOT NULL,
  icon VARCHAR(30) NOT NULL DEFAULT 'recycle',
  summary VARCHAR(255) NOT NULL,
  content TEXT NOT NULL,                 -- one tip per line
  is_hazard TINYINT(1) NOT NULL DEFAULT 0,
  is_published TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 100,
  updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE login_attempts (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(160) NOT NULL,
  ip VARCHAR(45) NOT NULL,
  created_at DATETIME NOT NULL,
  KEY idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

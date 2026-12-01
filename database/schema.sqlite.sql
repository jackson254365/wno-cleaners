-- SQLite twin of schema.mysql.sql - for quick local testing only (php database/install.php --sqlite)
PRAGMA foreign_keys = OFF;
DROP TABLE IF EXISTS login_attempts; DROP TABLE IF EXISTS payments; DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders; DROP TABLE IF EXISTS waste_reports; DROP TABLE IF EXISTS service_requests;
DROP TABLE IF EXISTS education_topics; DROP TABLE IF EXISTS products; DROP TABLE IF EXISTS locations; DROP TABLE IF EXISTS users;
PRAGMA foreign_keys = ON;

CREATE TABLE users (id INTEGER PRIMARY KEY AUTOINCREMENT, full_name TEXT NOT NULL, email TEXT NOT NULL UNIQUE, phone TEXT, password_hash TEXT NOT NULL,
  role TEXT NOT NULL DEFAULT 'staff' CHECK (role IN ('admin','staff')), is_active INTEGER NOT NULL DEFAULT 1, must_change_password INTEGER NOT NULL DEFAULT 0, last_login_at TEXT, created_at TEXT NOT NULL);
CREATE TABLE locations (id INTEGER PRIMARY KEY AUTOINCREMENT, county TEXT NOT NULL, sub_county TEXT NOT NULL, location TEXT NOT NULL, ward TEXT NOT NULL, is_active INTEGER NOT NULL DEFAULT 1, UNIQUE (county, sub_county, location, ward));
CREATE TABLE service_requests (id INTEGER PRIMARY KEY AUTOINCREMENT, ref_code TEXT NOT NULL UNIQUE,
  request_type TEXT NOT NULL CHECK (request_type IN ('pickup','water_filtration','product_enquiry')), full_name TEXT NOT NULL, phone TEXT NOT NULL, email TEXT,
  county TEXT NOT NULL, sub_county TEXT NOT NULL, location TEXT NOT NULL, ward TEXT NOT NULL, specifics TEXT NOT NULL, waste_type TEXT, preferred_date TEXT, details TEXT,
  status TEXT NOT NULL DEFAULT 'new' CHECK (status IN ('new','scheduled','in_progress','completed','cancelled')),
  assigned_to INTEGER REFERENCES users(id) ON DELETE SET NULL, admin_notes TEXT, created_at TEXT NOT NULL, updated_at TEXT NOT NULL);
CREATE TABLE waste_reports (id INTEGER PRIMARY KEY AUTOINCREMENT, ref_code TEXT NOT NULL UNIQUE, full_name TEXT NOT NULL, phone TEXT NOT NULL, email TEXT,
  county TEXT NOT NULL, sub_county TEXT NOT NULL, location TEXT NOT NULL, ward TEXT NOT NULL, specifics TEXT NOT NULL, issue_type TEXT NOT NULL, description TEXT NOT NULL,
  status TEXT NOT NULL DEFAULT 'new' CHECK (status IN ('new','investigating','resolved','dismissed')),
  assigned_to INTEGER REFERENCES users(id) ON DELETE SET NULL, admin_notes TEXT, created_at TEXT NOT NULL, updated_at TEXT NOT NULL);
CREATE TABLE products (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL, category TEXT NOT NULL, purpose TEXT NOT NULL, description TEXT NOT NULL,
  unit_price INTEGER NOT NULL CHECK (unit_price BETWEEN 20 AND 2500), stock INTEGER NOT NULL DEFAULT 100, is_available INTEGER NOT NULL DEFAULT 1,
  color TEXT NOT NULL DEFAULT 'mint', icon TEXT NOT NULL DEFAULT 'package', created_at TEXT NOT NULL);
CREATE TABLE orders (id INTEGER PRIMARY KEY AUTOINCREMENT, ref_code TEXT NOT NULL UNIQUE, customer_name TEXT NOT NULL, phone TEXT NOT NULL, email TEXT,
  delivery_location TEXT, notes TEXT, total_amount INTEGER NOT NULL, amount_paid INTEGER NOT NULL DEFAULT 0,
  status TEXT NOT NULL DEFAULT 'pending' CHECK (status IN ('pending','partially_paid','paid','processing','delivered','cancelled')), created_at TEXT NOT NULL, updated_at TEXT NOT NULL);
CREATE TABLE order_items (id INTEGER PRIMARY KEY AUTOINCREMENT, order_id INTEGER NOT NULL REFERENCES orders(id) ON DELETE CASCADE,
  product_id INTEGER REFERENCES products(id) ON DELETE SET NULL, product_name TEXT NOT NULL, quantity INTEGER NOT NULL, unit_price INTEGER NOT NULL);
CREATE TABLE payments (id INTEGER PRIMARY KEY AUTOINCREMENT, public_ref TEXT NOT NULL UNIQUE, order_id INTEGER REFERENCES orders(id) ON DELETE SET NULL,
  payer_name TEXT, phone TEXT NOT NULL, amount INTEGER NOT NULL, account_ref TEXT NOT NULL, description TEXT NOT NULL,
  status TEXT NOT NULL DEFAULT 'pending' CHECK (status IN ('pending','success','failed','cancelled','timeout')), mode TEXT NOT NULL DEFAULT 'simulation',
  merchant_request_id TEXT, checkout_request_id TEXT, mpesa_receipt TEXT, result_code INTEGER, result_desc TEXT,
  initiated_by INTEGER REFERENCES users(id) ON DELETE SET NULL, created_at TEXT NOT NULL, updated_at TEXT NOT NULL, completed_at TEXT);
CREATE TABLE education_topics (id INTEGER PRIMARY KEY AUTOINCREMENT, title TEXT NOT NULL, category TEXT NOT NULL, icon TEXT NOT NULL DEFAULT 'recycle',
  summary TEXT NOT NULL, content TEXT NOT NULL, is_hazard INTEGER NOT NULL DEFAULT 0, is_published INTEGER NOT NULL DEFAULT 1, sort_order INTEGER NOT NULL DEFAULT 100, updated_at TEXT NOT NULL);
CREATE TABLE login_attempts (id INTEGER PRIMARY KEY AUTOINCREMENT, email TEXT NOT NULL, ip TEXT NOT NULL, created_at TEXT NOT NULL);

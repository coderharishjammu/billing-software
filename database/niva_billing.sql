CREATE DATABASE IF NOT EXISTS niva_billing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE niva_billing;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS invoice_items;
DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS purchase_items;
DROP TABLE IF EXISTS purchases;
DROP TABLE IF EXISTS expenses;
DROP TABLE IF EXISTS activity_logs;
DROP TABLE IF EXISTS invoices;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS suppliers;
DROP TABLE IF EXISTS customers;
DROP TABLE IF EXISTS settings;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(160) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin') NOT NULL DEFAULT 'admin',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE settings (
  id INT AUTO_INCREMENT PRIMARY KEY,
  company_name VARCHAR(180) NOT NULL,
  gst_number VARCHAR(30) NOT NULL,
  address TEXT NOT NULL,
  phone VARCHAR(30) NOT NULL,
  email VARCHAR(160) NOT NULL,
  state VARCHAR(80) NOT NULL DEFAULT 'Maharashtra',
  logo VARCHAR(255) DEFAULT NULL,
  terms TEXT,
  bank_details TEXT,
  upi_id VARCHAR(120) DEFAULT NULL,
  monthly_target DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE customers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(180) NOT NULL,
  gst_number VARCHAR(30) DEFAULT NULL,
  phone VARCHAR(30) DEFAULT NULL,
  email VARCHAR(160) DEFAULT NULL,
  address TEXT,
  state VARCHAR(80) NOT NULL DEFAULT 'Maharashtra',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE products (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(180) NOT NULL,
  hsn_code VARCHAR(30) NOT NULL,
  gst_percent DECIMAL(5,2) NOT NULL DEFAULT 18.00,
  price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  cost_price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  stock_qty INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE suppliers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(180) NOT NULL,
  gst_number VARCHAR(30) DEFAULT NULL,
  phone VARCHAR(30) DEFAULT NULL,
  email VARCHAR(160) DEFAULT NULL,
  address TEXT,
  state VARCHAR(80) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE invoices (
  id INT AUTO_INCREMENT PRIMARY KEY,
  invoice_no VARCHAR(40) NOT NULL UNIQUE,
  customer_id INT NOT NULL,
  invoice_date DATE NOT NULL,
  template VARCHAR(40) NOT NULL DEFAULT 'corporate-blue',
  subtotal DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  cgst DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  sgst DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  igst DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  round_off DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  grand_total DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  profit DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  paid_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  due_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  payment_status ENUM('unpaid','partial','paid') NOT NULL DEFAULT 'unpaid',
  notes TEXT,
  terms TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_invoice_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE purchases (
  id INT AUTO_INCREMENT PRIMARY KEY,
  supplier_id INT NOT NULL,
  bill_no VARCHAR(80) NOT NULL,
  purchase_date DATE NOT NULL,
  subtotal DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  gst_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  grand_total DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  notes TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_purchase_supplier FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE purchase_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  purchase_id INT NOT NULL,
  product_id INT NOT NULL,
  qty DECIMAL(10,2) NOT NULL,
  rate DECIMAL(12,2) NOT NULL,
  gst_percent DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  taxable DECIMAL(12,2) NOT NULL,
  gst_amount DECIMAL(12,2) NOT NULL,
  total DECIMAL(12,2) NOT NULL,
  CONSTRAINT fk_purchase_item_purchase FOREIGN KEY (purchase_id) REFERENCES purchases(id) ON DELETE CASCADE,
  CONSTRAINT fk_purchase_item_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE expenses (
  id INT AUTO_INCREMENT PRIMARY KEY,
  expense_date DATE NOT NULL,
  category VARCHAR(80) NOT NULL,
  title VARCHAR(180) NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  payment_mode VARCHAR(40) DEFAULT NULL,
  notes TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE payments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  invoice_id INT NOT NULL,
  customer_id INT NOT NULL,
  payment_date DATE NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  payment_mode VARCHAR(40) NOT NULL,
  reference_no VARCHAR(120) DEFAULT NULL,
  notes TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_payment_invoice FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE CASCADE,
  CONSTRAINT fk_payment_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE activity_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT DEFAULT NULL,
  action VARCHAR(80) NOT NULL,
  entity VARCHAR(80) NOT NULL,
  entity_id INT DEFAULT NULL,
  details TEXT,
  ip_address VARCHAR(80) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_log_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE invoice_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  invoice_id INT NOT NULL,
  product_id INT NOT NULL,
  product_name VARCHAR(180) NOT NULL,
  hsn_code VARCHAR(30) NOT NULL,
  qty DECIMAL(10,2) NOT NULL,
  rate DECIMAL(12,2) NOT NULL,
  gst_percent DECIMAL(5,2) NOT NULL,
  taxable DECIMAL(12,2) NOT NULL,
  cgst DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  sgst DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  igst DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  total DECIMAL(12,2) NOT NULL,
  CONSTRAINT fk_item_invoice FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE CASCADE,
  CONSTRAINT fk_item_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

INSERT INTO users (name, email, password) VALUES
('Admin', 'admin@niva.local', '$2y$10$i7mlIj4hNNp3gGp4r/NrleLWoyD3kg0F3yETYbG8tqicyA1TiEmPq');
-- Default password: admin123

INSERT INTO settings (company_name, gst_number, address, phone, email, state, terms, bank_details, upi_id, monthly_target) VALUES
('NIVA ENTERPRISES', '27ABCDE1234F1Z5', 'Shop No. 12, Main Market Road, Mumbai, Maharashtra - 400001', '+91 98765 43210', 'billing@nivaenterprises.in', 'Maharashtra', 'Goods once sold will not be taken back. Payment due within 15 days. Subject to local jurisdiction.', 'Bank: HDFC Bank\nA/C: NIVA ENTERPRISES\nA/C No: 123456789012\nIFSC: HDFC0000123', 'nivaenterprises@upi', 250000.00);

INSERT INTO customers (name, gst_number, phone, email, address, state) VALUES
('Aarav Traders', '27AARFA1234A1Z1', '+91 90000 11111', 'accounts@aaravtraders.in', 'Andheri East, Mumbai', 'Maharashtra'),
('Kaveri Retail', '29KAVPK9876B1Z8', '+91 90000 22222', 'purchase@kaveriretail.in', 'MG Road, Bengaluru', 'Karnataka');

INSERT INTO products (name, hsn_code, gst_percent, price, cost_price, stock_qty) VALUES
('Premium Office Chair', '9401', 18.00, 6500.00, 4800.00, 25),
('LED Desk Lamp', '9405', 18.00, 1450.00, 980.00, 60),
('Printer Paper A4 Box', '4802', 12.00, 1850.00, 1350.00, 40),
('Steel Filing Cabinet', '9403', 18.00, 8500.00, 6200.00, 12);

INSERT INTO suppliers (name, gst_number, phone, email, address, state) VALUES
('Metro Office Supply', '27METRO1234A1Z2', '+91 91111 22222', 'sales@metrosupply.in', 'Dadar, Mumbai', 'Maharashtra');

INSERT INTO expenses (expense_date, category, title, amount, payment_mode, notes) VALUES
(CURDATE(), 'Rent', 'Office rent', 25000.00, 'Bank Transfer', 'Sample expense');

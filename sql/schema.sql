-- =============================================================================
-- VOCMS - Vendor Order & Compliance Management System
-- Database Schema (MySQL 8.x, InnoDB)
-- =============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- -----------------------------------------------------------------------------
-- Create database
-- -----------------------------------------------------------------------------
CREATE DATABASE IF NOT EXISTS vocms
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE vocms;

-- -----------------------------------------------------------------------------
-- MASTER TABLES
-- -----------------------------------------------------------------------------

-- Regions: geographic/business regions for vendors and customers
CREATE TABLE regions (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(100) NOT NULL,
  code VARCHAR(20) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_regions_code (code)
) ENGINE=InnoDB;

-- Vendors: suppliers who fulfill orders
CREATE TABLE vendors (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(200) NOT NULL,
  code VARCHAR(50) NOT NULL,
  email VARCHAR(255) NOT NULL,
  region_id INT UNSIGNED NOT NULL,
  status ENUM('active', 'inactive', 'pending') DEFAULT 'pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_vendors_code (code),
  KEY idx_vendors_region (region_id),
  KEY idx_vendors_status (status),
  CONSTRAINT fk_vendors_region FOREIGN KEY (region_id) REFERENCES regions (id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Customers: buyers who place orders
CREATE TABLE customers (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(200) NOT NULL,
  code VARCHAR(50) NOT NULL,
  email VARCHAR(255) NOT NULL,
  region_id INT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_customers_code (code),
  KEY idx_customers_region (region_id),
  CONSTRAINT fk_customers_region FOREIGN KEY (region_id) REFERENCES regions (id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Products: catalog items that can be ordered
CREATE TABLE products (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(200) NOT NULL,
  sku VARCHAR(50) NOT NULL,
  unit_price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  compliance_required TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_products_sku (sku),
  KEY idx_products_compliance (compliance_required)
) ENGINE=InnoDB;

-- Compliance rules: rules that orders/products must satisfy
CREATE TABLE compliance_rules (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(150) NOT NULL,
  rule_type VARCHAR(50) NOT NULL,
  product_id INT UNSIGNED NULL,
  description TEXT,
  required TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_compliance_rules_product (product_id),
  CONSTRAINT fk_compliance_rules_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- -----------------------------------------------------------------------------
-- TRANSACTION TABLES
-- -----------------------------------------------------------------------------

-- Orders: header record for each order (vendor, customer, region)
CREATE TABLE orders (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_number VARCHAR(50) NOT NULL,
  vendor_id INT UNSIGNED NOT NULL,
  customer_id INT UNSIGNED NOT NULL,
  region_id INT UNSIGNED NOT NULL,
  order_date DATE NOT NULL,
  status ENUM('draft', 'submitted', 'approved', 'rejected', 'paid', 'closed') DEFAULT 'draft',
  total_amount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_orders_number (order_number),
  KEY idx_orders_vendor (vendor_id),
  KEY idx_orders_customer (customer_id),
  KEY idx_orders_region (region_id),
  KEY idx_orders_date (order_date),
  KEY idx_orders_status (status),
  CONSTRAINT fk_orders_vendor FOREIGN KEY (vendor_id) REFERENCES vendors (id) ON DELETE RESTRICT,
  CONSTRAINT fk_orders_customer FOREIGN KEY (customer_id) REFERENCES customers (id) ON DELETE RESTRICT,
  CONSTRAINT fk_orders_region FOREIGN KEY (region_id) REFERENCES regions (id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Order items: line items for each order
CREATE TABLE order_items (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  quantity INT UNSIGNED NOT NULL DEFAULT 1,
  unit_price DECIMAL(12,2) NOT NULL,
  line_total DECIMAL(14,2) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_order_items_order (order_id),
  KEY idx_order_items_product (product_id),
  CONSTRAINT fk_order_items_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE,
  CONSTRAINT fk_order_items_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Order compliance: per-order compliance rule submissions
CREATE TABLE order_compliance (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id INT UNSIGNED NOT NULL,
  compliance_rule_id INT UNSIGNED NOT NULL,
  status ENUM('pending', 'compliant', 'non_compliant', 'waived') DEFAULT 'pending',
  submitted_at TIMESTAMP NULL,
  notes TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_order_compliance_order_rule (order_id, compliance_rule_id),
  KEY idx_order_compliance_order (order_id),
  KEY idx_order_compliance_rule (compliance_rule_id),
  CONSTRAINT fk_order_compliance_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE,
  CONSTRAINT fk_order_compliance_rule FOREIGN KEY (compliance_rule_id) REFERENCES compliance_rules (id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Order approvals: approval workflow per order
CREATE TABLE order_approvals (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id INT UNSIGNED NOT NULL,
  approver_ref VARCHAR(100) NOT NULL,
  status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
  comments TEXT,
  approved_at TIMESTAMP NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_order_approvals_order (order_id),
  KEY idx_order_approvals_status (status),
  CONSTRAINT fk_order_approvals_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Payments: payment records linked to orders
CREATE TABLE payments (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id INT UNSIGNED NOT NULL,
  amount DECIMAL(14,2) NOT NULL,
  payment_date DATE NOT NULL,
  payment_method VARCHAR(50) NOT NULL,
  reference VARCHAR(100),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_payments_order (order_id),
  KEY idx_payments_date (payment_date),
  CONSTRAINT fk_payments_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- -----------------------------------------------------------------------------
-- AUDIT TABLES
-- -----------------------------------------------------------------------------

-- Event logs: audit trail for approvals, payments, status changes
CREATE TABLE event_logs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  entity_type VARCHAR(50) NOT NULL,
  entity_id INT UNSIGNED NOT NULL,
  action VARCHAR(50) NOT NULL,
  user_ref VARCHAR(100),
  details JSON,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_event_logs_entity (entity_type, entity_id),
  KEY idx_event_logs_created (created_at)
) ENGINE=InnoDB;

SET FOREIGN_KEY_CHECKS = 1;

-- =============================================================================
-- VIEWS (read-only from application)
-- =============================================================================

-- View 1: Vendor order summary - joins vendors, orders, customers, regions, payments
-- Used for vendor dashboard UI
DROP VIEW IF EXISTS v_vendor_order_summary;
CREATE VIEW v_vendor_order_summary AS
SELECT
  v.id AS vendor_id,
  v.name AS vendor_name,
  v.code AS vendor_code,
  v.status AS vendor_status,
  r.name AS region_name,
  o.id AS order_id,
  o.order_number,
  o.order_date,
  o.status AS order_status,
  o.total_amount,
  c.name AS customer_name,
  c.code AS customer_code,
  COALESCE(SUM(p.amount), 0) AS paid_amount,
  (o.total_amount - COALESCE(SUM(p.amount), 0)) AS outstanding_amount
FROM vendors v
INNER JOIN regions r ON r.id = v.region_id
INNER JOIN orders o ON o.vendor_id = v.id
INNER JOIN customers c ON c.id = o.customer_id
LEFT JOIN payments p ON p.order_id = o.id
GROUP BY v.id, v.name, v.code, v.status, r.name, o.id, o.order_number, o.order_date, o.status, o.total_amount, c.name, c.code;

-- View 2: Order compliance status - joins orders, order_items, products, compliance_rules, order_compliance
-- Uses CASE to derive overall compliance status per order
DROP VIEW IF EXISTS v_order_compliance_status;
CREATE VIEW v_order_compliance_status AS
SELECT
  o.id AS order_id,
  o.order_number,
  o.vendor_id,
  o.customer_id,
  o.order_date,
  o.status AS order_status,
  o.total_amount,
  COUNT(DISTINCT oi.id) AS line_count,
  COUNT(DISTINCT oc.id) AS compliance_entries,
  SUM(CASE WHEN oc.status = 'compliant' THEN 1 ELSE 0 END) AS compliant_count,
  SUM(CASE WHEN oc.status = 'non_compliant' THEN 1 ELSE 0 END) AS non_compliant_count,
  SUM(CASE WHEN oc.status = 'pending' THEN 1 ELSE 0 END) AS pending_count,
  SUM(CASE WHEN oc.status = 'waived' THEN 1 ELSE 0 END) AS waived_count,
  CASE
    WHEN SUM(CASE WHEN oc.status = 'non_compliant' THEN 1 ELSE 0 END) > 0 THEN 'non_compliant'
    WHEN SUM(CASE WHEN oc.status = 'pending' THEN 1 ELSE 0 END) > 0 THEN 'pending'
    WHEN SUM(CASE WHEN oc.status IN ('compliant', 'waived') THEN 1 ELSE 0 END) = COUNT(oc.id) AND COUNT(oc.id) > 0 THEN 'compliant'
    WHEN COUNT(oc.id) = 0 THEN 'no_rules'
    ELSE 'unknown'
  END AS overall_compliance_status
FROM orders o
LEFT JOIN order_items oi ON oi.order_id = o.id
LEFT JOIN order_compliance oc ON oc.order_id = o.id
GROUP BY o.id, o.order_number, o.vendor_id, o.customer_id, o.order_date, o.status, o.total_amount;

-- View 3: Vendor revenue analytics - SUM, COUNT, GROUP BY vendor and date
DROP VIEW IF EXISTS v_vendor_revenue_analytics;
CREATE VIEW v_vendor_revenue_analytics AS
SELECT
  v.id AS vendor_id,
  v.name AS vendor_name,
  v.code AS vendor_code,
  DATE(o.order_date) AS order_date,
  COUNT(o.id) AS order_count,
  SUM(o.total_amount) AS total_revenue,
  COALESCE(SUM(p.paid_amount), 0) AS total_paid
FROM vendors v
INNER JOIN orders o ON o.vendor_id = v.id
LEFT JOIN (
  SELECT order_id, SUM(amount) AS paid_amount
  FROM payments
  GROUP BY order_id
) p ON p.order_id = o.id
GROUP BY v.id, v.name, v.code, DATE(o.order_date);

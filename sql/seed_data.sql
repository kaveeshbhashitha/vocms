-- =============================================================================
-- VOCMS - Seed Data (sample data for demo)
-- Run after schema.sql
-- =============================================================================

USE vocms;

-- Regions
INSERT INTO regions (name, code) VALUES
('North America', 'NA'),
('Europe', 'EU'),
('Asia Pacific', 'APAC');

-- Vendors
INSERT INTO vendors (name, code, email, region_id, status) VALUES
('Acme Supplies Inc', 'VND-001', 'vendor@acme.com', 1, 'active'),
('EuroParts GmbH', 'VND-002', 'info@europarts.de', 2, 'active'),
('Pacific Goods Ltd', 'VND-003', 'sales@pacificgoods.com', 3, 'active');

-- Customers
INSERT INTO customers (name, code, email, region_id) VALUES
('Global Retail Corp', 'CUST-001', 'orders@globalretail.com', 1),
('Tech Solutions EU', 'CUST-002', 'procurement@techsolutions.eu', 2),
('MegaMart Asia', 'CUST-003', 'buying@megamart.asia', 3);

-- Products
INSERT INTO products (name, sku, unit_price, compliance_required) VALUES
('Industrial Widget A', 'WGT-A', 29.99, 1),
('Industrial Widget B', 'WGT-B', 45.50, 1),
('Standard Cable 10m', 'CBL-10', 12.00, 0),
('Premium Cable 10m', 'CBL-10P', 24.00, 1),
('Safety Kit Basic', 'SAF-BASIC', 89.00, 1);

-- Compliance rules (some product-specific, some global)
INSERT INTO compliance_rules (name, rule_type, product_id, description, required) VALUES
('Safety Certification', 'certification', NULL, 'Order must have valid safety certification', 1),
('RoHS Compliance', 'environmental', NULL, 'Products must meet RoHS standards', 1),
('Widget A Quality Check', 'quality', 1, 'Widget A must pass quality inspection', 1),
('Widget B Quality Check', 'quality', 2, 'Widget B must pass quality inspection', 1),
('Premium Cable Test', 'testing', 4, 'Premium cable must pass electrical test', 1);

-- Sample orders with items (run after tables exist)
INSERT INTO orders (order_number, vendor_id, customer_id, region_id, order_date, status, total_amount) VALUES
('ORD-2024-001', 1, 1, 1, '2024-01-15', 'submitted', 0),
('ORD-2024-002', 2, 2, 2, '2024-01-20', 'approved', 0),
('ORD-2024-003', 1, 3, 1, '2024-02-01', 'draft', 0);

-- Update order totals after items (we set in application; here we seed items and recalc)
INSERT INTO order_items (order_id, product_id, quantity, unit_price, line_total) VALUES
(1, 1, 10, 29.99, 299.90),
(1, 3, 5, 12.00, 60.00),
(2, 2, 20, 45.50, 910.00),
(2, 4, 10, 24.00, 240.00),
(3, 1, 5, 29.99, 149.95);

UPDATE orders SET total_amount = (SELECT SUM(line_total) FROM order_items WHERE order_id = 1) WHERE id = 1;
UPDATE orders SET total_amount = (SELECT SUM(line_total) FROM order_items WHERE order_id = 2) WHERE id = 2;
UPDATE orders SET total_amount = (SELECT SUM(line_total) FROM order_items WHERE order_id = 3) WHERE id = 3;

-- Order compliance (sample)
INSERT INTO order_compliance (order_id, compliance_rule_id, status, submitted_at, notes) VALUES
(1, 1, 'compliant', NOW(), 'Cert on file'),
(1, 2, 'compliant', NOW(), 'RoHS declaration attached'),
(1, 3, 'compliant', NOW(), 'QC passed'),
(2, 1, 'compliant', NOW(), NULL),
(2, 2, 'pending', NULL, NULL);

-- Order approvals
INSERT INTO order_approvals (order_id, approver_ref, status, comments, approved_at) VALUES
(1, 'approver@company.com', 'pending', NULL, NULL),
(2, 'approver@company.com', 'approved', 'Verified compliance', NOW()),
(3, 'approver@company.com', 'pending', NULL, NULL);

-- Payments
INSERT INTO payments (order_id, amount, payment_date, payment_method, reference) VALUES
(2, 500.00, '2024-02-10', 'bank_transfer', 'PAY-REF-001'),
(2, 650.00, '2024-02-15', 'bank_transfer', 'PAY-REF-002');

-- Event log samples
INSERT INTO event_logs (entity_type, entity_id, action, user_ref, details) VALUES
('order', 2, 'approval_approved', 'approver@company.com', '{"comments": "Verified compliance"}'),
('order', 2, 'payment_recorded', 'finance@company.com', '{"amount": 500, "reference": "PAY-REF-001"}');

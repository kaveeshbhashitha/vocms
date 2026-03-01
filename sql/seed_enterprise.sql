-- =============================================================================
-- VOCMS Enterprise - Seed: roles, permissions, approval stages, default users, API token
-- Run after migrations 001 and 002. Use INSERT IGNORE to allow re-run.
-- =============================================================================

USE vocms;

-- Roles (fixed set for RBAC)
INSERT IGNORE INTO roles (id, code, name, description) VALUES
(1, 'ADMIN', 'Administrator', 'Full system access'),
(2, 'VENDOR', 'Vendor', 'Access only to own vendor data'),
(3, 'COMPLIANCE_OFFICER', 'Compliance Officer', 'Compliance review and approval'),
(4, 'FINANCE', 'Finance', 'Finance review and payments'),
(5, 'AUDITOR', 'Auditor', 'Read-only access to views and audit');

-- Permissions (granular actions)
INSERT IGNORE INTO permissions (id, code, name, module) VALUES
(1, 'view_dashboard', 'View Dashboard', 'dashboard'),
(2, 'view_orders', 'View Orders', 'orders'),
(3, 'create_order', 'Create Order', 'orders'),
(4, 'view_vendors', 'View Vendors', 'vendors'),
(5, 'register_vendor', 'Register Vendor', 'vendors'),
(6, 'manage_compliance', 'Manage Compliance', 'compliance'),
(7, 'approve_order', 'Approve Order', 'approvals'),
(8, 'record_payment', 'Record Payment', 'payments'),
(9, 'view_audit', 'View Audit Trail', 'audit'),
(10, 'view_analytics', 'View Analytics', 'analytics'),
(11, 'bulk_operations', 'Bulk Operations', 'bulk'),
(12, 'manage_users', 'Manage Users', 'admin');

-- role_permissions: ADMIN = all; VENDOR = view own, create order; etc.
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT 1, id FROM permissions;
INSERT IGNORE INTO role_permissions (role_id, permission_id) VALUES
(2, 1), (2, 2), (2, 3), (2, 4);
INSERT IGNORE INTO role_permissions (role_id, permission_id) VALUES
(3, 1), (3, 2), (3, 6), (3, 7), (3, 9), (3, 10);
INSERT IGNORE INTO role_permissions (role_id, permission_id) VALUES
(4, 1), (4, 2), (4, 7), (4, 8), (4, 9), (4, 10);
INSERT IGNORE INTO role_permissions (role_id, permission_id) VALUES
(5, 1), (5, 9), (5, 10);

-- Approval stages (multi-stage workflow)
INSERT IGNORE INTO approval_stages (id, name, stage_order, role_code, sla_hours, is_active) VALUES
(1, 'Order Created', 1, 'VENDOR', NULL, 1),
(2, 'Compliance Review', 2, 'COMPLIANCE_OFFICER', 24, 1),
(3, 'Finance Review', 3, 'FINANCE', 24, 1),
(4, 'Manager Approval', 4, 'ADMIN', 48, 1),
(5, 'Final Approval', 5, 'ADMIN', NULL, 1);

-- Default admin user (password: password - change in production)
INSERT IGNORE INTO users (id, username, email, password_hash, vendor_id, is_active) VALUES
(1, 'admin', 'admin@vocms.demo', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', NULL, 1);
INSERT IGNORE INTO user_roles (user_id, role_id) VALUES (1, 1);

-- Vendor user (vendor_id=1, password: vendor1)
INSERT IGNORE INTO users (id, username, email, password_hash, vendor_id, is_active) VALUES
(2, 'vendor1', 'vendor1@acme.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1, 1);
INSERT IGNORE INTO user_roles (user_id, role_id) VALUES (2, 2);

-- Auditor (read-only)
INSERT IGNORE INTO users (id, username, email, password_hash, vendor_id, is_active) VALUES
(3, 'auditor', 'auditor@vocms.demo', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', NULL, 1);
INSERT IGNORE INTO user_roles (user_id, role_id) VALUES (3, 5);

-- API token for external integration (token value: vocms_demo_token_xyz - store hash in DB)
-- SHA-256 of 'vocms_demo_token_xyz'
INSERT IGNORE INTO api_tokens (id, token_hash, name, scopes, is_active) VALUES
(1, SHA2('vocms_demo_token_xyz', 256), 'Demo Integration', 'orders_export,compliance_status', 1);

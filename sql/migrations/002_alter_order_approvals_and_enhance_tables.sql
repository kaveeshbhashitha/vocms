-- =============================================================================
-- VOCMS Enterprise - Migration 002: Alter order_approvals, event_logs, compliance_rules, order_versions
-- Run once after 001. If column/table already exists, skip the failing statement.
-- =============================================================================

USE vocms;

SET FOREIGN_KEY_CHECKS = 0;

-- order_approvals: link to approval_stages (nullable for backward compatibility)
ALTER TABLE order_approvals ADD COLUMN approval_stage_id INT UNSIGNED NULL AFTER order_id;
ALTER TABLE order_approvals ADD KEY idx_oa_stage (approval_stage_id);
ALTER TABLE order_approvals ADD CONSTRAINT fk_order_approvals_stage FOREIGN KEY (approval_stage_id) REFERENCES approval_stages (id) ON DELETE SET NULL;

-- event_logs: enterprise audit fields (user_id, old_value, new_value, ip_address)
ALTER TABLE event_logs ADD COLUMN user_id INT UNSIGNED NULL AFTER entity_id;
ALTER TABLE event_logs ADD COLUMN old_value JSON NULL AFTER details;
ALTER TABLE event_logs ADD COLUMN new_value JSON NULL AFTER old_value;
ALTER TABLE event_logs ADD COLUMN ip_address VARCHAR(45) NULL AFTER new_value;
ALTER TABLE event_logs ADD KEY idx_event_logs_user (user_id);

-- compliance_rules: dynamic rule engine (rule_expression, severity, auto_block)
ALTER TABLE compliance_rules ADD COLUMN rule_expression VARCHAR(500) NULL AFTER description;
ALTER TABLE compliance_rules ADD COLUMN severity ENUM('LOW','MEDIUM','HIGH') NOT NULL DEFAULT 'MEDIUM' AFTER rule_expression;
ALTER TABLE compliance_rules ADD COLUMN auto_block TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1=block order on HIGH violation' AFTER severity;

-- order_versions: snapshot on every order update for traceability
CREATE TABLE IF NOT EXISTS order_versions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id INT UNSIGNED NOT NULL,
  version_number INT UNSIGNED NOT NULL,
  snapshot_data JSON NOT NULL COMMENT 'Order + items snapshot at this version',
  changed_by_user_id INT UNSIGNED NULL,
  change_reason VARCHAR(255) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_order_versions_order_version (order_id, version_number),
  KEY idx_order_versions_order (order_id),
  KEY idx_order_versions_created (created_at),
  CONSTRAINT fk_order_versions_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE
) ENGINE=InnoDB;

SET FOREIGN_KEY_CHECKS = 1;

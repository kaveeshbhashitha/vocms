# Vendor Order & Compliance Management System (VOCMS)

A complete demo system built with **PHP 8.x**, **MySQL 8.x**, and **Bootstrap 5** to demonstrate database-driven enterprise workflows, complex table dependencies, and view-based dashboards.

---

## Tech Stack

| Layer    | Technology |
|----------|------------|
| Backend  | PHP 8.x, plain PHP (no frameworks), PDO, MVC-like structure |
| Database | MySQL 8.x, InnoDB, phpMyAdmin compatible |
| Frontend | HTML5, Bootstrap 5 (CDN), server-rendered PHP, minimal JS |

---

## Project Structure

```
vocms/
├── config/
│   └── database.php          # PDO connection (localhost, vocms, root, empty password)
├── controllers/              # Request handling and view rendering
├── services/                 # Business logic, transactions, event logging
├── models/                   # Entity models (Vendor, Order, etc.)
├── views/
│   ├── vendors/             # Vendor registration
│   ├── orders/               # Order creation (multi-row items)
│   ├── compliance/           # Compliance input form
│   ├── approvals/            # Approval screen
│   ├── dashboard/            # Dashboard (view-based)
│   └── layout.php            # Bootstrap layout and nav
├── public/
│   ├── index.php             # Front controller (single entry point)
│   └── assets/
├── sql/
│   ├── schema.sql            # Tables, indexes, FKs, views
│   └── seed_data.sql         # Sample data
└── README.md
```

---

## Setup

### 1. Web root

Point your web server document root to the **`public`** folder so that the only entry point is `public/index.php`. For XAMPP:

- Copy or symlink the project so that `http://localhost/vocms/public/` serves the app, or
- Use a virtual host with `DocumentRoot` set to `.../vocms/public`.

If you cannot change the document root, you can run from project root by using `vocms/public/index.php` as the URL (e.g. `http://localhost/vocms/public/index.php`).

### 2. Database initialization (phpMyAdmin)

1. Open phpMyAdmin and ensure MySQL 8.x is running.
2. Create a new database or leave it for the schema script:
   - **Database name:** `vocms`
   - **User:** `root`
   - **Password:** (empty)
3. **Import schema:**  
   - In phpMyAdmin, select the `vocms` database (or create it).  
   - Go to **Import**, choose `sql/schema.sql`, and run it.  
   - This creates all tables, indexes, foreign keys, and the three views.
4. **Import seed data:**  
   - Import `sql/seed_data.sql` into the same database to load sample regions, vendors, customers, products, compliance rules, orders, and related data.

### 3. Configuration

Database credentials are read from **`.env`** when present (copy `.env.example` to `.env`). If no `.env` exists, `config/database.php` falls back to:

- **Host:** `localhost`
- **Database:** `vocms`
- **Username:** `root`
- **Password:** `""` (empty)

Set `ENABLE_RBAC=1` in `.env` to enable login and role-based access. Leave unset or `0` to keep the original open access (demo mode).

---

## Database Design

### Master tables

- **regions** – Geographic/business regions
- **vendors** – Suppliers (linked to region)
- **customers** – Buyers (linked to region)
- **products** – Catalog (SKU, unit price, compliance flag)
- **compliance_rules** – Rules that orders/products must satisfy (optional link to product)

### Transaction tables

- **orders** – Order header (vendor, customer, region, date, status, total)
- **order_items** – Line items (product, quantity, unit price, line total)
- **order_compliance** – Per-order compliance submissions (rule, status, notes)
- **order_approvals** – Approval workflow (pending / approved / rejected)
- **payments** – Payments against orders

### Audit

- **event_logs** – Audit trail (entity type/id, action, user_ref, details JSON)

All tables use **InnoDB**, **primary keys**, **foreign keys**, and **indexes** suitable for joins and filters.

---

## MySQL views (read-only from app)

The dashboard and reporting logic use **only** these views (no direct reads from base tables for dashboard data):

1. **v_vendor_order_summary**  
   Joins vendors, orders, customers, regions, and payments. Used for the vendor/order summary table (totals, paid amount, outstanding).

2. **v_order_compliance_status**  
   Joins orders, order_items, products, compliance_rules, and order_compliance. Uses `CASE` to compute an overall compliance status per order (e.g. compliant / non_compliant / pending / no_rules).

3. **v_vendor_revenue_analytics**  
   Aggregates by vendor and date: `SUM`, `COUNT`, `GROUP BY` for order count, total revenue, and total paid.

The application treats these views as read-only; all writes go to the base tables.

---

## How transactions work

### Order creation (single transaction)

Creating an order is done in **one PDO transaction** in `OrderService::createOrder()`:

1. **Begin transaction** – `$this->db->beginTransaction()`
2. Insert **orders** (one row).
3. Insert **order_items** (one or more rows); total is computed and the order’s `total_amount` is updated.
4. Insert **order_compliance** rows for each selected compliance rule (status `pending`).
5. Insert **order_approvals** (one row, status `pending`).
6. **Commit** – `$this->db->commit()`.  
   On any exception, **rollback** – `$this->db->rollBack()` – so orders, items, compliance, and approvals stay consistent.

### Approval and payment (with audit)

- **Approval:** When an order is approved or rejected, `ApprovalService::setApprovalStatus()` updates `order_approvals` and `orders.status`, then writes an entry to **event_logs** (entity_type `order`, action e.g. `approval_approved` / `approval_rejected`).
- **Payment:** When a payment is recorded, `PaymentService::recordPayment()` inserts into **payments** and writes an entry to **event_logs** (e.g. `payment_recorded` with amount, date, reference). If the order is fully paid, order status can be updated to `paid`.

---

## Application features and flows

| Feature            | Description |
|--------------------|-------------|
| **Vendor registration** | Form to add vendors (name, code, email, region). Stored in `vendors`. |
| **Order creation** | Form: vendor, customer, region, date; multiple order lines (product + quantity); optional compliance rules. One transaction creates `orders`, `order_items`, `order_compliance`, and `order_approvals`. |
| **Compliance input** | Select an order; display rules and current status; submit/update compliance status (compliant / non_compliant / waived) and notes. |
| **Approval screen** | List orders pending approval; approve or reject with comments; updates `order_approvals` and `orders`, logs to `event_logs`. |
| **Record payment** | Select order, amount, date, method, reference; insert into `payments` and log to `event_logs`. |
| **Dashboard**      | Reads **only** from the three MySQL views and shows: order summary, compliance status, and revenue analytics. |

---

## How views simplify UI logic

- **Single query per widget:** The dashboard does not join many tables in PHP; it runs one query per view and binds the result to tables.
- **Consistent metrics:** Revenue, paid amounts, and compliance status are defined once in the database (views), so all UIs using these views see the same logic.
- **Easier changes:** Changing aggregation or rules (e.g. compliance status) is done in the view definition; PHP stays simple (fetch view, display).
- **Clear separation:** Writes go to base tables (with transactions and logging); reads for reporting/dashboard go to views.

---

## How this represents an enterprise system

- **Structured data:** Normalized master and transaction tables with foreign keys and indexes.
- **Workflows:** Orders move through draft → submitted → approved/rejected → paid; compliance and approvals are first-class concepts.
- **Audit:** `event_logs` records who did what and when for approvals and payments.
- **Transactions:** Order creation is atomic (order + items + compliance + approval row).
- **Reporting:** Views encapsulate joins and aggregations; the app consumes them read-only for dashboards and summaries.
- **Extensibility:** Controllers, services, and models are separated so new features (e.g. new approval steps or reports) can be added without duplicating SQL or business logic.

---

## Routes (front controller)

All requests go through `public/index.php` with query parameter `page`:

| URL / `page`       | Action              |
|--------------------|---------------------|
| `?page=dashboard`  | Dashboard (views)   |
| `?page=vendor.register` | Vendor registration |
| `?page=order.create`    | Create order        |
| `?page=compliance.form` | Compliance form     |
| `?page=approval.list`   | Approval list       |
| `?page=payment.form`    | Record payment      |
| `?page=analytics.dashboard` | Advanced analytics (views) |
| `?page=audit.trail`    | Audit trail (read-only) |
| `?page=bulk.upload`    | Bulk order CSV upload |
| `?page=login` / `?page=logout` | Auth (when ENABLE_RBAC=1) |

Default when `page` is missing or invalid is the dashboard.

---

## Enterprise features (optional)

After running the base schema and seed, you can apply **incremental migrations** to add enterprise capabilities. Existing behaviour is preserved; new features are additive.

### Migrations (run in order)

1. **`sql/migrations/001_rbac_and_approval_stages.sql`** – Creates RBAC tables (`users`, `roles`, `permissions`, `user_roles`, `role_permissions`), `approval_stages`, and `api_tokens`. Safe to re-run (CREATE IF NOT EXISTS).
2. **`sql/migrations/002_alter_order_approvals_and_enhance_tables.sql`** – Adds `approval_stage_id` to `order_approvals`; extends `event_logs` with `user_id`, `old_value`, `new_value`, `ip_address`; extends `compliance_rules` with `rule_expression`, `severity`, `auto_block`; creates `order_versions`. Run once (ALTER may fail if re-run).
3. **`sql/migrations/003_analytics_views.sql`** – Creates views: `v_order_sla_breaches`, `v_compliance_risk_summary`, `v_vendor_performance`.
4. **`sql/seed_enterprise.sql`** – Seeds roles (ADMIN, VENDOR, COMPLIANCE_OFFICER, FINANCE, AUDITOR), permissions, approval stages, default users, and an API token. Demo logins: **admin** / **password**, **vendor1** / **password**, **auditor** / **password**.

### Security model (RBAC)

- **ADMIN** – Full access.
- **VENDOR** – Access only to own vendor’s data (scoped by `users.vendor_id`).
- **COMPLIANCE_OFFICER** – Compliance and approval actions.
- **FINANCE** – Approvals and payments.
- **AUDITOR** – Read-only; should use only views and audit trail.

Enable RBAC by setting `ENABLE_RBAC=1` in `.env`. Routes and UI then require login; `requirePermission()` in controllers enforces permission checks.

### Multi-stage approval workflow

- **approval_stages** defines the sequence (e.g. Order Created → Compliance Review → Finance Review → Manager Approval → Final Approval).
- Each stage has `role_code` and optional `sla_hours`. SLA breaches appear in the **v_order_sla_breaches** view.
- When an order is created, one `order_approvals` row per stage is inserted. Approving advances the current stage; when all stages are approved, the order status becomes `approved`. Each transition can be logged in `event_logs`.

### Compliance rule engine

- **compliance_rules** can store `rule_expression`, `severity` (LOW/MEDIUM/HIGH), and `auto_block` (1 = block order on HIGH violation).
- **ComplianceRuleEngine** evaluates expressions (e.g. `order_total_gt:1000`, `product_required:1`) against order context. No hard-coded rules; logic is data-driven.

### Audit and traceability

- **event_logs** (optionally extended with `user_id`, `ip_address`, `old_value`, `new_value`) provides an audit trail. **Audit Trail** UI (`?page=audit.trail`) is read-only and filterable by user, date, entity, action.
- **order_versions** stores snapshots on order updates for historical viewing (e.g. by auditors).

### Analytics dashboard

- **Analytics** (`?page=analytics.dashboard`) reads only from views: **v_order_sla_breaches**, **v_compliance_risk_summary**, **v_vendor_performance**. Bootstrap cards and tables; optional Chart.js can be added later.

### Bulk operations

- **Bulk upload** (`?page=bulk.upload`) accepts a CSV (`vendor_code`, `customer_code`, `order_date`, `product_sku`, `quantity`). Orders are created in transactions; partial failures are reported per row.

### REST API (external integration simulation)

- **Token-based** read-only API: `Authorization: Bearer <token>`.
- Endpoints (from `public/api/index.php`):
  - **orders/export** – Returns data from `v_vendor_order_summary`.
  - **compliance/status** – Returns data from `v_order_compliance_status`.
- Demo token value: `vocms_demo_token_xyz` (stored as SHA-256 hash in `api_tokens`). Use e.g. `GET .../api/index.php?path=orders/export` with header `Authorization: Bearer vocms_demo_token_xyz`.

### Demo talking points

- **RBAC:** Show login as admin vs vendor; vendor sees only their orders.
- **Multi-stage approval:** Create an order, then approve stage-by-stage; show SLA breach view when a stage exceeds SLA.
- **Compliance:** Use rules with `rule_expression` and `severity`; show compliance risk summary view.
- **Audit:** Filter audit trail by entity or action; show event_logs for approvals/payments.
- **Bulk:** Upload a small CSV and show created orders and any row-level errors.
- **API:** Call `/api/index.php?path=orders/export` with Bearer token from Postman or curl to simulate ERP integration.

---

## Code quality notes

- **Naming:** Enterprise-style (e.g. `OrderService`, `order_compliance`, `v_vendor_order_summary`).
- **Comments:** In code and SQL for table relationships, view purpose, and transaction boundaries.
- **Prepared statements:** All database access uses PDO prepared statements (no raw string concatenation for SQL).
- **Demo-ready:** Bootstrap UI, clear forms and tables, and seed data so the system can be run and demonstrated immediately after setup.

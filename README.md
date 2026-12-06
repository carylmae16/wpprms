# Web-Based Procurement Plan, Request, and Monitoring System (WPPRMS)

An academic Proof of Concept (POC) built with **Laravel 13 (PHP)**, **Blade**, **Bootstrap 5**, **Vanilla JavaScript**, and a relational database (**SQLite** verified locally; **MySQL 8.0+** configured for planned deployment) that integrates **Version 1 (Procurement Planning, Request, and Monitoring)** and **Version 2 (Inventory, Issuance, and Disposal Management)** into one unified Laravel MVC application.

**Developer:** Caryl Mae T. Setias  
**Program & Section:** BSIS 4-B  
**Department:** College of Computer Studies  
**Institution:** Carlos Hilado Memorial State University (CHMSU)

---

## System Architecture Scope: Version 1, Version 2 & Unified System

WPPRMS is designed as **one single Laravel MVC application** sharing one database, one authentication layer, one 5-role RBAC matrix, and one standardized item catalog across two connected operational versions:

- **Version 1 — Procurement Planning, Request, and Monitoring:** Covers PPMP preparation (with editable Q1–Q4 quarterly schedules), Procurement Unit checking and validation, Approving Authority review, duplicate-free APP consolidation, office-scoped Procurement Requests with remaining quantity and budget controls, BAC milestone monitoring, and Purchase Orders with independent awarded supplier pricing and price variance tracking.
- **Version 2 — Inventory, Issuance, and Disposal Management:** Extends Version 1 directly from issued Purchase Orders into full/partial supplier deliveries, accept-only Inspection and Acceptance Reports (IAR), consumable Stock Cards (`RIS`), serialized Property Registry (`ICS` / `PAR`), dual-accountability issuance (Office + Accountable Employee) with electronic receipt acknowledgment, property transfers (`PTR`) and returns, and authorized property disposal (`IIRUP` / `IIRUSP` / `WMR`).
- **Unified System Integration:** Both versions share the same user accounts, organizational units, employees, standardized catalog (`catalog_items`), transaction records, and `audit_logs`. When a Version 1 Purchase Order is issued and accepted through a Version 2 IAR, accepted equipment is registered in `properties` using the **actual awarded unit price** from the Purchase Order (not the planning estimate) and classified using the configurable COA Circular No. 2022-004 threshold.

---

## Features Implemented

- **Five Primary Roles & Backend RBAC Enforcement:** **System Administrator**, **Requesting Office / End-User**, **Procurement / BAC Personnel** *(sub-permissions configurable per user between Procurement Unit and BAC Secretariat)*, **Supply & Property Custodian**, and **Approving Authority** — backed by 67 granular permission slugs, per-user grant/revoke overrides, active-account middleware (`EnsureUserIsActive`), and **Maker-Checker** controls that block self-approvals and prevent System Administrators from holding transaction approval permissions.
- **Standardized Item Catalog with Pricing Basis & History:** Maintains Consumable (`RIS`), Semi-Expendable (`ICS`), and PPE (`PAR`) items with structured pricing reference types (`Supplier Quotation`, `Market Research`, `Historical Procurement Price`, `PS-DBM Reference Price`, `Other Documented Source`), source name, reference date, private supporting PDF/image uploads (`storage/app/private`) served through authenticated permission-checked routes, `catalog_item_price_histories`, and configurable outdated-reference flagging (`catalog_price_validity_days`). Updating catalog prices never retroactively changes historical PPMP, APP, PR, or PO records.
- **PPMP Preparation, Editable Quarterly Schedules & Draft Editing (Version 1):** Requesting offices prepare and edit draft or returned PPMP line items with editable Q1 (Jan–Mar), Q2 (Apr–Jun), Q3 (Jul–Sep), and Q4 (Oct–Dec) schedules validated live and server-side against annual quantity, protected recorded unit costs, automatic budget recalculation, editable remarks/purpose, and printable PPMP output.
- **Strict PPMP Approval Sequence & Duplicate-Free APP Consolidation (Version 1):** Enforces `Draft → Submitted → Checked/Validated → Approved → Consolidated into APP` in both controllers and views (blocking direct approval from `submitted` and requiring remarks when returning or rejecting). APP consolidation merges only eligible `approved` PPMP items, prevents duplicate inclusion via a unique database constraint (`app_ppmp_links`), preserves office-level allocations and aggregated Q1–Q4 schedules, and provides printable APP output.
- **Remaining Procurement Quantity & Office Budget Control (Version 1):** Tracks **Approved**, **Committed**, **Ordered**, **Delivered**, and **Remaining** quantities per office allocation (`ProcurementAllocationService`), enforces office-level isolation (`403` on cross-office requests), checks office `budget_allocations` balances, avoids double-deduction across PR status transitions, releases reserved balances upon valid cancellation or rejection, and wraps validation/write operations in database transactions (`DB::transaction()` with `lockForUpdate()`).
- **Purchase Orders with Actual Awarded Supplier Pricing & Variance (Version 1):** Requires an official award/supplier-selection reference (`NOA` / `BAC Resolution`), manual winning supplier entry, and independent actual awarded unit prices per item; preserves original PPMP/APP/PR estimated totals; supports partial Purchase Orders; computes favorable/unfavorable price variance automatically; blocks office budget overruns; and routes above-estimate awards through written justification plus Approving Authority exception review.
- **Accept-Only IAR Gate, Stock Cards & Property Registry (Version 2):** Records full and partial supplier deliveries against issued POs; inventory stock balances (`inventory_stocks` / `stock_movements`) and serialized property records (`properties`) are created only upon IAR acceptance, using the PO's **actual awarded unit cost** and configurable COA Circular No. 2022-004 classification (`PAR` ≥ ₱50,000; `ICS` < ₱50,000).
- **Dual Accountability Issuance, Electronic Acknowledgment & Authorized Disposal (Version 2):** Issues `RIS`, `ICS`, and `PAR` documents linked to both organizational unit and accountable employee, records End-User electronic receipt acknowledgments (timestamp + IP), logs `PTR` property transfers in `property_assignments`, and enforces Approving Authority authorization before final disposal execution (`IIRUP` / `IIRUSP` / `WMR`).
- **Master Reference Libraries, Settings & Application-Level Audit Logging:** Manages Organizational Units, Employees, Division Categories, Item Categories, Procurement Modes, Units of Measurement, Office Budget Allocations, PPMP Submission Deadlines, System Settings, and `audit_logs` (which block updates and deletes at the Eloquent model layer via `LogicException`).

---

## Tech Stack (Verified Against Installed Dependencies)

- **PHP Runtime:** PHP `8.5.10` *(verified locally; `composer.json` requires `^8.3`)*
- **Backend Framework:** Laravel Framework `13.43.0` *(`composer.json` requires `^13.17`)*
- **Frontend & Styling:** Laravel Blade Templates, Bootstrap `5.3.3`, Bootstrap Icons `1.11.3`, Vanilla JavaScript
- **Database:**
  - **SQLite** — verified local development database and isolated `:memory:` automated testing database.
  - **MySQL 8.0+ (InnoDB)** — configured in `.env.example` and targeted for planned server deployment; **requires live MySQL deployment testing** once provisioned.
- **Dependency, Testing & Formatting Tools:** Composer `2.10.3`, PHPUnit `12.5.45` *(`^12.5.12`)*, Laravel Pint `1.32.3` *(`^1.27`)*

---

## Prerequisites

- **PHP** `8.3+` with `pdo_sqlite`, `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, and `tokenizer` extensions
- **Composer** `2.x`
- **SQLite 3** *(verified for local setup)* or **MySQL 8.0+** *(for planned staging/production testing)*

---

## Setup Steps

### 1. Install PHP Dependencies

```bash
composer install
```

### 2. Configure Environment Variables

Copy the sanitized template file to `.env` and generate an application encryption key:

```bash
# macOS / Linux
cp .env.example .env

# Windows PowerShell
Copy-Item .env.example .env

# Generate Laravel APP_KEY
php artisan key:generate
```

> **Important:** Never commit `.env` or local `.sqlite` database files to GitHub. Both are excluded in `.gitignore`.

### 3. Configure Database & Run Migrations

- **Local Development (SQLite — Verified):** Set `DB_CONNECTION=sqlite` in `.env` (comment out `DB_HOST` through `DB_PASSWORD`) and create the empty file:
  ```bash
  touch database/database.sqlite
  ```
- **Staging / Deployment Testing (MySQL 8.0+ — Requires Deployment Testing):** Create an empty MySQL database and update `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` in `.env`.

Run all 11 migrations:

```bash
php artisan migrate
```

### 4. Seed the Database (Choose Either Local Demo OR Production Initialization)

#### Option A — Local Academic POC / Demonstration Setup
Run these commands **once** (each seeder uses `updateOrCreate` or existence guards so re-running does not create duplicate rows, and none of the commands below invoke the same seeder twice):

```bash
# Runs RoleAndPermissionSeeder, SystemSettingSeeder, and SampleDataSeeder
php artisan db:seed

# Seeds division categories, procurement modes, UOMs, submission deadline & sample FY 2026 budgets
php artisan db:seed --class=V1ReferenceSeeder

# Seeds sample V1 + V2 workflow transactions (guarded by Ppmp::exists() to prevent duplication)
php artisan db:seed --class=WorkflowSampleSeeder
```

#### Option B — Production / Clean Institutional Initialization (No Demo Users or Sample Transactions)
Do **not** run `php artisan db:seed` in production, because `DatabaseSeeder` invokes `SampleDataSeeder` (which creates local demonstration accounts and sample items). Instead, run only the required initialization seeders individually:

```bash
php artisan db:seed --class=RoleAndPermissionSeeder --force
php artisan db:seed --class=SystemSettingSeeder --force
```

Then create real institutional organizational units, employees, administrator/staff accounts, master references, and item catalog records through secure onboarding or a dedicated institutional seeder.

### 5. Start the Local Development Server

```bash
php artisan serve
```

Open [http://127.0.0.1:8000](http://127.0.0.1:8000) in your browser.

---

## Environment Variables

Configure these in `.env` (never commit `.env` to version control):

| Variable | Required | Default in `.env.example` | Description |
| :--- | :---: | :--- | :--- |
| `APP_NAME` | Yes | `"WPPRMS"` | Application display name |
| `APP_ENV` | Yes | `local` | Environment (`local`, `testing`, or `production`) |
| `APP_KEY` | Yes | *(empty — run `key:generate`)* | Laravel application encryption key |
| `APP_DEBUG` | Yes | `true` | Detailed error traces for local dev; **must be `false` in production** |
| `APP_URL` | Yes | `http://localhost:8000` | Base URL of the application |
| `DB_CONNECTION` | Yes | `mysql` | `sqlite` (verified locally) or `mysql` (planned deployment target) |
| `DB_HOST` | MySQL | `127.0.0.1` | MySQL server hostname |
| `DB_PORT` | MySQL | `3306` | MySQL port |
| `DB_DATABASE` | MySQL | `your_database_name` | Target MySQL database name |
| `DB_USERNAME` | MySQL | `your_database_user` | MySQL database username |
| `DB_PASSWORD` | MySQL | `your_database_password` | MySQL database password |
| `SESSION_DRIVER` | Yes | `database` | Session backend (`database` locally/production; `array` in `phpunit.xml`) |
| `CACHE_STORE` | Yes | `database` | Cache backend (`database` locally/production; `array` in `phpunit.xml`) |
| `FILESYSTEM_DISK` | Yes | `local` | Private file storage disk (`storage/app/private`) |
| `MAIL_MAILER` | Optional | `log` | Mail driver (`log` locally or `smtp` if configured) |
| `BCRYPT_ROUNDS` | Optional | `12` | Password hashing cost factor |

---

## Primary Roles & Local Demonstration Accounts

When seeded locally via `SampleDataSeeder`, WPPRMS provides six demonstration accounts illustrating all five primary roles and per-user permission overrides:

| Primary Role | Local Demo Email | Functional Scope |
| :--- | :--- | :--- |
| **1. System Administrator** | `admin@wpprms.local` | Users, roles, org units, employees, references, budgets, settings & audit logs *(no transaction approvals)* |
| **2. Requesting Office / End-User** | `enduser@wpprms.local` | Accounting Office (`FIN-ACCT`) — PPMP preparation/editing, Q1–Q4 schedules, PRs & receipt acknowledgments |
| **3. Procurement / BAC Personnel** | `procurement@wpprms.local` | Catalog pricing basis, PPMP checking/validation, APP consolidation, BAC milestones & PO issuance |
| **3b. BAC Secretariat Override Demo** | `bac@wpprms.local` | Role 3 user with `ppmp.validate`, `ppmp.return`, and `app.create` revoked via `user_permissions` |
| **4. Supply & Property Custodian** | `custodian@wpprms.local` | PO deliveries, accept-only IARs, stock cards, property registry, issuance, transfers & disposal execution |
| **5. Approving Authority** | `approver@wpprms.local` | Approves validated PPMPs, APPs, PRs, PO price exceptions, IARs & disposals *(Maker-Checker enforced)* |

> **Credential Notice:** Reusable demonstration passwords are intentionally omitted from this README. Local demonstration credentials are configured solely inside `database/seeders/SampleDataSeeder.php` for offline academic testing and must be replaced or excluded in any live environment.

---

## Database Schema Overview

All **52 tables** (45 WPPRMS tables + 7 standard Laravel infrastructure tables) are created by **11 reversible migrations** in `database/migrations/`:

| Module Group | Exact Table Names |
| :--- | :--- |
| **Core Auth, Organization & RBAC (12)** | `users`, `organizational_units`, `employees`, `roles`, `permissions`, `role_permissions`, `user_permissions`, `approval_rules`, `approval_logs`, `documents`, `audit_logs`, `system_settings` |
| **Master References & Catalog (7)** | `item_categories`, `catalog_items`, `catalog_item_price_histories`, `division_categories`, `procurement_modes`, `units_of_measurement`, `budget_allocations` |
| **Version 1 — Procurement Planning, Request & Monitoring (11)** | `ppmps`, `ppmp_items`, `ppmp_reviews`, `apps`, `app_items`, `app_ppmp_links`, `procurement_requests`, `procurement_request_items`, `procurement_status_logs`, `purchase_orders`, `purchase_order_items` |
| **Version 2 — Inventory, Issuance & Disposal (15)** | `deliveries`, `delivery_items`, `inspection_acceptance_reports`, `inventory_stocks`, `stock_movements`, `properties`, `issuance_requests`, `issuance_request_items`, `issuances`, `issuance_items`, `property_assignments`, `receipt_acknowledgments`, `property_returns`, `disposal_requests`, `disposal_items` |
| **Laravel Framework Infrastructure (7)** | `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs` |

---

## Technical Governance Notes (Concurrency & Audit Logging)

- **Allocation & Transaction Integrity:** PR submission/approval, PO issuance, and consumable stock deductions execute inside Laravel `DB::transaction()` blocks with `lockForUpdate()` queries to help serialize competing allocation updates. Actual locking granularity depends on the underlying database engine (database-level write locking in SQLite vs. InnoDB row-level locking once verified on MySQL 8.0+).
- **Audit Log Protection:** The `AuditLog` Eloquent model blocks `updating` and `deleting` events at the application layer by throwing a `LogicException`, protecting audit history through normal application workflows. True database-level immutability in production additionally requires restricted database user privileges (e.g., revoking `UPDATE`/`DELETE` on `audit_logs` at the MySQL level).

---

## Project Structure (Standard Laravel MVC)

```text
wpprms/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Admin/          # Users, Roles, Org Units, Employees, Catalog, References, Budgets, Settings, Audit Logs
│   │   │   ├── Auth/           # LoginController
│   │   │   ├── Procurement/    # PpmpController, AppConsolidationController, ProcurementRequestController, PurchaseOrderController
│   │   │   ├── Property/       # DeliveryIarController, IssuanceController, DisposalController
│   │   │   └── DashboardController.php
│   │   └── Middleware/         # EnsureUserIsActive, CheckPermission
│   ├── Models/                 # 41 Eloquent models across Core, Catalog, V1 Procurement & V2 Property
│   ├── Providers/              # AppServiceProvider (Bootstrap 5 pagination & @canperm Blade directive)
│   └── Services/               # ApprovalService, AuditService, DocumentService, NumberGeneratorService, ProcurementAllocationService
├── bootstrap/                  # Application bootstrap & middleware aliases
├── config/                     # Standard environment-driven Laravel configuration
├── database/
│   ├── factories/              # Model factories
│   ├── migrations/             # 11 reversible migrations (52 tables total)
│   └── seeders/                # Initialization seeders & optional local POC demo seeders
├── docs/                       # Specifications, architecture blueprint, schema.sql & enhancement docs
├── public/                     # Web root entry point (index.php)
├── resources/views/            # Blade layouts, Auth, Dashboard, Admin, Procurement (V1) & Property (V2) views
├── routes/                     # web.php, admin.php, procurement.php, property.php, console.php
├── storage/                    # Private document uploads (storage/app/private), framework caches & logs
├── tests/                      # Automated Unit & Feature regression suites
├── README.md
├── SYSTEM_DOCUMENTATION.md
├── .env.example
├── .gitignore
├── composer.json
└── phpunit.xml
```

---

## Automated Testing

Automated tests run against an **isolated in-memory SQLite database** configured in `phpunit.xml` (`DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`) using `RefreshDatabase`, ensuring the local `database/database.sqlite` file is never modified during test runs:

```bash
php artisan test --testdox
```

**Verified Test Run (PHP 8.5.10 / PHPUnit 12.5.45):** **`OK (50 tests, 431 assertions, 0 failures, 0 errors)`**

| Test Suite | Tests | Verified Scope |
| :--- | :---: | :--- |
| `ExampleTest` (Unit & Feature) | 2 | Guest redirect to login & baseline unit assertion |
| `Phase1FoundationTest` | 10 | 5 primary roles, Admin non-approval guard, configurable Role 3 overrides, Maker-Checker, Eloquent audit log protection, COA Circular 2022-004 recommender |
| `WorkflowModulesTest` | 5 | Authorized V1/V2 module access, PPMP→APP workflow, disposal authorization gate, PAR electronic acknowledgment, reference libraries, budgets, deadline, backup & print views |
| `ProcurementEnhancementsTest` | 25 | Catalog pricing basis/history/private uploads, strict PPMP sequence, mandatory remarks, cumulative remaining quantity (100→40→30→reject 40), PR cancel/reject release, office isolation, budget ceilings, partial PO/delivery tracking, awarded PO variance, exception approval, and V2 Property actual acquisition cost |
| `PpmpQuarterlyScheduleTest` | 8 | Valid Q1–Q4 distribution, single-quarter allocation, mismatched/negative rejection on create/edit/submit, draft & returned item editing, cost recalculation & unit cost protection, RBAC/status locking, Print PPMP & duplicate-free APP quarterly consolidation |

---

## Planned Deployment (Render Free Docker + TiDB Cloud Serverless MySQL — Not Yet Deployed)

Cloud deployment to **Render.com (Free Web Service using Docker)** paired with **TiDB Cloud Serverless (Free MySQL-compatible cloud database)** is prepared via [`Dockerfile`](Dockerfile), [`docker/entrypoint.sh`](docker/entrypoint.sh), and [`.dockerignore`](.dockerignore) and is pending live deployment testing.

1. Push the clean repository to GitHub (excluding `.env`, `vendor/`, `database/*.sqlite`, and local development files).
2. Create a free **TiDB Cloud Serverless** cluster, create a database (e.g., `wpprms`), and note the host, port (`4000`), username, and password.
3. In **Render.com**, click **New → Web Service**, connect your GitHub repository, choose **Runtime: Docker** and the **Free** instance type, and set the following Environment Variables:
   - `APP_NAME=WPPRMS`
   - `APP_ENV=production`
   - `APP_DEBUG=false`
   - `APP_KEY=` *(generate once locally with `php artisan key:generate --show`)*
   - `APP_URL=https://your-service-name.onrender.com`
   - `DB_CONNECTION=mysql`
   - `DB_HOST=<your-tidb-host>`
   - `DB_PORT=4000`
   - `DB_DATABASE=wpprms`
   - `DB_USERNAME=<your-tidb-username>`
   - `DB_PASSWORD=<your-tidb-password>`
   - `MYSQL_ATTR_SSL_CA=/etc/ssl/certs/ca-certificates.crt`
   - `SESSION_DRIVER=database`
   - `CACHE_STORE=database`
   - `SEED_DEMO_DATA=false` *(set to `true` only if you intentionally want academic POC demonstration accounts/records seeded on first boot)*
4. Deploy — `docker/entrypoint.sh` automatically binds Apache to Render's `$PORT`, runs `php artisan migrate --force`, seeds required roles/settings (`RoleAndPermissionSeeder`, `SystemSettingSeeder`), caches config/routes/views, and starts Apache.
5. Verify login, end-to-end V1 → V2 workflows, and HTTPS form submissions live on MySQL/TiDB. *(Note: On Render's free tier, local container disk files such as uploaded PDFs reset on container restart/redeploy, while all database records in TiDB Cloud remain persistent.)*

---

## Regulatory References & Academic POC Notice

WPPRMS references general Philippine public procurement and property accounting principles — **Republic Act No. 12009** (*New Government Procurement Act*), **COA Government Accounting Manual (GAM)**, **COA Circular No. 2022-004** (configurable ₱50,000 capitalization threshold), and **COA-DBM Joint Circular No. 2024-1** — for academic Proof of Concept demonstration. Institutional rules (including delegation thresholds, catalog price validity windows, quarterly planning schedules, and above-ABC PO exception policies) are configurable and subject to formal confirmation with CHMSU administration, BAC, and Finance prior to production adoption.

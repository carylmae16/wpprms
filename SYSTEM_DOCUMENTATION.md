# WPPRMS — System Documentation

**Project Title:** Web-Based Procurement Plan, Request, and Monitoring System (WPPRMS)  
**Scope:** Integrated Procurement-to-Property Management System (Version 1 + Version 2)  
**Academic Context:** CHED-Aligned Proof of Concept (POC)  
**Framework & Stack:** PHP 8.3+ / Laravel 13 (Standard MVC + Services), Blade, Bootstrap 5.3, Vanilla JavaScript, MySQL 8+ / SQLite

---

## 1. System Overview

WPPRMS is a unified web-based management system designed to digitize and connect the entire public-sector procurement planning, request, awarding, delivery inspection, inventory, issuance, accountability, and property disposal lifecycle.

Rather than separating procurement and property tracking into disconnected tools, WPPRMS implements **Version 1 (Procurement Management)** and **Version 2 (Property & Inventory Management)** inside a single Laravel application backed by one relational database and one Role-Based Access Control (RBAC) engine.

### End-to-End Unified Lifecycle

```text
[Item Catalog + Pricing Basis & History]
                  │
                  ▼
[V1: PPMP Preparation (Draft, Editable Q1–Q4 Schedule)]
                  │  Submit (Validates Q1+Q2+Q3+Q4 = Annual Qty)
                  ▼
[V1: Procurement Unit Checking & Validation] ──(Return w/ Mandatory Remarks)──► [Revise & Resubmit]
                  │  Validated
                  ▼
[V1: Approving Authority Approval (Maker-Checker)]
                  │  Approved (Locked from Editing)
                  ▼
[V1: Duplicate-Free APP Consolidation (Preserves Office Links & Q1–Q4)]
                  │  APP Approved
                  ▼
[V1: Procurement Requests (Remaining Qty & Budget Control + DB Locking)] ──(Cancel/Reject)──► [Release Reservation]
                  │  PR Approved & BAC Milestones Logged
                  ▼
[V1: Purchase Orders (Award Ref + Independent Awarded Unit Price + Price Variance)]
                  │  Issued (Above-Estimate requires Justification + Exception Approval)
                  ▼  ═══════════════ V1 → V2 HANDOFF ═══════════════
[V2: Supplier Delivery & Inspection and Acceptance Report (IAR — Accept-Only Gate)]
                  │  Accepted (Uses Actual Awarded Unit Cost)
        ┌─────────┴──────────┐
        ▼                    ▼
[Consumable Stock]    [Serialized Property Registry]
  (RIS Tracking)      (ICS < ₱50,000 | PAR ≥ ₱50,000)
        │                    │
        └─────────┬──────────┘
                  ▼
[V2: Issuance (RIS / ICS / PAR) + Dual Accountability + Electronic Acknowledgment]
                  │
                  ▼
[V2: Returns / Transfers & Authorized Property Disposal (IIRUP / IIRUSP / WMR)]
```

---

## 2. Laravel MVC Architecture & Component Map

WPPRMS adheres strictly to Laravel's standard MVC structure with a dedicated **Service Layer** (`app/Services/`) for shared business rules and governance logic.

### 2.1 Controllers (`app/Http/Controllers/`)
- **Authentication (`Auth/`):**
  - `LoginController` — Handles login/logout, active-account verification, session regeneration, and authentication audit logging.
- **Dashboard:**
  - `DashboardController` — Role-aware overview displaying KPI counts, pending tasks, and workflow quick links.
- **Core Administration & Shared Catalog (`Admin/`):**
  - `UserController` — User CRUD, account activation/deactivation, and per-user permission overrides.
  - `RoleController` — Five-role permission management (strictly prevents granting approval permissions to System Administrator).
  - `OrganizationalUnitController` — Campuses, colleges, departments, and offices hierarchy.
  - `EmployeeController` — Employee directory linked to user accounts and property accountability.
  - `CatalogItemController` — Standardized catalog CRUD, pricing reference fields, private supporting document upload/download, price history logging, and verification status filtering.
  - `ReferenceDataController` — Master reference libraries (Division Categories, Procurement Modes, Units of Measurement).
  - `BudgetAllocationController` — Fiscal-year office budget allocations.
  - `SystemSettingController` — Configurable thresholds (`capitalization_threshold_php`, `catalog_price_validity_days`, `current_fiscal_year`, `ppmp_submission_deadline`) and backup download.
  - `AuditLogController` — Read-only searchable immutable audit log viewer.
- **Version 1 — Procurement (`Procurement/`):**
  - `PpmpController` — PPMP creation, draft/returned line-item editing & quarterly schedule validation (Q1–Q4), remarks update, submission, Procurement checking/validation, Approving Authority decision, and print view.
  - `AppConsolidationController` — Duplicate-free consolidation of approved PPMPs with quarterly schedule aggregation, APP approval, and print view.
  - `ProcurementRequestController` — Office-scoped PR creation with row-locked remaining quantity & budget validation, PR approval, rejection, cancellation (releasing reservations), and BAC milestone logging.
  - `PurchaseOrderController` — Independent awarded supplier pricing, mandatory award reference validation, partial PO support, automatic variance calculation, budget ceiling checks, and above-estimate exception approval.
- **Version 2 — Property & Inventory (`Property/`):**
  - `DeliveryIarController` — Full/partial PO delivery recording, accept-only IAR inspection gate, consumable stock posting, serialized property registration at **actual awarded acquisition cost**, and COA Circular 2022-004 classification.
  - `IssuanceController` — Supply/equipment issuance (RIS/ICS/PAR), dual accountability tracking, electronic receipt acknowledgment, and property returns.
  - `DisposalController` — Unserviceable property surrender, inspection findings, Approving Authority authorization gate, and final disposal execution.

### 2.2 Service Layer (`app/Services/`)
| Service | Responsibility |
| :--- | :--- |
| `AuditService` | Writes tamper-resistant audit entries (`action`, `auditable`, `old_values`, `new_values`, `user_id`, IP/user-agent) to `audit_logs`. |
| `ApprovalService` | Evaluates `approval_rules`, enforces Maker-Checker via `User::canApproveRecord()`, and records immutable `approval_logs`. |
| `DocumentService` | Handles private file uploads (`storage/app/private`, UUID filenames, MIME & 10 MB size checks) and permission-checked streamed downloads. |
| `NumberGeneratorService` | Generates collision-safe sequential document numbers (`PPMP-YYYY-0001`, `APP-YYYY-0001`, `PR-YYYY-0001`, `PO-YYYY-0001`, `DEL-`, `IAR-`, `PAR-`, `ICS-`, `RIS-`, `IIRUP-`). |
| `ProcurementAllocationService` | Computes office-level approved, committed, ordered, delivered, cancelled, and remaining quantities; calculates remaining office budget without double-counting; and acquires row-level `lockForUpdate()` locks inside transactions. |

### 2.3 Middleware (`app/Http/Middleware/`)
- `EnsureUserIsActive` — Automatically logs out deactivated user accounts on any request.
- `CheckPermission` — Route-level permission enforcement (`permission:slug1,slug2`), supporting both role permissions and per-user overrides.

### 2.4 Route Structure (`routes/`)
- `web.php` — Guest login, logout, and authenticated dashboard.
- `admin.php` — Core Admin modules, Master References, Budgets, Catalog CRUD, and secure Catalog Document downloads.
- `procurement.php` — All Version 1 PPMP, APP, PR, and PO routes.
- `property.php` — All Version 2 Delivery/IAR, Issuance/Acknowledgment, and Disposal routes.

---

## 3. Role-Based Access Control (RBAC) & Governance Controls

WPPRMS enforces **5 primary roles** and **67 granular permission slugs** seeded by `RoleAndPermissionSeeder`:

1. **System Administrator (`system_admin`):** Full administrative configuration; **strictly denied all transaction approval permissions** (`ppmp.approve`, `app.approve`, `pr.approve`, `po.approve`, `iar.approve`, `issuance.approve`, `disposal.approve`), enforced both in `RoleController` and `User::canApproveRecord()`.
2. **Requesting Office / End-User (`requesting_office`):** Scoped strictly to their assigned `organizational_unit_id` for PPMP preparation/editing/submission and Procurement Request creation/cancellation. Can view Item Catalog pricing references and download supporting documents without edit rights.
3. **Procurement / BAC Personnel (`procurement_bac`):** Manages catalog pricing references, validates/returns PPMPs, consolidates approved PPMPs into the APP, logs BAC milestones, and creates Purchase Orders. Individual permissions can be tailored per user (e.g., separating Procurement Unit validation from BAC Secretariat staff).
4. **Supply & Property Custodian (`supply_custodian`):** Manages V2 Deliveries, IARs, Consumable Stock Cards, Property Registry, Issuances, Returns, and Disposal execution (only after authorization).
5. **Approving Authority (`approving_authority`):** Authorized to approve/reject validated PPMPs, APPs, PRs, above-estimate PO exceptions, IARs, Issuances, and Disposals.

### Segregation of Duties (Maker-Checker)
- `User::canApproveRecord(string $permissionSlug, ?int $creatorUserId)` verifies that:
  1. The actor is **not** a System Administrator.
  2. The actor holds the required approval permission.
  3. The actor is **not** the creator/preparer of the transaction (`$creatorUserId !== $actor->id`).

---

## 4. Key Business Logic & Validation Rules

### 4.1 Item Catalog Pricing Basis & Market Research
- **Reference Types:** `supplier_quotation`, `market_research`, `historical_procurement`, `ps_dbm`, `other_documented`.
- **Verification Statuses:**
  - `missing_reference` (**Needs Verification**): Legacy or unverified items lacking a reference type or reference date (existing items are preserved untouched without fabricating records).
  - `outdated` (**Outdated**): `price_reference_date` is older than `catalog_price_validity_days` (default: 180 days, configurable in Admin Settings).
  - `verified` (**Verified**): Documented within the configured validity period.
- **Immutability:** Updating a catalog item logs an entry in `catalog_item_price_histories` and never modifies historical `ppmp_items`, `app_items`, `procurement_request_items`, or `purchase_order_items`.

### 4.2 PPMP Quarterly Scheduling, Editing & Strict Approval Sequence
- **Quarterly Allocation Rules:** `q1_qty + q2_qty + q3_qty + q4_qty === quantity`, all non-negative integers; defaults to Q1 = Annual Quantity if quarterly inputs are omitted; single-quarter allocations (e.g., 100% in Q3) are permitted.
- **Editing Guard:** Line items (`quantity`, `q1_qty`–`q4_qty`, `procurement_mode`) and PPMP `remarks` may only be edited by authorized users (`ppmp.edit`) of the owning office while status is `draft` or `returned`. Recorded `estimated_unit_cost` is read-only and protected server-side.
- **Strict Transition Sequence:** `draft → submitted → validated → approved → consolidated`. Direct approval from `submitted` is blocked server-side and hidden in the UI. Returning or rejecting requires mandatory remarks, increments `revision_no`, and requires re-validation after resubmission.

### 4.3 Remaining Quantity & Office Budget Control
- **Reserving PR Statuses (counted once):** `submitted`, `under_review`, `approved`, `bac_processing`, `po_issued`, `partially_delivered`, `completed`.
- **Releasing PR Statuses:** `cancelled`, `rejected` (immediately restores remaining quantity and budget).
- **Office Isolation:** Even when multiple offices' PPMP items are merged into one APP item, `app_ppmp_links` preserves each office's separate allocation; cross-office PR requests are blocked with `403 Forbidden`.
- **Concurrency Safety:** PR creation, PR approval, and PO creation acquire row-level locks (`lockForUpdate()`) inside `DB::transaction()`.
- **Separate Partial Tracking:** `committed_quantity` (PRs), `ordered_quantity` (POs), and `delivered_quantity` (accepted IARs) are tracked independently so partial POs and partial deliveries work seamlessly.

### 4.4 Estimated Price vs. Actual Awarded Supplier Price & Property Handoff
- **PO Inputs Required:** Eligible PR (`approved`, `bac_processing`, or `po_issued` with remaining orderable qty), manual `supplier_name`, mandatory `award_reference_no` (NOA / BAC Resolution), and explicit `awarded_unit_prices` per line item.
- **Variance Formula:** `price_variance = estimated_total_amount - total_amount` (positive = Favorable Savings; negative = Unfavorable).
- **Budget & Ceiling Controls:** Actual PO totals exceeding remaining office `BudgetAllocation` are rejected. Actual PO totals exceeding the PR estimated amount / ABC require written justification and are held in `pending_exception_approval` (blocking V2 deliveries) until authorized by an Approving Authority.
- **V2 Property Cost Integration:** Accepted equipment creates `Property` records with `acquisition_cost = purchase_order_items.unit_cost` (**actual awarded price**), and applies the configurable COA Circular 2022-004 threshold (`capitalization_threshold_php = 50000`) to classify `PAR` (PPE) vs. `ICS` (Semi-Expendable).

---

## 5. Database Schema Overview (11 Migrations)

All migrations are forward-compatible and reversible across **MySQL 8+ (InnoDB)** and **SQLite**:

1. `0001_01_01_000000_create_users_table` — Base Laravel `users`, `password_reset_tokens`, `sessions`.
2. `0001_01_01_000001_create_cache_table` — Laravel cache tables.
3. `0001_01_01_000002_create_jobs_table` — Laravel queue job tables.
4. `2026_01_01_000001_create_core_organization_and_rbac_tables` — `roles`, `permissions`, `role_permission`, `user_permission`, `organizational_units`, `employees`, user foreign keys, `approval_rules`, `approval_logs`, `audit_logs`, `documents`, `system_settings`.
5. `2026_01_01_000002_create_catalog_tables` — `item_categories`, `catalog_items`.
6. `2026_01_01_000003_create_v1_procurement_tables` — `ppmps`, `ppmp_items`, `ppmp_reviews`, `apps`, `app_items`, `app_ppmp_links`, `procurement_requests`, `procurement_request_items`, `procurement_status_logs`, `purchase_orders`, `purchase_order_items`.
7. `2026_01_01_000004_create_v2_inventory_and_property_tables` — `deliveries`, `delivery_items`, `inspection_acceptance_reports`, `inventory_stocks`, `stock_movements`, `properties`, `property_assignments`.
8. `2026_01_01_000005_create_v2_issuance_and_disposal_tables` — `issuance_requests`, `issuance_request_items`, `issuances`, `issuance_items`, `receipt_acknowledgments`, `disposal_requests`, `disposal_items`.
9. `2026_01_01_000006_create_v1_reference_and_budget_tables` — `division_categories`, `procurement_modes`, `units_of_measurement`, `budget_allocations`.
10. `2026_01_01_000007_add_pricing_references_and_history_to_catalog_items` — Pricing reference columns on `catalog_items`, `catalog_item_price_histories`, and `catalog_price_validity_days` setting.
11. `2026_01_01_000008_add_awarded_pricing_and_variance_to_purchase_orders` — `award_reference_no`, `award_date`, `estimated_total_amount`, `price_variance`, exception-approval columns on `purchase_orders`, and estimated/variance columns on `purchase_order_items`.

---

## 6. Security Controls Summary

- **Authentication & Session Hygiene:** Bcrypt password hashing (`BCRYPT_ROUNDS=12`), CSRF protection on all state-changing forms, session regeneration on login, and automatic logout of deactivated users (`EnsureUserIsActive`).
- **Server-Side Authorization:** Every route enforces `auth`, `active`, and granular `permission:*` middleware, reinforced by office-level scoping checks and Maker-Checker validation inside controllers and services.
- **Private File Storage:** Supporting documents are stored outside `public/` in `storage/app/private` with random UUID filenames, strict MIME (`pdf, jpg, jpeg, png`) and size (10 MB) validation, and authenticated ownership-checked downloads.
- **Immutable Audit Trail:** `AuditLog` blocks `updating` and `deleting` Eloquent events with a `LogicException`, preserving forensic history for every key action.
- **Zero Hardcoded Secrets:** All database, mail, cache, and key configurations read strictly from `.env` (excluded from Git via `.gitignore`).

---

## 7. Automated Testing & Verification

WPPRMS uses PHPUnit 12 configured via `phpunit.xml` to execute against an isolated `:memory:` SQLite database (`RefreshDatabase`):

- **Command:** `php artisan test --testdox`
- **Verified Status:** **50 tests passed, 431 assertions, 0 failures, 0 errors**.
- **Test Suites:**
  - `tests/Unit/ExampleTest.php` (1)
  - `tests/Feature/ExampleTest.php` (1)
  - `tests/Feature/Phase1FoundationTest.php` (10)
  - `tests/Feature/WorkflowModulesTest.php` (5)
  - `tests/Feature/ProcurementEnhancementsTest.php` (25)
  - `tests/Feature/PpmpQuarterlyScheduleTest.php` (8)

---

## 8. Institutional Policies Requiring Confirmation Before Live Deployment

The following governance parameters are implemented with safe, configurable defaults for this academic POC and must be confirmed with institutional leadership (e.g., CHMSU BAC, Finance, and Administration) before production deployment:

1. **Above-ABC PO Exception Handling:** Confirm whether institutional policy permits an Approving Authority exception approval path or enforces strict disqualification & re-bidding / Supplemental PPMP whenever supplier bids exceed the ABC.
2. **Catalog Price Validity Window:** Currently configurable via `catalog_price_validity_days` (default: `180` days).
3. **Quarterly Schedule Policy:** Quarterly distribution (Q1–Q4) is a planning convenience in this prototype; confirm whether the institution tracks quarterly or monthly PPMP schedules.
4. **Multi-Tier Approval Thresholds:** Configure exact peso brackets per signatory level in `approval_rules`.
5. **Post-Approval PPMP Revisions:** Confirm whether approved PPMP changes require a separate Supplemental PPMP or a formal revision workflow.

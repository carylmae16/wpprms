# WPPRMS — Integrated Architecture & Database Blueprint (Versions 1 & 2)

> [!IMPORTANT]
> **Planning Phase Only:** No application code, database migrations, or project files have been created yet. Please review this blueprint and confirm the institution-specific questions at the end before we begin Phase 0 setup and coding.

---

## Plain-Language Overview (For Beginners)

Before diving into the details, here is a simple way to picture how **WPPRMS** works:

- **One App, Two Chapters:** Think of WPPRMS as **one single Laravel web application** with **one MySQL database**. Version 1 handles the *buying* side (planning, requesting, and monitoring purchases), and Version 2 extends the *exact same app* to handle the *owning* side (receiving deliveries, storing supplies, issuing equipment to employees, and disposing of unserviceable items).
- **How Laravel Works (MVC Pattern):**
  - **Blade Views + Bootstrap (What users see):** Clean, responsive web pages, forms, tables, and printable reports.
  - **Routes & Middleware (The security guards):** Decide which page loads and block anyone who is not logged in or does not have permission.
  - **Controllers & Services (The brain):** Receive form submissions, check rules (like "only accepted items can enter inventory"), and run safe database updates.
  - **Models & MySQL Database (The memory):** Store all records permanently in organized tables connected by IDs so nothing gets duplicated or lost.

---

## 1. Complete System Architecture

WPPRMS uses a **Modular Monolith Architecture** built on **Laravel (PHP)**, **MySQL**, and **Blade + Bootstrap**. A modular monolith means everything runs in **one unified codebase and one database**, while code is neatly grouped by module so Version 2 plugs seamlessly into Version 1.

```mermaid
flowchart TD
    subgraph Client["Presentation Layer (Browser)"]
        UI["Laravel Blade Templates + Bootstrap 5 + Vanilla JS"]
        Reports["Printable & Downloadable PDF / Excel Reports"]
    end

    subgraph Security["Security & Access Layer"]
        Auth["Laravel Authentication (Session + Password Hashing)"]
        RBAC["RBAC Middleware & Policies (5 Roles + Granular Permissions)"]
        Val["Form Request Validation (Server-Side Checks)"]
    end

    subgraph App["Application / Business Logic Layer (Single Laravel App)"]
        Core["Core Module: Users, Org Units, Employees, Item Catalog, Settings"]
        V1["Version 1 Modules: PPMP, Validation, Review, APP, PR, PO & Monitoring"]
        V2["Version 2 Modules: Delivery, IAR, Inventory, Issuance, Accountability, Disposal"]
        Svc["Shared Services: Approval Engine, Document Upload, Audit Logger, Number Generator"]
    end

    subgraph Data["Data & Storage Layer"]
        DB[("Single MySQL Database (InnoDB + Transactions + Foreign Keys)")]
        Files["Private Local Storage (storage/app/private) for Uploaded Documents"]
    end

    UI --> Auth
    Reports --> Auth
    Auth --> RBAC --> Val
    Val --> Core
    Val --> V1
    Val --> V2
    Core --> Svc
    V1 --> Svc
    V2 --> Svc
    V1 -. "PO & Item Traceability" .-> V2
    Core --> DB
    V1 --> DB
    V2 --> DB
    Svc --> DB
    Svc --> Files
```

### Key Architectural Pillars

| Pillar | How It Works in Simple Terms |
| :--- | :--- |
| **Single Shared Core** | One login screen, one user table, one organizational structure, one item catalog, and one audit log shared by both Version 1 and Version 2. |
| **Service Layer Pattern** | Complex rules (e.g., consolidating PPMPs without duplicates, posting accepted IAR items into stock, issuing equipment with accountability history) live inside dedicated **Service classes** wrapped in `DB::transaction()` so partial failures never corrupt data. |
| **Append-Only Historical Records** | Critical tables (`audit_logs`, `ppmp_reviews`, `procurement_status_logs`, `stock_movements`, `property_assignments`, `approval_logs`) are **insert-only**—past records are never deleted or overwritten. |
| **Private File Storage** | Uploaded evidence (supporting docs, signed IARs, inspection photos) are saved outside `public/` and served only through authenticated permission-checked controller routes. |
| **Configurable Rules** | Capitalization threshold (default ₱50,000), fiscal year, document numbering formats, and approval scopes live in database tables rather than hardcoded PHP values. |

---

## 2. Proposed Database Tables and Their Purposes

Think of each database table as a dedicated spreadsheet tab. All tables use `BIGINT UNSIGNED` auto-increment primary keys (`id`) and InnoDB foreign keys so MySQL automatically protects data integrity.

### Group A: Core, Users, RBAC & Organization (Shared by V1 & V2)

| # | Table Name | Purpose |
| :-: | :--- | :--- |
| 1 | `organizational_units` | Stores institutional campuses, colleges, departments, and administrative offices (supports parent/child hierarchy via `parent_id`). |
| 2 | `employees` | Master directory of institutional employees (`employee_no`, name, position, `organizational_unit_id`, employment status). Kept separate from `users` so every employee can hold equipment accountability without creating duplicate login accounts. |
| 3 | `users` | Login credentials linked 1-to-1 to an `employee_id` (`UNIQUE`), plus primary `role_id`, `email`, hashed `password`, and `is_active` flag. |
| 4 | `roles` | Stores the **exact five initial primary roles** (designed to allow adding roles later without changing code). |
| 5 | `permissions` | Granular capabilities formatted as `module.action` (e.g., `ppmp.create`, `ppmp.validate`, `bac.manage_docs`, `iar.accept`, `disposal.authorize`). |
| 6 | `role_permissions` | Default permissions assigned to each of the 5 primary roles. |
| 7 | `user_permissions` | Per-user permission grants/revocations. Enables separating **Procurement Unit** vs. **BAC Secretariat** inside Role 3 and delegating specific approval scopes inside Role 5—without adding extra primary roles. |
| 8 | `approval_rules` | Configures which approval permissions/steps apply to each transaction type (PPMP, APP, PR, IAR, Issuance, Disposal), supporting multi-person and delegated approvals. |
| 9 | `approval_logs` | Permanent record of every approval/rejection decision (`approvable_type`, `approvable_id`, `approver_user_id`, `decision`, `remarks`, `decided_at`). |
| 10 | `documents` | Polymorphic metadata table for all uploaded files across V1 & V2 (stored path, original filename, MIME type, file size, uploader, linked transaction). |
| 11 | `audit_logs` | Immutable system-wide trail logging who created, updated, submitted, processed, approved, or rejected any record, with before/after JSON snapshots. |
| 12 | `system_settings` | Stores configurable settings like `capitalization_threshold` (default `50000`), `current_fiscal_year`, and document number prefixes. |

### Group B: Shared Item Catalog (Bridge Between V1 & V2)

| # | Table Name | Purpose |
| :-: | :--- | :--- |
| 13 | `item_categories` | Classifies items (e.g., Office Supplies, ICT Equipment, Furniture, Lab Equipment) and default classification (`consumable`, `semi_expendable`, `ppe`). |
| 14 | `catalog_items` | Standardized item list (`item_code`, `name`, `specifications`, `unit_of_measure`, `category_id`, `item_type`, `default_unit_cost`, `reorder_level`). Prevents duplicate naming during APP consolidation and feeds directly into V2 Inventory. |

### Group C: Version 1 – Procurement Management

| # | Table Name | Purpose |
| :-: | :--- | :--- |
| 15 | `ppmps` | Header for an office's Project Procurement Management Plan (`ppmp_no`, `fiscal_year`, `organizational_unit_id`, `prepared_by_user_id`, `revision_no`, `status`, `total_estimated_budget`). |
| 16 | `ppmp_items` | Individual line items requested in a PPMP (`ppmp_id`, `catalog_item_id`, `description`, `unit_of_measure`, `quantity`, `estimated_unit_cost`, `estimated_total_cost`, quarterly schedule `q1_qty`–`q4_qty`). |
| 17 | `ppmp_reviews` | Complete history of Checking/Validation, Return-for-Correction remarks, Review verifications, and decisions on a PPMP. |
| 18 | `apps` | Annual Procurement Plan header (`app_no`, `fiscal_year`, `app_type` [indicative/final/supplemental], `status`, `consolidated_by_user_id`, `approved_by_user_id`). |
| 19 | `app_items` | Consolidated procurement line items inside an APP (`app_id`, `catalog_item_id`, `total_quantity`, `estimated_unit_cost`, `total_estimated_budget`, `procurement_mode`). |
| 20 | `app_ppmp_links` | Junction table linking `app_items` to `ppmp_items` with a **`UNIQUE(ppmp_item_id)`** rule per active APP so no PPMP item can ever be consolidated twice. |
| 21 | `procurement_requests` | Office Procurement Requests / Purchase Requests (`pr_no`, `organizational_unit_id`, `requested_by_user_id`, `ppmp_id`, `app_id`, `purpose`, `status`, `total_estimated_cost`). |
| 22 | `procurement_request_items` | Line items of a Procurement Request linked directly to `ppmp_item_id` and `app_item_id` so requested quantities cannot exceed approved plan limits. |
| 23 | `procurement_status_logs` | Monitoring timeline recording every procurement milestone and BAC progress update (e.g., PR Submitted → BAC Review → Posting → Award → PO Issued → Delivered). |
| 24 | `purchase_orders` | Purchase Orders issued to suppliers (`po_no`, `procurement_request_id`, `supplier_name`, `supplier_tin`, `po_date`, `total_amount`, `status`). Acts as the formal bridge from V1 to V2. |
| 25 | `purchase_order_items` | Line items ordered on a PO (`purchase_order_id`, `procurement_request_item_id`, `catalog_item_id`, `quantity_ordered`, `unit_cost`, `quantity_delivered`, `quantity_accepted`). |

### Group D: Version 2 – Delivery, Inspection & Inventory Management

| # | Table Name | Purpose |
| :-: | :--- | :--- |
| 26 | `deliveries` | Records each physical delivery from a supplier against a PO (`delivery_no`, `purchase_order_id`, `delivery_receipt_no`, `invoice_no`, `delivery_date`, `received_by_user_id`, `status`). Supports multiple partial deliveries per PO. |
| 27 | `delivery_items` | Per-item delivered, accepted, and rejected quantities (`delivery_id`, `purchase_order_item_id`, `quantity_delivered`, `quantity_accepted`, `quantity_rejected`, `item_classification`). |
| 28 | `inspection_acceptance_reports` | Official IAR records (`iar_no`, `delivery_id`, `purchase_order_id`, `inspection_date`, `inspected_by_user_id`, `inspection_result`, `acceptance_date`, `accepted_by_user_id`, `reviewed_by_user_id`, `status`). **Only accepted IARs** post items into inventory or active properties. |
| 29 | `inventory_stocks` | Current stock balance for **consumable supplies** (`catalog_item_id` UNIQUE, `quantity_on_hand`, `quantity_reserved`, `reorder_level`, `storage_location`). |
| 30 | `stock_movements` | Immutable digital **Stock Card** ledger tracking every stock addition (IAR), deduction (Issuance), return, or disposal write-off with running `balance_after`. |
| 31 | `properties` | Individual tracked units of **semi-expendable property** and **PPE equipment** (`property_no` UNIQUE, `serial_no`, `catalog_item_id`, `delivery_item_id`, `iar_id`, `purchase_order_item_id`, `item_classification`, `acquisition_cost`, `acquisition_date`, `condition`, `status`, `current_unit_id`, `current_employee_id`). |
| 32 | `property_assignments` | **Immutable accountability history** linking every equipment unit to **BOTH** `organizational_unit_id` AND `accountable_employee_id`, with `document_type` (ICS/PAR/PTR), `document_no`, `assigned_at`, `ended_at`, and `end_reason`. Previous rows are never overwritten or deleted. |

### Group E: Version 2 – Issuance Management

| # | Table Name | Purpose |
| :-: | :--- | :--- |
| 33 | `issuance_requests` | Office requests for supplies or equipment (`request_no`, `organizational_unit_id`, `requested_by_user_id`, `target_employee_id`, `purpose`, `status`, `checked_by_user_id`, `approved_by_user_id`). |
| 34 | `issuance_request_items` | Requested items and quantities (`issuance_request_id`, `catalog_item_id`, `quantity_requested`, `quantity_approved`, `quantity_issued`). |
| 35 | `issuances` | Actual issuance transactions and generated government documents (`issuance_no`, `issuance_request_id`, `document_type` [RIS/ICS/PAR], `organizational_unit_id`, `accountable_employee_id`, `issued_by_user_id`, `approved_by_user_id`, `issued_at`, `status`). |
| 36 | `issuance_items` | Specific items issued (`issuance_id`, `issuance_request_item_id`, `catalog_item_id`, `property_id` [nullable for consumables, required for equipment], `quantity_issued`, `unit_cost`). |
| 37 | `receipt_acknowledgments` | Electronic acknowledgment by the receiving employee/office (`issuance_id`, `acknowledged_by_user_id`, `employee_id`, `acknowledged_at`, `ip_address`, `remarks`). |
| 38 | `property_returns` | Records returned, transferred, or surrendered equipment (`return_no`, `property_id`, `from_unit_id`, `from_employee_id`, `returned_by_user_id`, `received_by_user_id`, `return_reason`, `condition_on_return`, `returned_at`). |

### Group F: Version 2 – Disposal Management

| # | Table Name | Purpose |
| :-: | :--- | :--- |
| 39 | `disposal_requests` | Header for unserviceable/damaged/excess disposal records (`disposal_no`, `form_type` [IIRUP/IIRUSP/WMR], `organizational_unit_id`, `reported_by_user_id`, `inspected_by_user_id`, `inspection_findings`, `authorized_by_user_id`, `authorized_at`, `disposal_method`, `disposal_date`, `status`). |
| 40 | `disposal_items` | Individual properties or excess/expired supplies in a disposal batch (`disposal_request_id`, `property_id` nullable, `catalog_item_id`, `quantity`, `acquisition_cost`, `appraised_value`, `condition_summary`, `item_status`). |

---

## 3. Database Relationships

### Core & Identity Relationships
- `organizational_units` **1 : Many** `employees` (one office has many employees; offices can also have sub-units via `parent_id`).
- `employees` **1 : 0..1** `users` (`users.employee_id` is `UNIQUE`, guaranteeing no duplicate login accounts for the same employee).
- `roles` **1 : Many** `users` (each user has one of the 5 primary roles).
- `roles` **Many : Many** `permissions` via `role_permissions`; plus `users` **Many : Many** `permissions` via `user_permissions` for fine-grained Procurement/BAC and Approving Authority customization.
- `documents`, `approval_logs`, and `audit_logs` use **polymorphic relationships** so they attach cleanly to any V1 or V2 transaction without creating separate attachment/log tables for every module.

### Version 1 Traceability Chain (Plan → Purchase)
- `organizational_units` **1 : Many** `ppmps` **1 : Many** `ppmp_items`
- `ppmps` **1 : Many** `ppmp_reviews` (full validation/return/review history)
- `apps` **1 : Many** `app_items` **Many : Many** `ppmp_items` via `app_ppmp_links` (`UNIQUE` on `ppmp_item_id` prevents duplicates)
- `ppmps` / `apps` **1 : Many** `procurement_requests` **1 : Many** `procurement_request_items` (each item links to `ppmp_item_id` and `app_item_id`)
- `procurement_requests` **1 : Many** `procurement_status_logs`
- `procurement_requests` **1 : Many** `purchase_orders` **1 : Many** `purchase_order_items` (each PO item links to `procurement_request_item_id`)

### Version 1 → Version 2 Bridge & Property Lifecycle Chain
- `purchase_orders` **1 : Many** `deliveries` **1 : Many** `delivery_items` (links to `purchase_order_item_id`)
- `deliveries` **1 : 1** `inspection_acceptance_reports` (IAR)
- Accepted **Consumables** → update `inventory_stocks` (**1 : 1** with `catalog_item_id`) and append to `stock_movements`
- Accepted **Equipment / Semi-Expendable** → create individual rows in `properties` (each row stores `iar_id`, `delivery_item_id`, and `purchase_order_item_id` for direct trace back to V1!)
- `issuance_requests` **1 : Many** `issuances` (split automatically by RIS / ICS / PAR) **1 : Many** `issuance_items`
- `issuances` **1 : 1** `receipt_acknowledgments`
- `properties` **1 : Many** `property_assignments` — every row links to **BOTH** `organizational_unit_id` AND `accountable_employee_id`; one `employee` can have **Many** active `property_assignments`
- `properties` **1 : Many** `property_returns`
- `disposal_requests` **1 : Many** `disposal_items` → links to `properties` (for equipment) or `catalog_items` (for expired/excess consumables)

---

## 4. Entity Relationship Diagrams (ERD)

To keep the ERD readable for a beginner, it is organized into **one Master Overview** and **two focused views** (Version 1 Procurement and Version 2 Property Lifecycle).

### 4.1 Core & Shared Identity ERD

```mermaid
erDiagram
    ORGANIZATIONAL_UNITS ||--o{ ORGANIZATIONAL_UNITS : "parent_of"
    ORGANIZATIONAL_UNITS ||--o{ EMPLOYEES : "assigns"
    EMPLOYEES ||--o| USERS : "has_login"
    ROLES ||--o{ USERS : "assigned_to"
    ROLES ||--o{ ROLE_PERMISSIONS : "grants"
    PERMISSIONS ||--o{ ROLE_PERMISSIONS : "included_in"
    USERS ||--o{ USER_PERMISSIONS : "overrides"
    PERMISSIONS ||--o{ USER_PERMISSIONS : "scoped_to"
    ITEM_CATEGORIES ||--o{ CATALOG_ITEMS : "categorizes"
    USERS ||--o{ AUDIT_LOGS : "performs"
    USERS ||--o{ APPROVAL_LOGS : "decides"
    USERS ||--o{ DOCUMENTS : "uploads"

    ORGANIZATIONAL_UNITS {
        bigint id PK
        bigint parent_id FK
        string code UK
        string name
        string unit_type
        boolean is_active
    }
    EMPLOYEES {
        bigint id PK
        bigint organizational_unit_id FK
        string employee_no UK
        string first_name
        string last_name
        string position
        string status
    }
    USERS {
        bigint id PK
        bigint employee_id UK
        bigint role_id FK
        string email UK
        string password
        boolean is_active
    }
    ROLES {
        bigint id PK
        string slug UK
        string name
    }
    PERMISSIONS {
        bigint id PK
        string slug UK
        string module
        string action
    }
    CATALOG_ITEMS {
        bigint id PK
        bigint category_id FK
        string item_code UK
        string name
        string unit_of_measure
        string item_type
    }
```

### 4.2 Version 1 – Procurement Management ERD

```mermaid
erDiagram
    ORGANIZATIONAL_UNITS ||--o{ PPMPS : "submits"
    PPMPS ||--o{ PPMP_ITEMS : "contains"
    PPMPS ||--o{ PPMP_REVIEWS : "has_history"
    CATALOG_ITEMS ||--o{ PPMP_ITEMS : "referenced_by"

    APPS ||--o{ APP_ITEMS : "consolidates"
    APP_ITEMS ||--o{ APP_PPMP_LINKS : "traces_to"
    PPMP_ITEMS ||--o| APP_PPMP_LINKS : "unique_per_app"
    CATALOG_ITEMS ||--o{ APP_ITEMS : "standardized_as"

    PPMPS ||--o{ PROCUREMENT_REQUESTS : "basis_for"
    APPS ||--o{ PROCUREMENT_REQUESTS : "authorized_by"
    PROCUREMENT_REQUESTS ||--o{ PROCUREMENT_REQUEST_ITEMS : "requests"
    PPMP_ITEMS ||--o{ PROCUREMENT_REQUEST_ITEMS : "draws_from"
    APP_ITEMS ||--o{ PROCUREMENT_REQUEST_ITEMS : "draws_from"
    PROCUREMENT_REQUESTS ||--o{ PROCUREMENT_STATUS_LOGS : "tracks"

    PROCUREMENT_REQUESTS ||--o{ PURCHASE_ORDERS : "generates"
    PURCHASE_ORDERS ||--o{ PURCHASE_ORDER_ITEMS : "orders"
    PROCUREMENT_REQUEST_ITEMS ||--o{ PURCHASE_ORDER_ITEMS : "fulfilled_by"

    PPMPS {
        bigint id PK
        string ppmp_no UK
        int fiscal_year
        bigint organizational_unit_id FK
        bigint prepared_by_user_id FK
        int revision_no
        string status
    }
    PPMP_ITEMS {
        bigint id PK
        bigint ppmp_id FK
        bigint catalog_item_id FK
        int quantity
        decimal estimated_unit_cost
    }
    APPS {
        bigint id PK
        string app_no UK
        int fiscal_year
        string app_type
        string status
    }
    PROCUREMENT_REQUESTS {
        bigint id PK
        string pr_no UK
        bigint ppmp_id FK
        bigint app_id FK
        bigint organizational_unit_id FK
        string status
    }
    PURCHASE_ORDERS {
        bigint id PK
        string po_no UK
        bigint procurement_request_id FK
        string supplier_name
        decimal total_amount
        string status
    }
```

### 4.3 Version 2 – Inventory, Issuance, Accountability & Disposal ERD

```mermaid
erDiagram
    PURCHASE_ORDERS ||--o{ DELIVERIES : "receives"
    DELIVERIES ||--o{ DELIVERY_ITEMS : "contains"
    PURCHASE_ORDER_ITEMS ||--o{ DELIVERY_ITEMS : "delivers"
    DELIVERIES ||--|| INSPECTION_ACCEPTANCE_REPORTS : "verified_by"

    CATALOG_ITEMS ||--o| INVENTORY_STOCKS : "tracks_balance"
    CATALOG_ITEMS ||--o{ STOCK_MOVEMENTS : "logs_ledger"

    DELIVERY_ITEMS ||--o{ PROPERTIES : "creates_units"
    INSPECTION_ACCEPTANCE_REPORTS ||--o{ PROPERTIES : "accepts_into_registry"
    CATALOG_ITEMS ||--o{ PROPERTIES : "defines"

    ISSUANCE_REQUESTS ||--o{ ISSUANCE_REQUEST_ITEMS : "requests"
    ISSUANCE_REQUESTS ||--o{ ISSUANCES : "generates_docs"
    ISSUANCES ||--o{ ISSUANCE_ITEMS : "issues"
    ISSUANCES ||--o| RECEIPT_ACKNOWLEDGMENTS : "acknowledged_by"
    PROPERTIES ||--o{ ISSUANCE_ITEMS : "issued_via"

    PROPERTIES ||--o{ PROPERTY_ASSIGNMENTS : "immutable_history"
    ORGANIZATIONAL_UNITS ||--o{ PROPERTY_ASSIGNMENTS : "accountable_office"
    EMPLOYEES ||--o{ PROPERTY_ASSIGNMENTS : "accountable_employee"
    PROPERTIES ||--o{ PROPERTY_RETURNS : "returned_via"

    DISPOSAL_REQUESTS ||--o{ DISPOSAL_ITEMS : "disposes"
    PROPERTIES ||--o{ DISPOSAL_ITEMS : "marked_for_disposal"

    INSPECTION_ACCEPTANCE_REPORTS {
        bigint id PK
        string iar_no UK
        bigint delivery_id FK
        bigint purchase_order_id FK
        string status
        date acceptance_date
    }
    PROPERTIES {
        bigint id PK
        string property_no UK
        string serial_no
        bigint iar_id FK
        bigint delivery_item_id FK
        string item_classification
        decimal acquisition_cost
        string condition
        string status
    }
    PROPERTY_ASSIGNMENTS {
        bigint id PK
        bigint property_id FK
        bigint organizational_unit_id FK
        bigint accountable_employee_id FK
        string document_type
        string document_no
        datetime assigned_at
        datetime ended_at
        string end_reason
    }
    ISSUANCES {
        bigint id PK
        string issuance_no UK
        bigint issuance_request_id FK
        string document_type
        bigint organizational_unit_id FK
        bigint accountable_employee_id FK
        string status
    }
    DISPOSAL_REQUESTS {
        bigint id PK
        string disposal_no UK
        string form_type
        bigint authorized_by_user_id FK
        datetime authorized_at
        string disposal_method
        string status
    }
```

---

## 5. Five-Role Permission Matrix

The system starts with **exactly five primary roles**. Legend:
**V** = View, **C** = Create, **E** = Edit, **S** = Submit, **P** = Process/Validate/Record, **A** = Approve/Authorize, **R** = Reject/Return, **—** = No Access.

| Module / Capability | Role 1: System Admin | Role 2: Requesting Office / End-User | Role 3: Procurement / BAC Personnel | Role 4: Supply & Property Custodian | Role 5: Approving Authority |
| :--- | :---: | :---: | :---: | :---: | :---: |
| **Users, Roles & Permissions** | V, C, E, P | — | — | — | — |
| **Org Units, Employees & Settings** | V, C, E | V (own) | V | V | V |
| **Audit Logs** | V | — | — | — | V (configurable) |
| **Item Catalog Management** | V, C, E | V | V, C, E | V, C, E | V |
| **V1: PPMP Preparation** | — | V, C, E, S (own unit) | V | — | V |
| **V1: PPMP Checking & Validation** | — | — | V, P, R *(Unit perm)* | — | — |
| **V1: PPMP Review & Approval** | — | — | V, P *(Unit perm)* | — | V, A, R *(if required)* |
| **V1: APP Consolidation** | — | V (approved) | V, C, E, P, S | — | V, A, R *(configurable)* |
| **V1: Procurement Requests (PR)** | — | V, C, E, S (own unit) | V, P | V (read-only) | V, A, R *(configurable)* |
| **V1: BAC Docs, PO & Monitoring** | — | V (own unit) | V, C, E, P *(BAC perm)* | V (POs for delivery) | V, A, R *(PO if req.)* |
| **V2: Deliveries & IAR** | — | V (own PRs) | V | V, C, E, P | V, A, R *(IAR review)* |
| **V2: Inventory & Property Registry** | — | V (catalog/avail.) | — | V, C, E, P | V |
| **V2: Issuance Requests** | — | V, C, E, S (own unit) | — | V, P (check avail.) | V, A, R *(when req.)* |
| **V2: Issuance Docs (RIS/ICS/PAR)** | — | V (own unit/self) | — | V, C, P | V, A *(when req.)* |
| **V2: Electronic Receipt Ack.** | — | V, P (own receipts) | — | V | V |
| **V2: Equipment Returns / Transfers** | — | V, S (surrender) | — | V, C, P | V, A *(if required)* |
| **V2: Disposal Reporting & Surrender** | — | V, C, S (own items) | — | V, C, P (inspect) | V |
| **V2: Disposal Authorization** | — | — | — | — | **V, A, R** *(Required)* |
| **V2: Disposal Execution & History** | — | V (own items) | — | V, P *(after Auth)* | V |
| **Reports & Dashboards** | V (system) | V (own unit) | V (procurement) | V (inventory/prop.) | V (executive/approvals) |

### Built-In RBAC Safeguards

1. **System Administrator Separation:** Role 1 manages accounts, roles, org units, and settings—and is **explicitly blocked** from receiving default approval permissions for procurement, acceptance, issuance, or disposal.
2. **Maker-Checker Enforcement:** Even if a user holds an approval permission, Laravel Policies enforce `auth()->id() !== $record->created_by_user_id` so **no one can approve their own transaction**.
3. **Configurable Role 3 Sub-Permissions (Procurement Unit vs. BAC Secretariat):** Both share Primary Role 3 (`procurement_bac`), while `user_permissions` toggles sub-groups:
   - *Procurement Unit group:* `ppmp.validate`, `ppmp.review`, `app.consolidate`
   - *BAC Secretariat group:* `bac.manage_docs`, `pr.monitor_progress`, `po.manage`
4. **Configurable Role 5 Scopes (Not One Single Approver):** Multiple users can hold Role 5 (`approving_authority`), each assigned only the specific approval permissions matching the institution's delegation of authority (e.g., Campus Director, VP for Administration, University President, Disposal Committee Chair, Inspection Reviewer).

---

## 6. Version 1 Workflow (Procurement Management)

```mermaid
flowchart LR
    A["1. PPMP Preparation (Requesting Office)"] --> B["2. Checking & Validation (Procurement Unit)"]
    B -- "Incomplete / Incorrect" --> R["Returned for Correction (Revision Logged)"]
    R --> A
    B -- "Valid" --> C["3. Review & Verification (Authorized Procurement / Approver)"]
    C -- "Needs Changes" --> R
    C -- "Approved" --> D["4. APP Consolidation (Duplicate Check Enforced)"]
    D --> E["5. Procurement Request (Linked to Approved PPMP & APP)"]
    E --> F["6. BAC Processing, PO Creation & Status Monitoring"]
    F --> G["7. Reports & Dashboards"]
    F -. "Handoff to Version 2" .-> V2["PO Ready for Delivery & IAR"]
```

### Step-by-Step Explanation
1. **PPMP Preparation:** Requesting offices select items from the standardized catalog (or request a new item), specify quantities, estimated unit costs, and quarterly schedule, then submit. Drafts can be edited; submitted PPMPs are locked.
2. **Checking & Validation:** Procurement Unit inspects completeness, math, and compliance. If errors exist, they return the PPMP with remarks—incrementing `revision_no` and logging the return in `ppmp_reviews`.
3. **Review:** Authorized Procurement personnel (and Approving Authority, if required by the institution) verify the validated PPMP and record review history.
4. **APP Consolidation:** Approved PPMP line items are consolidated into the fiscal year APP. The database enforces a unique link per PPMP line item so no item is counted twice.
5. **Procurement Request:** Requesting offices submit PRs by picking items directly from their approved PPMP/APP balance, attaching justification/supporting documents.
6. **Procurement Monitoring:** Procurement/BAC personnel update progress milestones (posting, evaluation, award, Purchase Order creation) in `procurement_status_logs`. Requesting offices see real-time status on their dashboard.
7. **Reports & Dashboard:** Printable PPMPs, Consolidated APP, PR Status Summary, and role-specific KPI cards.

---

## 7. Version 2 Workflow (Inventory, Issuance & Disposal)

### 7.1 Module A: Delivery, Inspection & Inventory Management

```mermaid
flowchart LR
    PO["V1 Purchase Order"] --> DEL["1. Record Delivery (Custodian)"]
    DEL --> IAR["2. Inspection & IAR (Custodian + Approver Review)"]
    IAR -- "Rejected" --> REJ["Logged as Rejected (No Inventory Created)"]
    IAR -- "Accepted (Full or Partial)" --> SPLIT{"Item Classification"}
    SPLIT -- "Consumable Supply" --> STK["Add to Inventory Stock + Stock Card Ledger"]
    SPLIT -- "Semi-Expendable or PPE" --> PROP["Create Individual Property Unit + Assign Property & Serial No."]
```

- **Strict Gate:** Only `quantity_accepted` from an **Accepted IAR** can increase `inventory_stocks` or generate active records in `properties`. Rejected quantities stay recorded for audit but never become issuable stock.

### 7.2 Module B: Issuance & Accountability Management

```mermaid
flowchart LR
    REQ["1. Supply / Equipment Request (End-User)"] --> CHK["2. Availability Check (Custodian)"]
    CHK -- "Out of Stock" --> WAIT["Notify Office / Reference Procurement"]
    CHK -- "Available" --> SEL["3. Select Receiving Office + Accountable Employee"]
    SEL --> APR{"Approval Required?"}
    APR -- "Yes" --> AUTH["4. Approving Authority Reviews"]
    AUTH -- "Rejected" --> DENY["Request Rejected (Logged)"]
    AUTH -- "Approved" --> DOC["5. Issue Items & Generate RIS / ICS / PAR"]
    APR -- "No (Per Policy)" --> DOC
    DOC --> ACK["6. Electronic Receipt Acknowledgment (Recipient)"]
    ACK --> HIST["7. Update Stock Ledger & Append Accountability History"]
```

- **Document Auto-Selection (Based on COA Circular 2022-004, Configurable):**
  - **Consumable Supplies** → **RIS** (Requisition and Issue Slip)
  - **Semi-Expendable Property (< ₱50,000)** → **ICS** (Inventory Custodian Slip)
  - **PPE Equipment (≥ ₱50,000)** → **PAR** (Property Acknowledgment Receipt)
- **Dual Accountability + Immutable History:** Every equipment item links to **both** `organizational_unit_id` and `accountable_employee_id` in `property_assignments`. Transfers or returns close the previous row (`ended_at`, `end_reason`) and insert a new row—never overwriting past custodianship.

### 7.3 Module C: Disposal Management

```mermaid
flowchart LR
    SUR["1. Report & Surrender Unserviceable Item (End-User)"] --> REC["2. Receive Surrendered Item (Custodian)"]
    REC --> INS["3. Record Inspection Findings + Upload Evidence (Custodian)"]
    INS --> PREP["4. Prepare Disposal Batch: IIRUP / IIRUSP / WMR"]
    PREP --> AUTH["5. Review & Authorize Disposal (Approving Authority)"]
    AUTH -- "Not Authorized / Returned" --> HOLD["Remains Under Review (Cannot Dispose)"]
    AUTH -- "Authorized" --> EXEC["6. Execute Final Disposal Method & Record Details"]
    EXEC --> FINAL["7. Update Property Status to Disposed + Permanent History"]
```

- **Strict Authorization Gate:** The system blocks marking any item as `disposed` until an authorized **Approving Authority** records formal authorization in both `disposal_requests` and `approval_logs`.

---

## 8. Integrated Procurement-to-Property Workflow (End-to-End Traceability)

Here is how a single real-world item—a **Desktop Computer (₱58,000)**—moves cleanly from Version 1 all the way through Version 2 with **zero broken links**:

```mermaid
flowchart TD
    S1["1. PPMP (V1): Accounting Office submits PPMP-2026-014 for 2 Desktop Computers"]
    S2["2. APP (V1): Validated & consolidated into APP-2026-FINAL (linked via app_ppmp_links)"]
    S3["3. PR & PO (V1): Accounting submits PR-2026-089 -> BAC awards PO-2026-045"]
    S4["4. Delivery & IAR (V2): Supplier delivers 2 units -> IAR-2026-031 accepts both units"]
    S5["5. Property Registry (V2): System creates WPPRMS-ICT-2026-001 & WPPRMS-ICT-2026-002 (PPE >= P50,000)"]
    S6["6. Issuance & PAR (V2): Issued via PAR-2026-019 to Accounting Office + Juan Dela Cruz; Juan clicks Acknowledge"]
    S7["7. Transfer (V2 - Later): Reassigned to Maria Santos -> Juan's assignment closed with end date; new row added for Maria"]
    S8["8. Disposal (V2 - Years Later): Unserviceable -> Surrendered -> Inspected -> Authorized (IIRUP) -> Public Auction -> Status: Disposed"]

    S1 --> S2 --> S3 --> S4 --> S5 --> S6 --> S7 --> S8
```

At any point—even 5 years later during a COA audit—clicking **`WPPRMS-ICT-2026-001`** shows its complete life story:
> **PPMP → APP → PR → PO → Delivery Receipt → IAR → PAR/ICS History (Juan Dela Cruz → Maria Santos) → Surrender → Inspection Photos → Disposal Authorization → Final Disposal Record.**

---

## 9. Recommended Laravel Project Folder Structure

This follows standard Laravel conventions so any PHP/Laravel tutorial you follow as a beginner will match your project cleanly:

```text
wpprms/
├── app/
│   ├── Enums/                      # Clean status constants (PpmpStatus, PropertyStatus, DocumentType)
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Auth/               # Login, Logout, Password Reset
│   │   │   ├── Admin/              # Users, Roles/Permissions, Org Units, Employees, Settings, Audit Logs
│   │   │   ├── Procurement/        # V1: PPMP, Validation, Review, APP, PR, PO, Monitoring
│   │   │   ├── Inventory/          # V2: Deliveries, IAR, Stock Cards, Properties Registry
│   │   │   ├── Issuance/           # V2: Issuance Requests, RIS/ICS/PAR, Acknowledgments, Returns
│   │   │   ├── Disposal/           # V2: Surrenders, Inspections, Disposal Batches & Authorization
│   │   │   ├── Reports/            # Printable/PDF/Excel Reports (V1 & V2)
│   │   │   └── DashboardController.php
│   │   ├── Middleware/             # CheckPermission, EnsureUserIsActive
│   │   └── Requests/               # Server-side validation classes grouped by module
│   ├── Models/                     # Eloquent Models (one per database table, with relationships)
│   ├── Policies/                   # Authorization rules + Maker-Checker enforcement
│   └── Services/                   # Business logic wrapped in DB transactions
│       ├── AuditService.php
│       ├── ApprovalService.php
│       ├── DocumentService.php
│       ├── NumberGeneratorService.php
│       ├── AppConsolidationService.php
│       ├── IarAcceptanceService.php
│       ├── IssuanceService.php
│       └── DisposalService.php
├── database/
│   ├── migrations/                 # Version-controlled table definitions (Core -> V1 -> V2)
│   └── seeders/                    # 5 Primary Roles, Permissions, Default Settings, Sample Org Units
├── resources/
│   └── views/
│       ├── layouts/                # Master sidebar/navbar layout (Bootstrap 5)
│       ├── components/             # Reusable badges, alerts, search/filter bars, pagination
│       ├── dashboard/              # Role-specific dashboard views
│       ├── admin/
│       ├── procurement/            # V1 Blade views
│       ├── inventory/              # V2 Inventory & IAR views
│       ├── issuance/               # V2 Issuance & Accountability views
│       ├── disposal/               # V2 Disposal views
│       └── reports/                # Printable templates (PPMP, APP, IAR, RIS, ICS, PAR, IIRUP)
├── routes/
│   ├── web.php                     # Loads modular route files cleanly
│   ├── admin.php
│   ├── procurement.php
│   └── property.php
└── storage/
    └── app/private/                # Protected uploaded supporting documents & inspection photos
```

---

## 10. Development Phases & Implementation Roadmap

Each phase produces a **working, testable milestone** so you can learn step-by-step and verify everything before moving forward:

| Phase | Focus Area | Key Deliverables |
| :---: | :--- | :--- |
| **Phase 0** | **Environment & Database Foundation** | Install Laravel (Herd or XAMPP + Composer), configure MySQL, set up Bootstrap 5 layout, build **Core + V1 + V2 migrations** together so the integrated schema is solid from day one. |
| **Phase 1** | **Auth, RBAC & Core Admin** | Secure login, 5-role RBAC middleware & policies, User/Employee/Org Unit management, Item Catalog, System Settings, Document Upload service, and Audit Log viewer. |
| **Phase 2** | **V1 Core: PPMP & APP** | PPMP Preparation, Checking & Validation (with Return-for-Correction loop), Review history, and APP Consolidation with duplicate prevention. |
| **Phase 3** | **V1 Execution: PR, PO, Monitoring & Reports** | Procurement Requests linked to PPMP/APP, BAC/Monitoring status timeline, Purchase Orders, V1 Dashboards, and Printable PPMP/APP/PR reports. *(Version 1 Complete!)* |
| **Phase 4** | **V2 Module A: Deliveries, IAR & Inventory** | PO Delivery recording (partial & full), IAR workflow, Accepted-only posting gate, Consumable Stock Cards, and Property Registry with Property/Serial numbers. |
| **Phase 5** | **V2 Module B: Issuance & Accountability** | Supply/Equipment Requests, Availability checks, Receiving Office + Accountable Employee assignment, Configurable Approvals, RIS/ICS/PAR generation, Electronic Receipt Acknowledgment, Transfers & Returns with immutable history. |
| **Phase 6** | **V2 Module C: Disposal Management** | End-user unserviceable reporting & surrender, Custodian inspection & evidence uploads, IIRUP/IIRUSP/WMR preparation, Approving Authority authorization gate, Final disposal recording & reports. |
| **Phase 7** | **Integration Testing, Security & Rollout** | End-to-end cradle-to-grave testing (PPMP → Disposal), permission penetration checks, Maker-Checker verification, user manual, and institutional UAT (User Acceptance Testing). |

---

## 11. Potential Design Problems & Recommended Solutions

| # | Potential Problem | Why It Happens | Recommended Solution |
| :-: | :--- | :--- | :--- |
| 1 | **Duplicate Items During APP Consolidation** | Two offices type slightly different names ("A4 Paper" vs. "Bond Paper A4") or a PPMP line gets consolidated twice. | Use a shared `catalog_items` table + enforce a database `UNIQUE(ppmp_item_id)` constraint in `app_ppmp_links`. |
| 2 | **Partial Deliveries & Split Rejections** | A PO orders 10 laptops; supplier delivers 6 first, 1 is defective, 5 are accepted, and 4 arrive later. | Separate `deliveries`, `delivery_items`, and `inspection_acceptance_reports` from `purchase_orders`, tracking `quantity_delivered` vs. `quantity_accepted` per line item. |
| 3 | **Mixed Issuance Requests (Supplies + Equipment)** | An office requests 10 reams of paper (RIS) and 1 printer (ICS) on the same request form. | Keep one `issuance_requests` header, and automatically generate separate `issuances` document records grouped by `document_type` (RIS, ICS, PAR). |
| 4 | **Stock Over-Issuance (Race Condition)** | Two custodians issue the last 5 units of toner at the exact same second. | Wrap stock issuance inside `DB::transaction()` using `lockForUpdate()` on the `inventory_stocks` row before deducting. |
| 5 | **Losing Accountability History on Transfer / Resignation** | Overwriting `employee_id` on the `properties` table erases who previously held the laptop. | Store full history in `property_assignments` (append-only). Update `properties.current_employee_id` only as a quick pointer while never modifying past rows in `property_assignments`. |
| 6 | **One-Person Approval Bottleneck / Policy Mismatch** | Hardcoding "Role 5 approves everything" breaks real university workflows where different officials approve PPMPs, IARs, and Disposals. | Use `user_permissions` + `approval_rules` to assign specific approval scopes to different Role 5 users without adding more than 5 primary roles. |
| 7 | **Future COA Threshold Changes** | COA raised the PPE threshold from ₱15,000 to ₱50,000 in 2022 and could adjust it again. | Store the threshold in `system_settings` and record each property's `item_classification` at acceptance time so historical records never shift retroactively. |
| 8 | **Accidental Deletion of Historical Records** | Users clicking "Delete" on an old employee, unit, or property breaks audit trails. | Disable hard deletes on master & transaction tables; use `is_active` flags / Soft Deletes where safe, and block deletion if linked to transactions. |
| 9 | **Insecure File Uploads** | Malicious files uploaded as "inspection evidence" or accessible via direct public URLs. | Validate MIME types & file sizes (PDF, JPG, PNG only; max size limit), randomize stored filenames inside `storage/app/private`, and stream downloads via permission-checked routes. |

---

## 12. Philippine Government Guidelines & Items Requiring institutional Confirmation

### Official References Used (Not Invented)
- **RA No. 12009 (New Government Procurement Act / NGPA, 2024) & its IRR (2025)** *(reforming RA 9184)*: Governs PPMP preparation, APP consolidation, PhilGEPS transparency, lifecycle/sustainability considerations, and procurement modes for SUCs.
- **COA Government Accounting Manual (GAM) for NGAs (Volumes I & II)**: Defines standard government forms including **IAR**, **RIS**, **ICS**, **PAR**, **Stock Card**, **Property Card**, **PTR** (Property Transfer Report), and **WMR** (Waste Materials Report).
- **COA Circular No. 2022-004 (May 31, 2022)**: Sets the capitalization threshold at **₱50,000.00** (Semi-Expendable Property `< ₱50,000` → ICS; PPE `≥ ₱50,000` → PAR; Consumables → RIS).
- **COA-DBM Joint Circular No. 2024-1 (January 30, 2024 – Revised Manual on the Disposal of Government Properties)**: Governs **IIRUP** (PPE), **IIRUSP** (Semi-Expendable), Disposal Committee inspection/appraisal, COA notification, authorized disposal modes (Public Auction, Transfer without cost, Donation, Sale, Destruction/Condemnation), and derecognition.

### Items Requiring Confirmation with the institution Before Implementation

> [!WARNING]
> To avoid inventing university policies, please confirm the following details with the institution's Procurement Unit, Supply & Property Office, and Administration before we finalize form templates and approval rules:

1. **Multi-Campus Structure:** Should the system track multiple institutional campuses (e.g., Talisay Main, Alijis, Fortune Towne, Binalbagan) under `organizational_units`, with campus-level vs. university-wide APP consolidation and supply custodianship?
2. **Exact Approval Matrix & Signatories:** Which specific institutional officials (e.g., Unit Head, Budget Officer, VP for Administration, University President, BAC Chair, Disposal Committee) approve each transaction type (PPMP, APP, PR, PO, IAR, Issuance, Disposal), and are there peso amount thresholds for delegated approval?
3. **Budget Verification Step:** Does institutional require a Budget Office certification/earmarking check during PPMP review or Procurement Request processing, and if so, which of the 5 roles will perform it initially?
4. **Property Numbering Format:** What exact property numbering convention does institutional currently use (e.g., `WPPRMS-CAMPUS-CAT-YEAR-SEQ` or GAM PPE Account Code format)?
5. **ICS Low-Value vs. High-Value Distinction:** Does the institution's Supply Office separate Low-Value Semi-Expendable items (under ₱5,000) from High-Value Semi-Expendable items (₱5,000 to < ₱50,000) in ICS numbering and reporting?
6. **RA 12009 vs. Legacy Form Templates:** Which exact PPMP, APP, IAR, RIS, ICS, PAR, and IIRUP templates is institutional currently printing/submitting for COA audit?
7. **Electronic Acknowledgment Method:** For receiving issued items, is an authenticated button click (with timestamp, user ID, and IP log) sufficient for the institution, or do they also require re-entering the account password or uploading a scanned signed copy?
8. **Local Environment Choice:** Do you prefer **Laravel Herd** or **XAMPP** on your Mac when we start Phase 0? *(Note: Laravel Herd is much easier and faster for beginners on macOS, paired with DBngin or MySQL.)*

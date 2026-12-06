# WPPRMS Implementation Tasks & Roadmap

Track progress across all 8 phases of the integrated **WPPRMS (Version 1 + Version 2)** build.

---

## Phase 0 — Environment & Integrated Database Foundation ✅ COMPLETE
- [x] Initialize Laravel project at `wpprms/`
- [x] Configure `.env.example` for MySQL (`DB_DATABASE=wpprms`) and `.env` for local preview
- [x] Create all 40 integrated database tables across 5 modular migrations:
  - [x] Core Organization, Employees, 5-Role RBAC, Approval Engine, Documents, Audit Logs, Settings
  - [x] Shared Item Categories & Standardized Item Catalog
  - [x] Version 1: PPMP, Reviews, APP Consolidation, Procurement Requests, Monitoring, Purchase Orders
  - [x] Version 2: Deliveries, IAR, Consumable Stocks, Stock Movements, Property Registry
  - [x] Version 2: Issuance Requests, RIS/ICS/PAR Issuances, Dual Accountability Assignments, Acknowledgments, Returns, Disposal
- [x] Verify fresh migration, full rollback, and re-migration cleanly
- [x] Export standalone MySQL DDL to `docs/schema.sql`

## Phase 1 — Authentication, 5-Role RBAC & Core Admin ✅ COMPLETE
- [x] Build Core Eloquent Models & relationships (including immutable `AuditLog` & `ApprovalLog`)
- [x] Build Shared Services (`AuditService`, `ApprovalService`, `DocumentService`, `NumberGeneratorService`)
- [x] Build RBAC Middleware (`EnsureUserIsActive`, `CheckPermission`) + Maker-Checker (`User::canApproveRecord`)
- [x] Seed exactly 5 primary roles, 67 granular permissions, default COA ₱50,000 threshold, and sample data
- [x] Build Bootstrap 5 master layout, login page, and role-aware dashboard
- [x] Build Core Admin CRUD: Users (+ per-user overrides), Roles, Org Units, Employees, Item Catalog, Settings, Audit Logs
- [x] Write and pass 12 automated PHPUnit tests (`Phase1FoundationTest.php` — 43 assertions)

## Phase 2 — Version 1: PPMP Preparation, Validation, Review & APP Consolidation ⏳ NEXT
- [ ] Create V1 Models (`Ppmp`, `PpmpItem`, `PpmpReview`, `App`, `AppItem`, `AppPpmpLink`)
- [ ] Build PPMP Preparation (Draft, Edit, Submit, Revision tracking) for Requesting Offices
- [ ] Build Checking & Validation + Return-for-Correction loop + Review History for Procurement Unit
- [ ] Build `AppConsolidationService` with duplicate prevention (`UNIQUE(app_id, ppmp_item_id)`)
- [ ] Build APP Approval workflow & Printable PPMP / APP views
- [ ] Write Phase 2 PHPUnit feature tests

## Phase 3 — Version 1: Procurement Requests, Monitoring, PO & Reports ⬜ PENDING
- [ ] Create Models (`ProcurementRequest`, `ProcurementRequestItem`, `ProcurementStatusLog`, `PurchaseOrder`, `PurchaseOrderItem`)
- [ ] Build PR submission linked strictly to approved PPMP/APP balance + Document uploads
- [ ] Build BAC Monitoring timeline & Purchase Order issuance
- [ ] Build V1 Reports & Dashboard charts/statistics
- [ ] Write Phase 3 PHPUnit feature tests

## Phase 4 — Version 2: Deliveries, IAR, Inventory & Property Registry ⬜ PENDING
- [ ] Create Models (`Delivery`, `DeliveryItem`, `InspectionAcceptanceReport`, `InventoryStock`, `StockMovement`, `Property`)
- [ ] Build Delivery recording (supporting partial deliveries per PO)
- [ ] Build `IarAcceptanceService` (accepted-only gate into consumable stock or serialized properties)
- [ ] Build Stock Card ledger viewer & Property Registry with Property/Serial Number assignment
- [ ] Write Phase 4 PHPUnit feature tests

## Phase 5 — Version 2: Issuance Management & Dual Accountability ⬜ PENDING
- [ ] Create Models (`IssuanceRequest`, `IssuanceRequestItem`, `Issuance`, `IssuanceItem`, `PropertyAssignment`, `ReceiptAcknowledgment`, `PropertyReturn`)
- [ ] Build Supply/Equipment Request workflow, Availability check & Configurable approval
- [ ] Build `IssuanceService` with DB transaction row locking (`lockForUpdate`), auto-splitting RIS / ICS / PAR
- [ ] Build Electronic Receipt Acknowledgment & Printable RIS / ICS / PAR forms
- [ ] Build Transfers & Returns preserving immutable `property_assignments` history
- [ ] Write Phase 5 PHPUnit feature tests

## Phase 6 — Version 2: Disposal Management ⬜ PENDING
- [ ] Create Models (`DisposalRequest`, `DisposalItem`)
- [ ] Build End-User Unserviceable Reporting & Surrender workflow
- [ ] Build Custodian Inspection Findings + Private Evidence Photo/Document Uploads
- [ ] Build `DisposalService` enforcing strict Approving Authority authorization gate before `disposed`
- [ ] Build Printable IIRUP / IIRUSP / WMR & Permanent Disposal History reports
- [ ] Write Phase 6 PHPUnit feature tests

## Phase 7 — End-to-End Integration Testing, Security Hardening & UAT ⬜ PENDING
- [ ] Full cradle-to-grave automated test (PPMP → APP → PR → PO → Delivery → IAR → Property → PAR → Transfer → Disposal)
- [ ] Role/permission security audit & Maker-Checker penetration tests
- [ ] Switch local verification to MySQL 8+ and finalize user manual

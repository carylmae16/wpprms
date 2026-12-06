# WPPRMS Procurement Business Logic Enhancements

**System:** Web-Based Procurement Plan, Request, and Monitoring System (WPPRMS)  
**Target Use:** Academic CHED-Related Proof of Concept (POC)  
**Stack Preserved:** PHP 8.5, Laravel 13, Blade, Bootstrap 5, Vanilla JavaScript, Composer, SQLite (Local Dev) / MySQL 8+ (Production)  
**Regulatory & Policy References:** Republic Act No. 12009 (*New Government Procurement Act*) and applicable IRR principles, COA Government Accounting Manual (GAM), COA Circular No. 2022-004 (₱50,000 capitalization threshold), and `docs/WPPRMS_SPEC.md`.

---

## 1. Summary of Enhancements Implemented

| # | Enhancement | Core Problem Solved | Key Files |
|---|---|---|---|
| **1** | **Estimated Price vs. Actual Awarded Supplier Price** | PO creation previously copied PR estimated prices directly without independent awarded prices, award reference, or variance tracking. | `2026_01_01_000008_add_awarded_pricing_and_variance_to_purchase_orders.php`, `PurchaseOrder.php`, `PurchaseOrderItem.php`, `PurchaseOrderController.php`, `DeliveryIarController.php`, `resources/views/procurement/pos/index.blade.php` |
| **2** | **Remaining Procurement Quantity & Budget Control** | PR validation previously checked only against original `consolidated_quantity` without subtracting prior active PRs, locking concurrent requests, isolating offices, or checking budget balances. | `ProcurementAllocationService.php`, `ProcurementRequestController.php`, `routes/procurement.php`, `resources/views/procurement/prs/index.blade.php` |
| **3** | **Strict PPMP Approval Sequence** | `PpmpController::approve()` previously allowed approving directly from `submitted`, bypassing Procurement Unit Checking & Validation, and allowed returning without remarks. | `Ppmp.php`, `PpmpController.php`, `AppConsolidationController.php`, `resources/views/procurement/ppmps/show.blade.php`, `resources/views/procurement/ppmps/index.blade.php` |
| **4** | **Basis of Estimated Unit Cost & Market Research** | Standardized Item Catalog unit costs had no structured pricing reference, supporting document attachment, validity aging check, or price history audit log. | `2026_01_01_000007_add_pricing_references_and_history_to_catalog_items.php`, `CatalogItem.php`, `CatalogItemPriceHistory.php`, `CatalogItemController.php`, `SystemSettingSeeder.php`, `routes/admin.php`, `resources/views/admin/catalog/index.blade.php` |

---

## 2. Database Migrations Added (Non-Destructive & Reversible)

Both migrations were designed to run cleanly on both **SQLite** (local development / automated tests) and **MySQL 8+** (Hostinger production) without deleting or overwriting existing records:

1. **`database/migrations/2026_01_01_000007_add_pricing_references_and_history_to_catalog_items.php`**
   - Adds nullable pricing reference columns to `catalog_items`: `pricing_reference_type`, `pricing_reference_description`, `pricing_source_name`, `price_reference_date`, `price_reviewed_at`, `price_updated_by_user_id`.
   - Creates `catalog_item_price_histories` (`previous_unit_cost`, `new_unit_cost`, `pricing_reference_type`, `pricing_reference_description`, `pricing_source_name`, `price_reference_date`, `updated_by_user_id`, `document_id`, `recorded_at`).
   - Non-destructively inserts configurable system setting `catalog_price_validity_days = 180` via `insertOrIgnore`.
   - Preserves all existing legacy catalog items (flagged as `missing_reference` / "Needs Verification" in the UI).

2. **`database/migrations/2026_01_01_000008_add_awarded_pricing_and_variance_to_purchase_orders.php`**
   - Adds to `purchase_orders`: `award_reference_no`, `award_date`, `estimated_total_amount`, `price_variance`, `exceeds_estimate_justification`, `exception_approved_by_user_id`, `exception_approved_at`.
   - Adds to `purchase_order_items`: `estimated_unit_cost`, `estimated_total_cost`, `price_variance`.
   - Existing `unit_cost` and `total_cost` columns store the **Actual Awarded Unit Price** and **Actual Line Total**, ensuring seamless compatibility with Version 2 Property Management (`properties.acquisition_cost`).
   - Non-destructively backfills historical pre-existing POs where `estimated_total_amount = 0` so legacy audit totals remain intact.

---

## 3. Detailed Business Logic & Security Rules

### 3.1 Catalog Pricing References & Market Research (Enhancement 4)
- **Allowed Reference Types:** `supplier_quotation`, `market_research`, `historical_procurement`, `ps_dbm`, `other_documented`.
- **Supporting Document Security:** Stored privately on Laravel's `local` disk (`storage/app/private`) via `DocumentService` with UUID filenames, strict MIME validation (`pdf, jpg, jpeg, png`), and 10 MB max file size. Downloads route through `GET /catalog/{catalogItem}/documents/{document}` protected by `auth`, `active`, `permission:catalog.view`, and strict ownership verification (`documentable_type === CatalogItem::class && documentable_id === $catalogItem->id`).
- **Price History & Historical Cost Immutability:** Creating or updating a catalog item's price or pricing reference appends an immutable `CatalogItemPriceHistory` record. Existing `ppmp_items`, `app_items`, `procurement_request_items`, and `purchase_order_items` store their own snapshot values and are never retroactively altered.
- **Validity Flagging:** Items without a reference type/date are flagged **Needs Verification** (`missing_reference`); items whose `price_reference_date` is older than `catalog_price_validity_days` (default: 180 days, configurable in Admin Settings) are flagged **Outdated** (`outdated`); recent documented items are flagged **Verified** (`verified`).
- **RBAC:** End-Users (`catalog.view`) can view references, history, and download non-confidential supporting documents, while only roles with `catalog.create` / `catalog.edit` can modify catalog prices.

### 3.2 Strict PPMP Approval Sequence (Enhancement 3)
- **Enforced Workflow:** `Draft → Submitted → Checked/Validated → Approved → Consolidated into APP`.
- **No Bypass Allowed:** `PpmpController::approve()` strictly requires `$ppmp->status` to be `validated` (or `reviewed`). Submitting a direct POST request to approve a `submitted`, `draft`, or `returned` PPMP is rejected server-side with a validation error, and the Approving Authority UI hides the approval form while status is `submitted`.
- **Mandatory Return / Rejection Remarks:** Returning (`decision=returned`) or rejecting (`decision=rejected`) requires non-empty `remarks` server-side (`required_if`), increments `revision_no`, and records an immutable `PpmpReview` + `AuditLog` entry.
- **Re-validation After Resubmission:** Returned PPMPs can be edited and resubmitted to `submitted`, and must pass Procurement Unit checking & validation again before approval.
- **Maker-Checker & Office Isolation:** Users cannot validate or approve PPMPs they prepared (`prepared_by_user_id === $user->id`). `requesting_office` users can only create, view, edit, delete, or submit PPMPs belonging to their assigned `organizational_unit_id`. Approved and consolidated PPMPs are locked from editing.
- **APP Consolidation Guard:** `AppConsolidationController::consolidate()` exclusively selects `PpmpItem` rows whose parent PPMP has `status = 'approved'`.

### 3.3 Remaining Procurement Quantity & Budget Control (Enhancement 2)
- **Reserving vs. Releasing PR Statuses** (`ProcurementAllocationService`):
  - **Reserving (counted once):** `submitted`, `under_review`, `approved`, `bac_processing`, `po_issued`, `partially_delivered`, `completed`.
  - **Releasing (immediately restores balance):** `cancelled`, `rejected`.
  - **Non-reserving:** `draft`.
- **No Duplicate Deductions:** Because `committed_quantity` aggregates active `procurement_request_items` once across all reserving PR statuses, progressing a PR from `submitted → approved → bac_processing → po_issued` never double-deducts quantities.
- **Office-Level Allocation Isolation:** Even after multiple offices' PPMP items are merged into a single consolidated `app_items` row, each office's link in `app_ppmp_links` retains its own `ppmp_item_id` and `organizational_unit_id`. Server-side checks abort with `403 Forbidden` if a `requesting_office` user attempts to submit a PR against another office's link.
- **Concurrency Locking:** PR creation, PR approval, and PO creation execute inside `DB::transaction()` with row-level `lockForUpdate()` on the target `ppmp_items` and `budget_allocations` records.
- **Office Budget Allocation Control:** When an office has a `BudgetAllocation` for the fiscal year, PR and PO submissions validate against remaining office budget (counting actual PO totals for ordered items + estimated costs for unordered PR items, never double-counting).
- **Separate Partial Purchases & Partial Deliveries:** `ProcurementAllocationService` tracks `committed_quantity` (PRs), `ordered_quantity` (POs), and `delivered_quantity` (accepted IARs) independently. Multiple partial POs can be issued against one PR up to `quantity_requested`, and multiple partial deliveries can be accepted against one PO up to `quantity_ordered`.

### 3.4 Estimated Price vs. Actual Awarded Supplier Price & Property Handoff (Enhancement 1)
- **Independent Awarded Prices:** `PurchaseOrderController::store()` requires explicit `awarded_unit_prices[<pr_item_id>]` (> 0), `supplier_name` (never auto-selected), and `award_reference_no` (e.g., NOA or BAC Resolution No.).
- **Variance Formula:** `price_variance = estimated_total_amount - total_amount`.
  - Positive (`> 0`): **Favorable** (savings — e.g., Est ₱9,600 vs. Actual ₱9,200 = **Favorable ₱400.00**).
  - Negative (`< 0`): **Unfavorable** (exceeds planning estimate / ABC).
- **Above-Estimate Exception Control:**
  - If actual awarded total exceeds remaining office `BudgetAllocation`: strictly rejected.
  - If actual awarded total exceeds the PR estimated amount / ABC: rejected unless a written `exceeds_estimate_justification` is provided, in which case the PO is held as `pending_exception_approval` (deliveries are blocked!) until an `Approving Authority` (`po.approve` + Maker-Checker) approves or rejects via `POST /procurement/purchase-orders/{po}/approve-exception`.
- **Version 2 Property Management Integration:** When `DeliveryIarController::acceptIar()` accepts delivered equipment, `Property::acquisition_cost` is populated from `$poItem->unit_cost` (**Actual Awarded Unit Price**), NOT `estimated_unit_cost`, and COA Circular 2022-004 classification (`PAR` ≥ ₱50,000 vs. `ICS` < ₱50,000) is evaluated against that actual awarded unit price.

---

## 4. Institutional Policies Requiring Confirmation (Do Not Assume)

The following governance rules are implemented with safe, configurable defaults and should be confirmed with the target institution's (e.g., CHMSU) BAC / Finance / Administration prior to production adoption:

1. **Above-ABC Purchase Order Exception Policy:** Under RA 12009 / traditional Philippine government procurement rules (cf. RA 9184/RA 12009 ABC ceiling principles), bid prices exceeding the Approved Budget for the Contract (ABC) are ordinarily disqualified and require re-bidding or a Supplemental PPMP/APP rather than an exception approval. WPPRMS currently blocks automatic issuance and requires written justification + Approving Authority exception approval if an institutional rule permits it; confirm whether CHMSU requires a strict hard block with zero exception path.
2. **Catalog Price Validity Window (`catalog_price_validity_days`):** Defaulted to **180 days** (6 months) in `system_settings`. Confirm the exact institutional market-research refresh interval (e.g., 90, 180, or 365 days).
3. **Quotation Count Requirement:** WPPRMS intentionally does not hardcode a mandatory 3-quotation rule across all items (as PS-DBM items, repeat orders, or small-value thresholds differ by mode under RA 12009 IRR). Confirm if specific procurement modes require multiple uploaded quotations.
4. **Approving Authority Delegation Tiers:** Single-step Approving Authority (`ppmp.approve`, `app.approve`, `pr.approve`, `po.approve`) is seeded by default via `approval_rules`. Confirm exact peso thresholds for Campus Director vs. VP for Administration & Finance vs. University President.
5. **Approved PPMP Formal Revision Workflow:** Approved and consolidated PPMPs are currently locked from editing. Confirm whether mid-year changes must be filed strictly as a separate Supplemental PPMP or via an unlocked formal revision request.

---

## 5. Local Database Reconciliation Findings

Inspection of the existing local `database/database.sqlite` database after applying migrations `000007` and `000008`:
- **Catalog Items:** 5 existing seeded items preserved untouched; all 5 are cleanly flagged as **Needs Verification** (`missing_reference`) so real quotations/references can be added without fabricating historical records.
- **PPMPs:** `PPMP-2026-0001` (`consolidated`) and `PPMP-2026-0002` (`submitted`) preserved untouched.
- **APP-PPMP Allocations:** 2 existing links (`id=1`: 2/2 committed & delivered; `id=2`: 50/50 committed & delivered) show **zero inconsistencies** (`has_inconsistency = false`).
- **Purchase Orders:** `PO-2026-0001` (`fully_delivered`, ₱128,000.00) safely backfilled with `estimated_total_amount = 128000.00`, `price_variance = 0.00`.

---

## 6. Automated Regression Test Results

Executed via isolated `:memory:` SQLite (`phpunit.xml`) — **42 tests, 42 passed, 348 assertions, 0 failures, 0 errors**:
- `Tests\Feature\Example` (1 passed)
- `Tests\Unit\Example` (1 passed)
- `Tests\Feature\Phase1Foundation` (10 passed — RBAC, 5 roles, Maker-Checker, audit log immutability, COA Circular 2022-004)
- `Tests\Feature\WorkflowModules` (5 passed — end-to-end modules, disposal authorization, PAR e-acknowledgment, master references, budgets, print views)
- `Tests\Feature\ProcurementEnhancements` (**25 new tests passed** — covering all 4 enhancements, edge cases, concurrency locking, office isolation, RBAC/IDOR protection, and V2 Property actual acquisition cost integration)

---

## 7. POC Demonstration Scenarios & Recommended Screenshots

1. **Scenario A — Item Catalog Pricing Basis & Document Security:**
   - Log in as `procurement@wpprms.local`, open **Item Catalog**, show the "Needs Verification" badges on legacy items, update `SUP-0001` with a Supplier Quotation PDF & date, and inspect the **Pricing Reference & History** modal.
   - Log in as `enduser@wpprms.local`, open **Item Catalog**, confirm End-User can view references & download the PDF but has no Edit button.
2. **Scenario B — Strict PPMP Approval Sequence:**
   - Log in as `approver@wpprms.local`, open `PPMP-2026-0002` (status: `submitted`), show the **"Awaiting Validation"** lock banner (no Approve button!).
   - Log in as `procurement@wpprms.local`, attempt to return without remarks (blocked), then return WITH remarks (`v2`), have `enduser@wpprms.local` resubmit, have `procurement@wpprms.local` validate, and finally have `approver@wpprms.local` approve.
3. **Scenario C — Remaining Quantity & Budget Control:**
   - Create an approved 100-ream allocation; submit PR #1 (40 reams → 60 remaining), PR #2 (30 reams → 30 remaining), attempt PR #3 (40 reams → rejected with clear server error!). Cancel PR #2 and show remaining balance instantly restored to 60.
4. **Scenario D — Actual Awarded Price Variance & Property Acquisition Cost:**
   - Issue a PO for 40 reams (Est. ₱240 = ₱9,600) with Award Ref `NOA-2026-010` and Actual Awarded Unit Price ₱230 (Actual ₱9,200) → show **Favorable ₱400.00** variance while original PPMP/PR stay ₱9,600.
   - Issue a PO for a Desktop Computer (Est. ₱58,000) awarded at ₱48,500 → accept IAR as `custodian@wpprms.local` → show Property Registry displaying **Actual Acq. Cost: ₱48,500.00** and COA form **ICS**.

---

## 8. Pre-Commit GitHub & Pre-Deployment Hostinger Checklists

### GitHub Checklist (Before Pushing)
- [ ] Confirm `.env`, `database/database.sqlite`, `storage/app/private/*`, `vendor/`, and `node_modules/` are ignored by `.gitignore`.
- [ ] Verify no real passwords, API keys, or production DB credentials appear in tracked files.
- [ ] Run `php artisan test --testdox` and confirm 100% pass (42/42 tests).
- [ ] Tag/label commits clearly by enhancement phase for CHED POC GitHub evidence.

### Hostinger Deployment Checklist (Before Going Live)
- [ ] Back up the Hostinger MySQL database before running migrations.
- [ ] Confirm `.env` on Hostinger has `APP_ENV=production`, `APP_DEBUG=false`, `DB_CONNECTION=mysql`, and valid MySQL credentials.
- [ ] Ensure `storage/app/private` and `storage/logs` are writable by the web server and NOT publicly accessible via URL.
- [ ] Run `php artisan migrate --force` (NEVER `migrate:fresh` or `migrate:reset` in production!).
- [ ] Run `php artisan config:cache`, `php artisan route:cache`, and `php artisan view:cache`.
- [ ] Verify all 5 roles can log in, upload/download a private catalog pricing PDF, and complete a full PPMP → APP → PR → PO → IAR → Property test cycle.

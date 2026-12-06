# WPPRMS Master Specification

## 1. System Identity
- **System Name:** Web-Based Procurement Plan, Request, and Monitoring System (WPPRMS)
- **Architecture:** Single integrated **Laravel (PHP) + MySQL + Blade + Bootstrap 5** web application.
- **Core Principle:** Version 2 is an extension of Version 1 inside the **same application, database, authentication system, user accounts, and transaction records**.

## 2. Version 1 — Procurement Management
- **A. PPMP Preparation:** Requesting offices prepare, submit, view, and revise PPMPs.
- **B. Checking & Validation:** Procurement Unit reviews submissions, identifies errors, returns for correction, and logs validation results.
- **C. Review:** Authorized Procurement personnel verify procurement data and maintain review history.
- **D. APP Consolidation:** Consolidate approved PPMPs into the APP, prevent duplicates (`UNIQUE` constraint per APP/PPMP item), and generate APP reports.
- **E. Procurement Request:** Offices submit procurement requests linked directly to approved PPMP & APP entries with supporting documents.
- **F. Procurement Monitoring:** Track milestones (BAC processing, posting, award, Purchase Orders) with office visibility.
- **G. Reports & Dashboard:** PPMP, APP, PR summaries, status counts, and printable/downloadable reports.

## 3. Version 2 — Inventory, Issuance & Disposal
- **A. Inventory Management:** Record PO deliveries (full/partial), inspection & acceptance (IAR), accept-only gate into stock/property, classify consumables vs. semi-expendable/PPE, assign property & serial numbers, maintain immutable Stock Card ledger and reports.
- **B. Issuance Management:** Office requests, custodian availability check, dual accountability (**Organizational Unit + Individual Accountable Employee**), configurable approval, RIS / ICS / PAR document generation, electronic receipt acknowledgment, and **immutable** assignment/transfer/return history.
- **C. Disposal Management:** End-user reporting & surrender of unserviceable items, custodian inspection findings & uploaded evidence, mandatory Approving Authority authorization gate (never marked disposed without authorization), final disposal execution (IIRUP / IIRUSP / WMR), and permanent disposal history.

## 4. Five Initial Primary Roles (RBAC)
1. **System Administrator** — Users, roles/permissions, org units, employees, settings, audit logs. *(Must NOT automatically approve transactions.)*
2. **Requesting Office / End-User** — PPMPs, PRs, monitoring, supply/equipment requests, receipt acknowledgment, accountable employee holder, unserviceable reporting/surrender.
3. **Procurement / BAC Personnel** — PPMP validation/review, APP consolidation, PR/PO monitoring, BAC docs. *(Procurement Unit vs. BAC Secretariat sub-permissions configurable per user.)*
4. **Supply & Property Custodian** — Deliveries, IARs, inventory/property numbers, issuance (RIS/ICS/PAR), returns/transfers, disposal inspection & execution after authorization.
5. **Approving Authority** — Configurable approval scopes across procurement, IAR, issuance, and disposal with Maker-Checker separation (creator cannot approve own transaction).

## 5. Official Philippine Government Guidelines Referenced
- **RA No. 12009 (New Government Procurement Act, 2024) & IRR (2025)**
- **COA Government Accounting Manual (GAM) for NGAs (Volumes I & II)**
- **COA Circular No. 2022-004** (₱50,000 capitalization threshold: Consumable → RIS, Semi-Expendable < ₱50,000 → ICS, PPE ≥ ₱50,000 → PAR — configurable in `system_settings`)
- **COA-DBM Joint Circular No. 2024-1** (Revised Manual on the Disposal of Government Properties: IIRUP, IIRUSP, WMR, Disposal Committee & authorized modes)

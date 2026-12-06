# WPPRMS Documentation Index

Welcome to the `docs/` folder for the **Web-Based Procurement Plan, Request, and Monitoring System (WPPRMS)**.

| File | Purpose |
| :--- | :--- |
| [`../README.md`](../README.md) | Project overview, features, roles, tech stack, installation guide, and verified test results. |
| [`../SYSTEM_DOCUMENTATION.md`](../SYSTEM_DOCUMENTATION.md) | Comprehensive system documentation covering MVC architecture, RBAC, business rules, schema, security, and testing. |
| [`WPPRMS_SPEC.md`](WPPRMS_SPEC.md) | Master project specification: Version 1 & Version 2 scope, 5 primary roles, RBAC rules, tech stack, and security requirements. |
| [`ARCHITECTURE_BLUEPRINT.md`](ARCHITECTURE_BLUEPRINT.md) | System architecture blueprint, ERDs, permission matrix, integrated V1/V2 workflows, and Philippine government accounting guidelines. |
| [`PROCUREMENT_ENHANCEMENTS.md`](PROCUREMENT_ENHANCEMENTS.md) | Detailed documentation of procurement governance controls (pricing references, strict PPMP sequence, remaining quantity/budget control, actual awarded PO pricing, and V2 integration). |
| [`schema.sql`](schema.sql) | Reference **MySQL 8+ (InnoDB)** SQL script for the core integrated schema (use `php artisan migrate` to apply all migrations including enhancements). |
| [`TASKS.md`](TASKS.md) | Implementation checklist tracking milestone progress across project phases. |
| [`prototype/wpprms-prototype.html`](prototype/wpprms-prototype.html) | Standalone Bootstrap 5 UI reference prototype. |

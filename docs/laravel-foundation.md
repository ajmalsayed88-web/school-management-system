# Laravel Enterprise Foundation

## Purpose

Introduce a Laravel backend for the existing multi-school management system without replacing or disrupting the current GitHub Pages website or its management demo.

## Preservation rules

- Keep `index.html` and `management-demo.html` unchanged during foundation work.
- Do not connect production users to the new backend until migration and acceptance tests pass.
- Treat browser localStorage data as source data to preserve; never overwrite it during development.
- Build on this feature branch and review changes before merging into `main`.
- Do not deploy a backend or configure paid hosting as part of this phase.

## Proposed technical direction

- Backend: Laravel (exact supported major version to be confirmed against the available PHP runtime).
- Database: PostgreSQL.
- API: versioned REST endpoints.
- Authentication: Laravel authentication with Sanctum considered for the separate frontend.
- Tenancy: authenticated-user-derived school context, branch-aware authorization, and PostgreSQL Row-Level Security as defense in depth.
- Files: private storage with authorization checks.
- Hosting: managed cloud hosting, selected only after requirements and cost review.

## Enterprise tenancy requirements

1. A common login flow identifies the user's approved school and assigned branch from server-side records.
2. A school applicant remains pending until Super Admin approval.
3. Every school-owned record is scoped to a school; branch-specific records are also scoped to a branch where applicable.
4. The client must never choose or override its trusted school context.
5. School owners manage only their own school and branches.
6. Branch staff are restricted to their assigned branches and permissions.
7. Super Admin cross-school access is separately authorized and audited.
8. Suspension blocks access without deleting school data.

## Phased delivery plan

### Phase 0 — Foundation and verification
- Confirm repository state and protect the existing pages workflow.
- Confirm PHP, Composer, and Laravel version requirements.
- Establish backend directory and local setup instructions.
- Add automated checks before adding business modules.

### Phase 1 — Platform identity and tenancy
- Schools, school applications, approval statuses, branches, users, roles, and permissions.
- Common login and Super Admin approval workflow.
- Automated tests for cross-school and cross-branch isolation.

### Phase 2 — Student and admission records
- Permanent school-scoped student identifiers.
- Admissions, student profiles, class/session enrollment, and branch transfer history.
- Import rehearsal using copies of existing data.

### Phase 3 — Academics and attendance
- Classes, sections, subjects, sessions, attendance, and promotion history.

### Phase 4 — Finance
- Fee structures, discounts, invoices, payments, expenses, balances, and defaulter reports.
- Immutable financial history with audited corrections.

### Phase 5 — Examinations and reports
- Exams, mark entry, grade scales, DMCs, certificates, and result summaries.

### Phase 6 — Remaining modules and transition
- Staff, library, transport, timetable, settings, and remaining reports.
- Reconciliation, backup/restore testing, user acceptance, and controlled cutover.

Each phase must be built, tested, reviewed, and accepted before the next phase proceeds.

## Data migration safeguards

- Export and preserve copies of all existing browser storage collections before any migration.
- Do not assume browser localStorage is a central or complete database.
- Reconcile record counts, relationships, fee totals, outstanding balances, attendance, and exam calculations.
- Run trial imports into a non-production database.
- Maintain a rollback plan and test restoration from backup.

## Current status

This document records the initial implementation direction only. No backend code, database, hosting, migration, or production deployment is included in this commit.

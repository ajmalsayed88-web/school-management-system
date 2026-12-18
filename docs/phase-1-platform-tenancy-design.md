# Phase 1 — Platform Identity and Multi-School Tenancy Design

**Status:** Phase 1 schema and model foundation added on `laravel-enterprise-foundation`. Authentication, approval workflows, authorization middleware, and PostgreSQL RLS are not implemented yet.

## Goals

- One common sign-in entry point.
- A school is not selectable or trusted from a browser-supplied `school_id`.
- New school applications require Platform Super Admin approval before the school becomes active.
- A school owner can manage their own school and branches.
- Branch-scoped staff can access only their assigned branch.
- Suspension blocks access without deleting school data.
- Every sensitive action is auditable.

## Proposed domain model

### 1. `schools`

Platform-level tenant record.

- `id`: primary key.
- `name`, `slug`: required; slug unique across the platform.
- `status`: `pending`, `active`, `suspended`, or `rejected`.
- `approved_at`, `approved_by`: nullable approval metadata.
- `suspension_reason`, `rejection_reason`: nullable explanatory fields.
- timestamps and soft-delete policy to be decided before implementation.

A school is not active until approved by a Platform Super Admin. Rejected or suspended schools retain their records.

### 2. `school_applications`

An application and its review history.

- `id`, `school_id` (nullable until a school record is created), applicant name, email, contact details, proposed school name, and submitted details.
- `status`: `pending`, `approved`, or `rejected`.
- `reviewed_by`, `reviewed_at`, `decision_reason`.
- timestamps.

The approval workflow must prevent an applicant from approving their own application. Approval and rejection must be authorized server-side and recorded.

### 3. `branches`

- `id`, `school_id`, name, code, address/contact details, `is_active`, timestamps.
- Unique branch code within a school.
- A branch always belongs to exactly one school.

### 4. `school_user` membership

A user account is platform-wide so the same email can use the common login. Membership grants access to a particular school.

- `user_id`, `school_id`, role, optional `branch_id`, active flag, timestamps.
- A membership's branch, when present, must belong to the same school.
- School owners may have school-wide scope; branch staff must have an assigned branch.
- Database constraints and application validation must prevent cross-school branch assignments.

Initial roles: `school_owner`, `school_admin`, `principal`, `accountant`, `teacher`, `receptionist`, `librarian`, `transport_manager`, and `staff`.

Platform Super Admin is a separate platform-level privilege, not a school membership role. Its assignment must be controlled and audited. Accounts are provisioned privately by a trusted operator, never through public registration.

### 5. `audit_logs`

Append-only records for security- and business-sensitive actions.

- actor, action, target type/id, school and optional branch context, reason, safe metadata, timestamp.
- Do not store passwords, tokens, or other secrets.
- Normal application roles must not be able to edit or delete audit history.

## Authorization and tenant isolation rules

1. Resolve the authenticated user's active membership on the server. Never trust a submitted school or branch identifier as proof of access.
2. Verify the school is active before allowing school-management access.
3. Verify the requested branch belongs to that school and is within the user's assigned scope.
4. Enforce authorization in backend middleware/policies/services, not only in the interface.
5. Platform Super Admin cross-school actions require a dedicated permission and audit event.
6. Apply `school_id` to every school-owned table; add `branch_id` where the record is branch-scoped.
7. PostgreSQL Row-Level Security is defense in depth, not a replacement for application authorization. Its policy design and transaction-scoped tenant context must be tested before production.
8. Never expose private school files through public storage URLs without authorization.

## Login and application flow

1. Applicant submits a school application.
2. Application remains pending; no school-management access is granted.
3. Platform Super Admin reviews and approves or rejects with a reason.
4. On approval, the school becomes active and the owner membership is activated.
5. User signs in through one common login page.
6. The backend resolves the user's permitted school/branch context and routes them to the correct dashboard. If the user has multiple memberships, the backend may present only those authorized memberships after authentication; it must not expose a public list of schools.
7. Suspension disables access while preserving school, student, financial, and audit records.

## Required automated tests before acceptance

- Pending applicants cannot enter school management.
- Only Platform Super Admin can approve, reject, or suspend a school.
- An applicant cannot approve their own application.
- A suspended school blocks all ordinary members.
- A user from School A cannot read or change School B records by changing request IDs.
- A branch user cannot access another branch in the same school.
- A branch cannot be assigned to a membership from another school.
- School owners can access authorized branches and consolidated school reports.
- Audit events are written for approvals, rejections, suspensions, membership/role changes, and sensitive administrative actions.
- Common login does not grant access merely because a user knows a school ID or slug.

## Implementation sequence

1. Confirm this design and resolve open decisions (especially owner creation, multiple school memberships, and platform-admin provisioning).
2. Add migrations and models with database constraints.
3. Add authorization services, policies, and middleware.
4. Add application review and school approval workflows.
5. Add authentication endpoints and login tests.
6. Test against PostgreSQL, including tenant-isolation and RLS tests.
7. Review the changes before merging or deploying.

## Explicitly out of scope at this stage

- Production database creation or connection.
- Hosting, billing, or deployment.
- Importing or modifying existing browser localStorage data.
- Changing the existing `index.html` or `management-demo.html`.
- Building student, fee, attendance, or examination modules before the platform tenancy foundation is accepted.

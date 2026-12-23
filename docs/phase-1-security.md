# Phase 1A — security baseline (review only)

Audit tracker: SL-001 (partial: source configuration), SL-002, SL-003 (partial: users and academic routes), SL-004, SL-005. This PR is **not complete tenant isolation**. No merge/deploy.

## Changes
- Required environment configuration, explicit JWT issuer/type/expiry and access-token lifetime (15 minutes).
- Active account, role, school and password-version validation on each protected request. Legacy tokens will be invalidated. Existing password changes invalidate both token types.
- Users: scope list/read/admin operations by school and role. Self profile only permits safe fields. School admins manage teacher/student accounts only; super admin may manage across schools. Self password change requires current password and ignores no foreign user IDs.
- School, class, section and academic calendar ownership checks; academic year fallback scoped to school. Class/section school/year/class reassignment restricted. Academic mutations require super/client admin.
- Frontend refresh: one shared in-flight refresh, no recursion on auth endpoints, no bearer token to unrelated origins. Logout clears refresh token; password changes log out.
- Configurable CORS, generic unhandled error responses; guarded legacy demo initializer.

## Before any staging deployment
1. Set DB_HOST, DB_PORT (optional), DB_NAME, DB_USER, DB_PASSWORD, JWT_SECRET (cryptographically random, >=32 bytes), CORS_ALLOWED_ORIGINS (comma-separated list incl. exact staging origin). Do not use production DB or credentials.
2. Coordinate rotation of previously committed credentials/keys; history still contains them. Remove legacy demo credentials from real environments and review old logs. Do not run init_schema.sql on an existing database: it drops schoollive_db. Point document root at api/public; deny direct config/vendor/SQL/script access. No history rewriting performed.
3. Provision separate synthetic School A and School B with client_admin, teacher, student; assign class and year for each, plus a super_admin. Do not use real student data.
4. Review PHP lint / security test and Angular build in CI. PHP and frontend dependencies not available in the audit workspace; DB integration tests not executed locally.

## Deepak manual acceptance (all Pending)
| Case | Steps | Expected |
| --- | --- | --- |
| JWT-1 | Login as A teacher, call own protected API with access token; then send refresh token as bearer | Access works; refresh bearer returns 401 |
| JWT-2 | Submit access token at refresh endpoint; wait for expiry and refresh valid token | Access rejected at refresh; valid refresh succeeds |
| JWT-3 | Disable fixture user/change role or school via controlled DB/admin tooling and reuse prior access/refresh | Both rejected |
| JWT-4 | Change own password, try old session and log in with new password | Old session rejected; new login succeeds |
| JWT-5 | Send different userId to password-change route | 403; no password modification |
| USER-1 | A admin lists users with and without role/active filters, requests B school | Only A non-superadmin users; B filter denied |
| USER-2 | A admin tries get/update/delete B user; teacher/student attempts another user's profile/update | Denied; no data or mutation |
| USER-3 | A admin creates A teacher/student, then attempts super-admin role or B school | Only legitimate create succeeds |
| USER-4 | Student edits own contact, then sends role_id/school_id/password/is_active in generic update | Contact succeeds; protected fields rejected |
| SCHOOL-1 | A users retrieve own school, then B school and B user school | Own succeeds; B denied |
| CLASS-1 | Unauthenticated class ID lookup; A admin opens/edits/deletes B class or section | 401/403; B unchanged |
| CLASS-2 | Create A section with B class/year or B school; edit own section to other class/year; legitimate same-school create | Foreign associations denied; own succeeds |
| YEAR-1 | School A with no active year and B active year; login A, create/update/delete B year or holiday | No B year in A claims; foreign changes denied |
| UI-1 | Expired access token triggers two concurrent API calls; invalidate refresh token and retry | One refresh; both succeed or both fail, no request hang; login on failure |
| UI-2 | Attempt incorrect login, log out then reload, change password with short/valid values | No refresh recursion; no retained refresh; validation consistent |
| CORS-1 | Allowed and disallowed Origin requests | Only configured origin receives ACAO |
| ERROR-1 | Trigger synthetic server fault | No file paths in unhandled response |

## Remaining blocking work
Student/employee/attendance/fee authorization and linked-record ownership; predictable admission/reset passwords and missing student reset implementation; login rate limiting; refresh rotation/server-side revocation on logout; localStorage/XSS risk; existing demo SQL and safe migrations; detailed DB integration/negative tests; review controller-specific error disclosures; fee academic-year key; full CI/manual validation. Do not merge until accepted by Deepak and staging regression passes.

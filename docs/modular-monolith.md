# Modular monolith migration — batch 1

## Implemented
- Split the routing registry into nine domain modules: Authentication, Academics, Dashboards, Students, Employees, Users, Schools, Attendance and Fees.
- Keep HTTP dispatch, authentication and authorization enforcement in the common router/middleware.
- Preserve all 103 existing endpoints, HTTP methods, authorization metadata and legacy fee aliases. The Schools endpoints now use the module controller; existing controller/model class names remain compatibility adapters.
- Schools is the reference vertical slice: HTTP controller -> service (authorization/use cases) -> injectable repository interface -> PDO repository. Domain service tests use an in-memory fake without a database.
- All route contracts are snapshotted from pre-migration main, with the intentional Schools handler namespace change. No schema changes, frontend API URL changes, dependency additions or deployment steps.

## Next migration batches
1. Students/Employees: enrollment and user-creation services with a shared PDO transaction and tenant-aware linked records; fix deterministic credentials and reset flow.
2. Authentication/Users: session lifecycle and credential policies with tests.
3. Academic/Attendance: tenant-aware use cases and query boundaries.
4. Fees: transactional ledger/payment operations, idempotency, ownership and reconciliation.
5. Infrastructure: incremental migrations, isolated MySQL integration tests, backup/restore, observability, load tests.
6. Consolidate shared abstractions when multiple real modules use them; avoid empty scaffolding or mandatory caching/queues without measured need.

Legacy controllers/models still implement the other eight domains. The route registry split alone is not a full migration, security certification or proof of scalability. Existing missing student reset implementation is unchanged. Do not deploy before environment configuration, credential rotation, synthetic integration and acceptance tests.

## Batch 2 — Student admission vertical slice
- Admission controller delegates to StudentAdmissionService and an injected admission repository. Student and user models use the same PDO connection, so account and student inserts, generated username update and final read happen in one transaction.
- Validate school, academic year, class and section ownership before creating any account. No fallback to global academic year 1.
- Preserve the existing response shape and username format; generate an independent random initial password. Full activation/reset expiry and forced change remain open; don't deploy with unrotated legacy credentials.
- SQLite memory fixture exercises commit, rollback, tenant/class/year rejection, role checks and hashed random passwords. It tests the real repository SQL with a minimal schema but does not replace MySQL integration and frontend acceptance testing.

## Batch 3 — Employee provisioning vertical slice
- Employee create delegates to a service and PDO-backed repository. Account insert, employee insert, final username update and employee read share one transaction; failed employee insert or finalization rolls back both records.
- Require an administrator with a school, a current active academic year scoped to that school, and the teacher role. No global year fallback. Preserve the existing generated username and credential response fields but use independent random initial passwords and flag first login.
- SQLite fixture exercises real inserts, tenant/year/role negatives, rollback on employee insert and username update, and password hashing. No production database or schema changes.
- Legacy employee update/delete/read and reset remain outside this slice. Deterministic employee reset, student reset, credential expiry/forced-change, MySQL integration and broader authorization remain release blockers.

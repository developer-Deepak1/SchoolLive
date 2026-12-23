# Phase 1C — student and employee mutation authorization (SL-003 partial)

Student and employee write endpoints require administrator roles rather than just any authenticated account. Employee creation only accepts the teacher role, matching the existing UI. An employee's linked user must belong to the current school and be manageable under the user policy before edit, delete or password reset; employee role changes through generic updates are blocked.

Nine database-free route checks were added. Before release, test role/tenant negatives and legitimate administrator operations with two synthetic schools. Student linked-record validation, teacher/student read scoping, the missing student password reset implementation, safe initial/reset credentials, attendance and fee ownership remain open. This is a partial fix, not complete resource authorization.

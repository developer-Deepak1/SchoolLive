# Phase 1B — safe API error responses (SL-009)

The common Response error path now suppresses controller-supplied messages and payloads for server errors. Uncaught exceptions use the same envelope and include a random correlation ID, also logged server-side. Client validation responses (4xx) are unchanged.

Verification: database-free checks cover redaction, status preservation, unique references, and validation details. CI and a synthetic database-failure integration scenario are required before release. Existing model/controller logs may still include sensitive details; restrict log access and review their content separately. No production configuration or deployment is performed by this change.

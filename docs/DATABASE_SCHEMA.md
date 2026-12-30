# Database schema

| Tables | Responsibility |
| --- | --- |
| branches, users | Configured locations, staff identities, one unique nullable branch assignment per account |
| categories, materials | Catalogue organization, descriptions, units, ordering and active flags |
| requests, request_items, request_logs | Request header, historical lines, decisions, transitions and balance closures |
| dispatches, dispatch_items | Dispatch metadata and per-line quantities |
| receipts, receipt_items, delivery_issues | Immutable acknowledgements, reconciliation and issue resolution |
| reference_sequences | Atomic yearly reference allocation |
| notifications, audit_logs, settings | Operational inbox, audit trail and configuration |
| jobs, failed_jobs, job_batches | Database queue and failed delivery handling |
| sessions, password_reset_tokens, cache, cache_locks | Authentication and scheduling support |

The migrations are the authoritative schema. Use InnoDB for FK and transaction support in production.

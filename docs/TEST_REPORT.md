# SupplyDesk verification and handover

## Release candidate

The local application is available at <http://127.0.0.1:8000/login>. It has development branches and catalogue materials, but no pre-created credentials. Use the interactive account initialization in [README](../README.md). This is not a claim that the company's hosting account has been validated.

| Area | Observed result |
| --- | --- |
| Automated feature tests | **15 tests, 183 assertions passed** on PHP 8.2.12 / SQLite. The same suite passed on PHP 8.4.12 / isolated MariaDB 10.4.32. |
| Schema | All migrations and the development seed ran on SQLite and MariaDB. No live data was used. |
| Authorization | Tests covered branch access boundaries, staff-only actions, report exports, inactive accounts, login throttling, reset token reuse, notification ownership and queued-recipient revalidation. |
| Request workflow | Covered draft/edit, duplicate submission, pending cancellation, quantity bounds, partial approval/dispatch, receipts, discrepancy resolution, rejected requests, balance closure and document authorization. |
| Concurrent dispatch | Two PHP workers submitted three units each against one five-unit approval. MariaDB persisted one dispatch, rejected the competing dispatch, and retained the correct partial status. |
| Reporting | Verified branch/date filters, PDF download, a branded Excel workbook with numeric quantities, and filtered request-list export. |
| Browser | Chrome completed a branch submission, partial approval, two dispatches, a discrepancy, resolution, and Excel/PDF downloads against MariaDB. Also verified unauthorized branch report access is denied. A separate authenticated Chrome check covered six populated views at 390, 768 and 1440 px with no document overflow or uncaught page errors. |
| Email | The branded account reset was tested through Laravel's in-memory mail transport. Request notification tests checked persisted in-app records, enqueued email, and eligibility at send time. The scheduled worker drained 44 queued jobs on MariaDB with zero failed jobs using the in-memory transport. No real email was sent. |
| Build and checks | TypeScript strict check, ESLint, Vite production build, Laravel Pint, route/view/config caching, and dependency audits passed locally. |

### Environment and versions

Laravel 12.78, Inertia Laravel 2.0 / React adapter 2.3, React 19.3, TypeScript 6, Tailwind 4, Vite 6.4, Laravel DomPDF 3.1, PhpSpreadsheet 5.14. Verify exact transitive versions from the lockfiles. The CLI build used Node 22 and Composer 2.9. PDF/XLSX and account tests also ran on the selected minimum PHP line. MariaDB 10.4 was the locally available compatibility test runtime, not a recommended production version.

### Screenshots

- [Login](screenshots/login.png)
- [Branch dashboard](screenshots/branch-dashboard.png) and [mobile dashboard](screenshots/mobile-dashboard.png)
- [HR dashboard](screenshots/hr-dashboard.png)
- [Completed request and discrepancy trail](screenshots/request-detail.png)
- [Tablet branch management](screenshots/tablet-branches.png)

### Remaining production acceptance

- Confirm the cPanel PHP/runtime capabilities, document root, supported database version, HTTPS and minutely cron.
- Configure the first production administrator, actual branches/accounts and SMTP. Verify real delivery, retry handling, backup restore and production smoke tests. Do not use the development seeder in production.
- Have HR review classification, catalogue naming and operational permissions with company data. Formal screen-reader testing and production volume/load testing were not performed.
- Reports and request exports have bounded result sizes for shared hosting. Narrow filters if the UI reports a limit.

### Request UI and catalogue update

- The updated SQLite suite passed 16 tests and 214 assertions, including the six-character reset boundary and seeded catalogue images. The MariaDB result above is from the initial release candidate, not a rerun of the updated suite.
- The updated browser smoke test used a separate SQLite database and synthetic accounts. Chrome verified draft editing, direct submission, inline HR approval, successive dispatches, discrepancy resolution and mobile request screens. See the [request form](screenshots/request-form.png) and [HR approval screen](screenshots/request-approval.png).

These results do not represent a production deployment. See [cPanel deployment](CPANEL_DEPLOYMENT.md), [business rules](BUSINESS_RULES.md) and [database schema](DATABASE_SCHEMA.md).

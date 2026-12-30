# Namariq SupplyDesk

**From branch request to confirmed delivery, in one record.**

SupplyDesk is an internal materials-request portal for Al Namariq Group. Branch staff enter what they need; Head Office HR approves quantities, records dispatches, and follows up on discrepancies. It tracks fulfilment and accountability without adding purchasing or inventory management.

![SupplyDesk request record with requested and approved quantities, approval remarks, and an activity timeline](docs/screenshots/request-approval.png)

*Local demo with synthetic records. The application and its source are private; no production deployment is represented here.*

## What it does

- **Simple branch requests:** Search the catalogue, enter quantities in an editable table, then save a draft or submit directly.
- **HR review and fulfilment:** Approve quantities on the request record, make partial dispatches, and record branch acknowledgements and delivery discrepancies.
- **Business records:** Track status changes and actions on the timeline. Download branded requisitions and delivery notes, or export filtered reports to PDF and Excel.
- **Administration:** Manage branch and staff accounts, catalogue entries, notifications, and audit history. Access is enforced by role and branch on the server.

[Branch request form](docs/screenshots/request-form.png) · [Branch dashboard](docs/screenshots/branch-dashboard.png) · [Mobile request tracking](docs/screenshots/mobile-dashboard.png)

## Workflow

```mermaid
flowchart LR
    Draft["Branch saves draft"] --> Submit["Branch submits"]
    Submit --> Review["HR reviews quantities"]
    Review --> Dispatch["HR prepares and dispatches"]
    Dispatch --> Receipt["Branch acknowledges receipt"]
    Receipt --> Complete["Request completed"]
    Receipt --> Issue["Discrepancy recorded"]
    Issue --> Resolve["HR resolves the issue"]
    Resolve --> Complete
```

A request can be partially approved or fulfilled in multiple dispatches. Branch users see their own requests; HR handles approvals and fulfilment; super administrators manage system records. [Business rules](docs/BUSINESS_RULES.md)

## Engineering

| Layer | Stack and design |
| --- | --- |
| UI | React, TypeScript, Inertia, Tailwind CSS, Vite |
| Application | PHP 8.2+, Laravel 12, database-backed sessions, policies, transactional request services |
| Data | MySQL or MariaDB in production; SQLite for local development and isolated tests |
| Operations | Laravel database queue, scheduler, SMTP, PDF and XLSX exports |

The request and material snapshots preserve the history even when the catalogue changes. Mutations validate cumulative quantities inside transactions. Email is queued so it does not block a request update; cPanel cron starts the bounded worker without requiring a persistent Node or Redis process.

[Architecture](docs/ARCHITECTURE.md) · [Database schema](docs/DATABASE_SCHEMA.md) · [Verification and limits](docs/TEST_REPORT.md)

## Run locally

Prerequisites: PHP 8.2+ with PDO SQLite, Composer 2, and Node 22. See the [environment guide](docs/ENVIRONMENT_SETUP.md) for PHP extensions. The following PowerShell commands assume a fresh checkout:

```powershell
composer install
npm ci
Copy-Item .env.example .env
New-Item database/database.sqlite -ItemType File
php artisan key:generate
php artisan migrate --seed
php artisan supplydesk:user admin@example.test --name="Development Administrator"
php artisan supplydesk:user hr@example.test --name="Development HR" --role=HR_ADMIN
php artisan supplydesk:user branch@example.test --name="Development Branch" --role=BRANCH_USER --branch=SHJ
npm run build
php artisan serve --host=127.0.0.1 --port=8000
```

On Linux/macOS, use `cp .env.example .env` and `touch database/database.sqlite`. Do not overwrite an existing environment or database. Account creation prompts for a password without echoing it. The seeders add sample branches, catalogue entries and images, but no credentials or email.

Open <http://127.0.0.1:8000/login>. The default local mailer logs messages without sending them. To process the local mail queue, run `php artisan queue:work database --stop-when-empty`. To follow the scheduler while developing, run `php artisan schedule:work` in a second terminal.

## Verify

```powershell
php artisan test
php vendor/bin/pint --test
npm run check
npm run lint
npm run build
```

To reproduce the browser demo, use an isolated local instance with seeded materials and synthetic accounts `branch@supplydesk.example.test`, `hr@supplydesk.example.test` and `admin@supplydesk.example.test`. Give those disposable accounts the same locally chosen test password, assign the branch account to SHJ, disable outbound mail, and install Chrome. Set `SUPPLYDESK_BROWSER_BASE_URL` to the local base URL and `SUPPLYDESK_QA_PASSWORD` in the test process environment only, then run `node tests/Browser/smoke.mjs`. The script writes synthetic requests, dispatches, and receipts; do not run it against a shared or production database.

## Operations

[Branch user guide](docs/USER_GUIDE.md) · [Administrator guide](docs/ADMIN_GUIDE.md) · [cPanel deployment](docs/CPANEL_DEPLOYMENT.md) · [Backup and restore](docs/BACKUP_AND_RESTORE.md) · [Troubleshooting](docs/TROUBLESHOOTING.md)

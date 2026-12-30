# Namariq SupplyDesk

Internal material requests for Al Namariq Group branches, reviewed by Sharjah Head Office HR. The system tracks requests, decisions, dispatches and acknowledgements—not inventory or purchasing.

## Local setup

Prerequisites: PHP 8.2+ (with PDO SQLite for local use), Composer 2 and Node 22. Install from the committed lockfiles.

```text
composer install
npm ci
```

On Windows PowerShell:

```powershell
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

On Linux/macOS use `cp` and `touch` for the first two commands. Do not overwrite an existing environment or database. The creation command asks for a password without echoing it. The demo catalogue and branch seeder creates no credentials or email. Development mail goes to Laravel's local log.

Open <http://127.0.0.1:8000/login>. In another shell, run `php artisan queue:work database --stop-when-empty` to process local email jobs as needed.

## Verification and deployment

- [Test results](docs/TEST_REPORT.md)
- [Application architecture](docs/ARCHITECTURE.md) and [database](docs/DATABASE_SCHEMA.md)
- [Branch user guide](docs/USER_GUIDE.md) and [administrator guide](docs/ADMIN_GUIDE.md)
- [cPanel deployment](docs/CPANEL_DEPLOYMENT.md), [environment setup](docs/ENVIRONMENT_SETUP.md), [backup and restore](docs/BACKUP_AND_RESTORE.md), and [troubleshooting](docs/TROUBLESHOOTING.md)

The supplied logo is kept unchanged in [public branding](public/branding/). No production deployment is performed by this repository.

### Repeat the browser smoke test

Use an isolated local instance with seeded catalogue data and synthetic accounts named branch@supplydesk.example.test, hr@supplydesk.example.test and admin@supplydesk.example.test. Give those three disposable accounts the same locally chosen test password and assign the branch account to SHJ. With Chrome installed, set SUPPLYDESK_BROWSER_BASE_URL to the local base URL and set SUPPLYDESK_QA_PASSWORD in the test process environment only. Run node tests/Browser/smoke.mjs. It writes synthetic requests and dispatches; do not point it at a shared or production instance.

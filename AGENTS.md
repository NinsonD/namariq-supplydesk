# Namariq SupplyDesk

- Retain Laravel 12 / PHP 8.2+, MySQL or MariaDB, session authentication, Inertia React and Vite. SQLite is local/test only. Production runs from Laravel's public directory on cPanel with cron; never require persistent Node or Redis.
- Roles are BRANCH_USER, HR_ADMIN and SUPER_ADMIN; enforce access on the server. Branch identity always comes from the authenticated account. Do not add branch-manager approval or inventory functionality.
- Preserve material and branch snapshots. Serialize mutations for each request and validate cumulative quantities under lock. Log transitions and audit relevant changes without secrets.
- Never use live data for tests, commit credentials, or deploy without authorization. Preserve the supplied logo unchanged.
- Verify with php artisan test, vendor/bin/pint --test, npm run check, and npm run build. Review deployment constraints before changing dependencies.

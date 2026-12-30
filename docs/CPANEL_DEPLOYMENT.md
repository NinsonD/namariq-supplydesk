# cPanel deployment

Use PHP 8.2+ (64-bit), Apache with URL rewrites, a dedicated InnoDB database on supported MySQL/MariaDB, SMTP, HTTPS and minutely cPanel cron. Ask the host which PHP CLI binary corresponds to the site's PHP version; web and CLI PHP may differ. See [environment setup](ENVIRONMENT_SETUP.md).

1. Provision the approved subdomain and a dedicated database and database user. Keep the application outside any public web directory: for example, `/home/ACCOUNT/apps/supplydesk`.
2. Set the subdomain document root to the release's `public` directory; enable AutoSSL. If cPanel cannot set the root there, copy **only** the contents of `public` to the subdomain root, and change the private application paths at the top of that copy of `index.php` (maintenance, vendor autoload and bootstrap) to the appropriate absolute private paths. Never place the private app or its environment in the document root.
3. Assemble a release in a compatible build environment: `composer install --no-dev --prefer-dist --optimize-autoloader`, then `npm ci` and `npm run build`. Deploy application code, the production vendor tree, and `public/build`; exclude `node_modules`, local secrets, tests, development databases, logs, and Vite's hot file. Persist private storage across releases.
4. Create production `.env` in the private app root, set file ownership to the hosting account, and verify write access to `storage` and `bootstrap/cache`. Ensure the production database is the expected empty database on initial install.
5. With cPanel Terminal/SSH (or hosting support's administrative shell), run `composer check-platform-reqs --no-dev`. Generate a key **only on first install** with `php artisan key:generate --force`. Run `php artisan migrate --force`, then `php artisan supplydesk:user admin@your-company-domain --name="SupplyDesk Administrator"`. Enter the password interactively. Do not run development seeders.
6. Run `php artisan config:cache`, `php artisan route:cache` and `php artisan view:cache`. In cPanel Cron Jobs configure `* * * * * /absolute/php /home/ACCOUNT/apps/supplydesk/artisan schedule:run >> /home/ACCOUNT/supplydesk-cron.log 2>&1`. Confirm the plan permits this frequency and background worker initialization. Keep logs private and rotate them.
7. Smoke-test login, role isolation, a controlled branch workflow, exports and browser rendering. Confirm test SMTP arrival and retry visibility. Check that private paths are not web-accessible and that the browser receives secure session cookies. Remove test records only through an approved operational cleanup process.

## No Terminal or SSH

Build and package the release externally, upload through cPanel File Manager, and use cPanel's database wizard and cron UI. Arrange for hosting support to execute the first-time private CLI steps in item 5, especially the interactive account setup; do not place an installer, key, credential, or command-running script in the public directory. If there is no supported private way to initialize and migrate, deployment is blocked on host support. Use the same process for private upgrade commands.

## Upgrades

Back up database, persistent storage and key first. Put the site in maintenance mode if migrations are not backward compatible. Update code and compiled assets together, run migrations, rebuild caches, verify and resume service. See [backup and restore](BACKUP_AND_RESTORE.md).

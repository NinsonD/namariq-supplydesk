# Troubleshooting

| Symptom | Check |
| --- | --- |
| Sign-in fails | Confirm the account and associated branch are active. Rate limiting clears after the wait shown. An administrator can issue a password reset. |
| Page loads without styles | Confirm `public/build/manifest.json` and all referenced assets were deployed. Remove local Vite hot file from release. |
| 419 on form submission | Reload the page. Confirm HTTPS, correct `APP_URL`, session table, host-only cookie and secure cookie configuration. |
| Notification in portal but not email | Confirm active recipients, cPanel schedule, queue backlog, SMTP sender and credentials. Check `php artisan queue:failed` and application logs. Resolve the cause before `php artisan queue:retry <uuid>`. |
| PDF or Excel export fails | Check PHP extensions, application logs, PHP memory and private temporary storage. Narrow report filters for large exports. |
| 500 after an update | Verify PHP CLI/web versions, dependency platform checks, migrations and write permissions, then refresh configuration cache. Do not enable public debug. |

# Environment setup

- Use a dedicated 64-bit PHP 8.2+ runtime. Enable PDO and pdo_mysql for production, and pdo_sqlite for local tests. Ensure ctype, curl, DOM, fileinfo, GD, iconv, mbstring, OpenSSL, session, tokenizer, XML, XMLReader, XMLWriter and zip are available. Verify on both PHP SAPIs with cPanel MultiPHP and the selected CLI's `php -v`, `php -m`, and Composer platform checks.
- Set `APP_ENV=production`, `APP_DEBUG=false`, a real HTTPS `APP_URL`, and `APP_TIMEZONE=Asia/Dubai`. Preserve `APP_KEY` across updates and restores.
- Configure `DB_CONNECTION=mysql` and the dedicated database credentials. Keep `SESSION_DRIVER=database`, `SESSION_SECURE_COOKIE=true`, `SESSION_HTTP_ONLY=true`, `SESSION_SAME_SITE=lax`, `CACHE_STORE=database`, and `QUEUE_CONNECTION=database`. Leave the cookie domain unset for a host-only cookie unless there is an approved need.
- Configure `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` and `MAIL_FROM_NAME`. Use the scheme required by the provider (`smtps` for implicit TLS; use the provider's STARTTLS settings on the submission port).
- Keep the primary filesystem local, and persist private uploaded files and logs. Production does not run Vite, Redis or a persistent worker. After changing settings, rebuild Laravel's configuration cache.

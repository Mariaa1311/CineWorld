# CineWorld deployment and operations guide

## Important: demo payments only

CineWorld currently simulates payment success inside Laravel. The ABA Pay, ACLEDA, Wing, card and cash choices are demonstration methods; the QR on the payment page contains a demo reference payload and does **not** initiate a bank transfer. Do not use this build to collect real customer payments. A real payment integration requires an approved provider account, server-side signature verification, webhook handling and reconciliation.

The QR printed on a confirmed ticket is different: it contains the CineWorld booking reference and is intended for the staff ticket-verification scanner. The scanner rejects the demo payment QR payload.

## Production environment

1. Create a production database and a dedicated database user with only the permissions the application needs.
2. Copy `.env.example` to `.env` on the server. Never commit or share the real `.env` file.
3. Set at least these values using the hosting provider's secret/environment-variable manager:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain.example
APP_TIMEZONE=Asia/Phnom_Penh
APP_KEY=base64:GENERATE_A_UNIQUE_KEY_ON_THE_SERVER
DB_CONNECTION=mysql
DB_HOST=your-database-host
DB_PORT=3306
DB_DATABASE=your-production-database
DB_USERNAME=your-production-user
DB_PASSWORD=your-strong-database-password
LOG_CHANNEL=stack
LOG_LEVEL=warning
SESSION_SECURE_COOKIE=true
```

4. Generate the key on the server with `php artisan key:generate`. Do not reuse a key from another environment.
5. Install dependencies and build assets:

```bash
composer install --no-dev --optimize-autoloader
npm ci
npm run build
php artisan storage:link
php artisan migrate --force
php artisan optimize
```

6. Point the web server document root to the project's `public/` directory. Do not expose the project root, `.env`, `vendor/`, or storage directories directly.
7. Enable HTTPS at the hosting provider or reverse proxy. Camera QR scanning requires HTTPS (except localhost). Set `SESSION_SECURE_COOKIE=true` when the site is served over HTTPS.
8. Ensure `storage/` and `bootstrap/cache/` are writable by the PHP process. Keep `APP_DEBUG=false` in production.

## Database backups

Take a backup before every deployment/migration and schedule automated daily backups. Example for MySQL (run on a trusted machine; enter the password securely when prompted):

```bash
mysqldump --single-transaction -h DB_HOST -u DB_USERNAME -p DB_DATABASE > cineworld-backup-$(date +%F).sql
```

Store backups outside the public web root, restrict access, encrypt them where possible, and periodically test restoring one to a separate database. Do not put production backup files in GitHub.

## Error logging and monitoring

- Use `LOG_CHANNEL=stack` and `LOG_LEVEL=warning` (or `error`) in production.
- Review `storage/logs/laravel.log` through a restricted server/admin channel; never expose logs publicly.
- Configure hosting-level uptime monitoring and disk-space alerts.
- Configure your hosting platform's error reporting/monitoring service if available.
- Do not display stack traces or SQL errors to customers.

## Before going live

- Replace all demo payment actions with an approved payment gateway integration before accepting money.
- Configure real outbound mail and test booking notifications.
- Verify that the admin account uses a strong unique password and that no default credentials remain.
- Test registration, booking, payment state transitions, cancellation, expiry, ticket check-in, CSV exports and restore-from-backup.
- Keep dependencies updated and run `php artisan test` after changes.

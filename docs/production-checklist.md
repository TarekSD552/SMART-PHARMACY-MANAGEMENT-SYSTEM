# Smart Pharmacy Management System — Production Readiness Checklist

This checklist must be executed and confirmed prior to handing over or opening the pharmacy management system for live operations.

---

### Phase 1: Environment & Core Configuration
- [ ] `APP_ENV=production` is set in `.env`
- [ ] `APP_DEBUG=false` is set in `.env` (verify no debug exceptions/stack traces leak)
- [ ] Unique `APP_KEY` generated via `php artisan key:generate --force`
- [ ] `APP_URL` configured to the exact production domain (e.g. `https://pharmacy.yourdomain.com`)
- [ ] Regional `APP_TIMEZONE` configured (e.g. `Asia/Dhaka` or local clinic timezone)
- [ ] `.env.example` contains variable names only with no passwords or API secrets
- [ ] Development `.env` backed up and protected from unauthorized access

---

### Phase 2: Database & Data Integrity
- [ ] Production database engine verified (MySQL 8.0+ / MariaDB 10.5+ with InnoDB)
- [ ] Database credentials configured with a dedicated non-root user
- [ ] All database migrations executed via `php artisan migrate --force`
- [ ] Master reference data seeded (categories, units, dosage forms, chart of accounts)
- [ ] Demo/sample data seeding disabled for production (`APP_ENV=production`)
- [ ] Initial Super Administrator account created securely via `php artisan pharmacy:create-admin`
- [ ] No dummy test users or default passwords (`Password123!`) present in production tables

---

### Phase 3: Security & Session Hardening
- [ ] HTTPS (SSL/TLS) active on web server with modern TLS 1.2/1.3 ciphers
- [ ] `SESSION_SECURE_COOKIE=true` enabled in `.env`
- [ ] `SESSION_HTTP_ONLY=true` active in session config
- [ ] `SESSION_SAME_SITE=lax` active for CSRF prevention
- [ ] Security headers active (`X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`)
- [ ] Brute-force login rate limiting verified (`SecurityService::isTemporarilyLocked`)
- [ ] Inactive staff login blocking verified
- [ ] Development sandbox credentials box auto-hidden from `/login` in production
- [ ] Password visibility toggle works cleanly
- [ ] Session regeneration on login and invalidation on logout verified
- [ ] Web root points strictly to `public/`, never application root

---

### Phase 4: Storage, Files & Permissions
- [ ] `storage/` directory permissions set to `0775` (writable by `www-data`)
- [ ] `bootstrap/cache/` directory permissions set to `0775` (writable by `www-data`)
- [ ] Storage symlink created via `php artisan storage:link`
- [ ] Private database dumps located in non-public path (`storage/app/backups`)
- [ ] File uploads validate MIME type, file size, and sanitize filenames

---

### Phase 5: Cache & Performance Optimization
- [ ] Configuration cached via `php artisan config:cache`
- [ ] Application routes cached via `php artisan route:cache`
- [ ] Blade views precompiled via `php artisan view:cache`
- [ ] Combined bootstrap cache verified via `php artisan optimize`
- [ ] Asset URLs point to local production bundle without localhost or dev-server dependencies

---

### Phase 6: Logging & Monitoring
- [ ] Production logging set to `daily` channel (`LOG_CHANNEL=daily`)
- [ ] Log level set to `error` (`LOG_LEVEL=error`) to prevent storage bloating
- [ ] 14-day automatic log rotation verified
- [ ] `storage/logs/laravel.log` inspected with zero unhandled exceptions
- [ ] Public health endpoint verified: `/health` returns `HTTP 200 {"status": "OK"}`
- [ ] CLI health diagnostics verified: `php artisan pharmacy:health` outputs `OVERALL STATUS: OK`

---

### Phase 7: Automation & Scheduler
- [ ] System cron configured to run `php artisan schedule:run` every minute
- [ ] Automated daily backup scheduled for 02:00 AM (`pharmacy-daily-backup`)
- [ ] Automated backup retention cleanup scheduled for 02:30 AM (`pharmacy-backup-retention`)
- [ ] Automated batch expiry scanner scheduled for 01:00 AM (`pharmacy-expiry-scan`)
- [ ] Automated low-stock checker scheduled hourly (`pharmacy-low-stock-check`)
- [ ] Queue worker supervisor configured (if utilizing queued exports or jobs)

---

### Phase 8: Backup & Disaster Recovery
- [ ] Initial clean production database backup created
- [ ] Backup download restricted to authorized Super Admin role
- [ ] Backup restore procedure tested and verified on staging/test environment
- [ ] Offsite backup transfer or synchronization established

---

### Phase 9: Functional & Business Workflow Smoke Test
- [ ] Authentication: Super Admin and staff login/logout functional
- [ ] Executive Dashboard: 14 KPI cards render accurately with clean white light mode and dark mode
- [ ] Medicine Catalog: Master catalog browse, filter, unit conversion display
- [ ] Purchase Receiving: PO reception, supplier invoice, batch creation, inventory increase
- [ ] POS Terminal: Barcode lookup, cart item addition, FEFO batch selection, invoice generation
- [ ] Returns & Refunds: Sales return, stock re-entry, customer ledger refund
- [ ] Financial Management: Cash register opening/closing, expense logging, P&L reports
- [ ] Roles & Permissions: Access restrictions strictly enforced at server level (unauthorized access returns 403)
- [ ] Custom Error Pages: 403, 404, 419, 429, 500, 503 render with consistent brand styling

---

### Phase 10: Automated Test Suite Baseline
- [ ] Total Automated Tests: **191 tests**
- [ ] Total Assertions: **937 assertions**
- [ ] Failures: **0**
- [ ] Errors: **0**
- [ ] All 30 sidebar modules render with `HTTP 200 OK`

---

**Sign-off Status:**  
`[ ] READY FOR PRODUCTION LAUNCH`  
Verified by: `_______________________________` Date: `_______________`

# Smart Pharmacy Management System — Production Deployment Guide

## 1. System Requirements & Prerequisites

### 1.1 Operating Environment
- **Operating System:** Linux (Ubuntu 22.04 LTS / 24.04 LTS, Debian 12, RHEL 9, AlmaLinux 9) or Windows Server (IIS / Apache)
- **Web Server:** Nginx (recommended) or Apache 2.4+ with `mod_rewrite` enabled
- **PHP Version:** PHP **8.3.0+** (PHP 8.3 or 8.4)
- **Database Engine:** MySQL **8.0+** or MariaDB **10.5+** (InnoDB storage engine, `utf8mb4_unicode_ci` collation)
- **Process Manager (Optional for queues):** Supervisord or Systemd

### 1.2 Required PHP Extensions
Ensure the following standard extensions are installed and enabled in `php.ini`:
- `bcmath` (high-precision financial and currency calculations)
- `ctype`
- `curl`
- `dom`
- `fileinfo` (secure MIME-type detection for uploads)
- `json`
- `mbstring`
- `openssl`
- `pcre`
- `pdo` & `pdo_mysql`
- `tokenizer`
- `xml`
- `zip` (for compressed database archives)

---

## 2. Directory Structure & Permissions

### 2.1 Web Root Configuration
The web server's document root **MUST** point strictly to the `public/` directory, never the application root folder.

```
/var/www/smart-pharmacy/
├── app/
├── bootstrap/
│   └── cache/          <-- Writable (0775)
├── config/
├── database/
├── public/             <-- DOCUMENT ROOT (Web accessible)
│   ├── css/
│   ├── js/
│   ├── index.php
│   └── .htaccess
├── resources/
├── routes/
└── storage/            <-- Writable (0775, private)
    ├── app/
    │   └── backups/    <-- Strictly private database dumps
    ├── framework/
    │   ├── cache/
    │   ├── sessions/
    │   └── views/
    └── logs/
```

### 2.2 Linux Permission Setup
```bash
sudo chown -R www-data:www-data /var/www/smart-pharmacy
sudo find /var/www/smart-pharmacy -type f -exec chmod 644 {} \;
sudo find /var/www/smart-pharmacy -type d -exec chmod 755 {} \;
sudo chmod -R 775 /var/www/smart-pharmacy/storage
sudo chmod -R 775 /var/www/smart-pharmacy/bootstrap/cache
```

---

## 3. Production Environment Configuration (`.env`)

Copy the template from `.env.example`:
```bash
cp .env.example .env
```

### 3.1 Crucial Production Variables
```dotenv
APP_NAME="Smart Pharmacy Management System"
APP_ENV=production
APP_KEY=                        # Generated via php artisan key:generate
APP_DEBUG=false                 # NEVER set to true in production
APP_URL=https://pharmacy.yourdomain.com

APP_TIMEZONE=Asia/Dhaka         # Adjust to your dispensary's regional timezone
APP_LOCALE=en

LOG_CHANNEL=daily
LOG_LEVEL=error
LOG_DAILY_DAYS=14

# Production MySQL Database
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=smart_pharmacy_prod
DB_USERNAME=pharmacy_db_user
DB_PASSWORD=YOUR_STRONG_DATABASE_PASSWORD

# Security & Session Configuration
SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_SECURE_COOKIE=true      # Requires HTTPS
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax

# Production Cache & Queues
CACHE_STORE=database
QUEUE_CONNECTION=database
FILESYSTEM_DISK=local

# SMTP Email Configuration
MAIL_MAILER=smtp
MAIL_HOST=smtp.mailprovider.com
MAIL_PORT=587
MAIL_USERNAME=notifications@yourdomain.com
MAIL_PASSWORD=YOUR_SMTP_PASSWORD
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS="notifications@yourdomain.com"
MAIL_FROM_NAME="Smart Pharmacy System"

# Automated Backup Policy
BACKUP_RETENTION_DAYS=30
```

---

## 4. Step-by-Step Installation Procedure

### Step 1: Install Composer Dependencies
```bash
composer install --no-dev --optimize-autoloader --no-interaction
```

### Step 2: Generate Secure Application Key
```bash
php artisan key:generate --force
```

### Step 3: Run Database Migrations
```bash
php artisan migrate --force
```

### Step 4: Seed Essential Master Data
The system automatically detects `APP_ENV=production` and populates only reference data (roles, permissions, dosage forms, units, expense categories, chart of accounts) **WITHOUT** generating dummy customers, fake batches, or test passwords.
```bash
php artisan db:seed --force
```

### Step 5: Securely Create Initial Super Administrator
Prompt for administrator credentials without exposing passwords:
```bash
php artisan pharmacy:create-admin
```

### Step 6: Create Storage Symlink
```bash
php artisan storage:link
```

### Step 7: Compile and Cache Configurations
```bash
php artisan optimize
```

---

## 5. Web Server Configuration

### 5.1 Nginx Server Block (Recommended)
```nginx
server {
    listen 80;
    server_name pharmacy.yourdomain.com;
    return 301 https://$host$request_uri;
}

server {
    listen 443 ssl http2;
    server_name pharmacy.yourdomain.com;
    root /var/www/smart-pharmacy/public;

    index index.php index.html;

    ssl_certificate /etc/letsencrypt/live/pharmacy.yourdomain.com/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/pharmacy.yourdomain.com/privkey.pem;
    ssl_protocols TLSv1.2 TLSv1.3;
    ssl_ciphers HIGH:!aNULL:!MD5;

    # Security Headers
    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header X-XSS-Protection "1; mode=block" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;

    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    # Deny access to sensitive files
    location ~ /\.(?!well-known).* {
        deny all;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
    }
}
```

### 5.2 Apache VirtualHost Configuration
Ensure `mod_rewrite`, `mod_ssl`, and `mod_headers` are enabled.
```apache
<VirtualHost *:80>
    ServerName pharmacy.yourdomain.com
    Redirect permanent / https://pharmacy.yourdomain.com/
</VirtualHost>

<VirtualHost *:443>
    ServerName pharmacy.yourdomain.com
    DocumentRoot /var/www/smart-pharmacy/public

    SSLEngine on
    SSLCertificateFile /etc/letsencrypt/live/pharmacy.yourdomain.com/fullchain.pem
    SSLCertificateKeyFile /etc/letsencrypt/live/pharmacy.yourdomain.com/privkey.pem

    <Directory /var/www/smart-pharmacy/public>
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>

    Header always set X-Frame-Options "SAMEORIGIN"
    Header always set X-Content-Type-Options "nosniff"
    Header always set Referrer-Policy "strict-origin-when-cross-origin"

    ErrorLog ${APACHE_LOG_DIR}/pharmacy_error.log
    CustomLog ${APACHE_LOG_DIR}/pharmacy_access.log combined
</VirtualHost>
```

### 5.3 Shared Hosting / cPanel Setup
If your hosting does not allow changing the primary document root to `/public`:
1. Place the repository files in `/home/username/smart-pharmacy` (outside `public_html`).
2. Move the contents of `public/` into `/home/username/public_html`.
3. In `/home/username/public_html/index.php`, update the paths:
   ```php
   require __DIR__.'/../smart-pharmacy/vendor/autoload.php';
   $app = require_once __DIR__.'/../smart-pharmacy/bootstrap/app.php';
   ```
4. Verify that `.env`, `storage`, and internal code remain safely outside `public_html`.

---

## 6. Scheduled Tasks & Automation (Cron Setup)

The system automatically runs critical maintenance routines:
- **01:00 AM:** Expiry and near-expiry batch audit
- **02:00 AM:** Automated database backup snapshot
- **02:30 AM:** Backup retention cleanup (purging dumps older than 30 days)
- **Every Hour:** Low stock and reorder threshold monitoring

### 6.1 Linux Cron
Add a single entry to the `www-data` or root crontab:
```bash
sudo crontab -u www-data -e
```
Add line:
```cron
* * * * * cd /var/www/smart-pharmacy && php artisan schedule:run >> /dev/null 2>&1
```

### 6.2 cPanel Cron Setup
In cPanel **Cron Jobs**:
- Common Settings: **Once Per Minute (* * * * *)**
- Command:
  ```bash
  /usr/local/bin/php /home/username/smart-pharmacy/artisan schedule:run >/dev/null 2>&1
  ```

---

## 7. Queue Worker (Supervisor Configuration)

When using `QUEUE_CONNECTION=database`:
Create `/etc/supervisor/conf.d/pharmacy-worker.conf`:
```ini
[program:pharmacy-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/smart-pharmacy/artisan queue:work database --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=/var/www/smart-pharmacy/storage/logs/worker.log
stopwaitsecs=3600
```
Update supervisor:
```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start pharmacy-worker:*
```

---

## 8. Backup Management & Disaster Recovery

### 8.1 On-Demand Backup
```bash
php artisan backup:run (or via Admin Web Panel -> 27. Backup & Disaster Recovery)
```

### 8.2 Offsite Backup Sync
For offsite safety without paid services, sync `storage/app/backups/` using `rclone` or secure `rsync`:
```bash
rsync -avz -e ssh /var/www/smart-pharmacy/storage/app/backups/ offsite-server:/backups/pharmacy/
```

### 8.3 Disaster Recovery Procedure
To restore from a backup snapshot:
1. Enable maintenance mode: `php artisan down`
2. Run database restore:
   ```bash
   mysql -u pharmacy_db_user -p smart_pharmacy_prod < /var/www/smart-pharmacy/storage/app/backups/smart-pharmacy-db-YYYY-MM-DD-HHMMSS.sql
   ```
3. Clear and regenerate caches:
   ```bash
   php artisan optimize:clear
   php artisan optimize
   ```
4. Verify system health:
   ```bash
   php artisan pharmacy:health
   ```
5. Disable maintenance mode: `php artisan up`

---

## 9. Upgrade & Deployment Workflow

When upgrading code on an existing installation:
```bash
# 1. Enable Maintenance Mode
php artisan down --secret="upgrade-secret-token"

# 2. Backup Database Before Upgrades
php artisan backup:run

# 3. Pull Updated Code
git pull origin main

# 4. Install Dependencies
composer install --no-dev --optimize-autoloader

# 5. Run Database Migrations
php artisan migrate --force

# 6. Rebuild Application Caches
php artisan optimize:clear
php artisan optimize

# 7. Restart Queue Workers
php artisan queue:restart

# 8. Check Health
php artisan pharmacy:health

# 9. Restore Public Access
php artisan up
```

---

## 10. Security Verification Checklist
- [x] `APP_ENV=production` and `APP_DEBUG=false`
- [x] Application key generated (`php artisan key:generate`)
- [x] HTTPS enforced with secure cookies (`SESSION_SECURE_COOKIE=true`)
- [x] Storage and bootstrap/cache permissions restricted
- [x] Private backups located in non-public path (`storage/app/backups`)
- [x] Demo credentials auto-stripped on login page
- [x] Health check operational (`/health` and `php artisan pharmacy:health`)
- [x] Full test suite validated: 191 tests, 937 assertions, 0 errors, 0 failures

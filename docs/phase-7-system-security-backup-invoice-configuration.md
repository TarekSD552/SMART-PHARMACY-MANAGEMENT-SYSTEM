# PHASE 7 — SYSTEM TOOLS, SECURITY, BACKUP, INVOICE & CONFIGURATION

## 1. Overview
Phase 7 delivers production-grade enterprise system tooling, forensic security infrastructure, database backup/restore mechanics, transactional CSV data ingestion/export pipelines, tamper-resistant QR invoice verification, and a unified 14-section Settings Hub for the Smart Pharmacy Management System.

---

## 2. Implemented Capabilities & Modules

### 2.1 Import / Export Hub
- **Controller**: `app/Http/Controllers/ImportExportController.php`
- **Service**: `app/Services/ImportExportService.php`
- **Features**:
  - CSV header parser with UTF-8 BOM sanitization and automatic column mapping heuristic (`guessColumnMapping`).
  - Interactive Step 2 dry preview interface with system attribute selector (`resources/views/import-export/preview.blade.php`).
  - Transactional chunked import execution (`executeImport`) supporting 3 duplication resolution strategies:
    - `skip`: Preserves existing database records, increments skip tally.
    - `update`: Overwrites mutable attributes (pricing, stock levels, strengths) on duplicate matches.
    - `reject`: Strictly aborts the batch transaction on any detected collision.
  - Opening stock ledger ingestion creating synchronized `MedicineBatch` records and `StockMovement` entries (`movement_type = 'opening_stock'`).
  - Streaming CSV export engine supporting filtered downloads for 13 datasets: `medicines`, `inventory`, `batches`, `low-stock`, `near-expiry`, `suppliers`, `customers`, `purchases`, `sales`, `returns`, `expenses`, `staff`, `audit`.
  - Downloadable sample CSV templates for medicines, stock batches, customers, and suppliers.

### 2.2 Invoice Management & Verification
- **Controller**: `app/Http/Controllers/InvoiceManagementController.php`
- **Features**:
  - Dedicated invoice management view with date/customer/status filtering and reprint capabilities.
  - Dual responsive print layouts:
    - **80mm Thermal Receipt** (`resources/views/sales/invoice-thermal.blade.php`)
    - **A4 Standard Tax Invoice** (`resources/views/sales/invoice-a4.blade.php`)
  - Strict historical pricing integrity: reprints render `sale_items.unit_price` locked at the transaction time, completely unaffected by future catalog adjustments.
  - Public invoice verification route (`/verify/invoice/{token}`) generating zero sensitive leakage (omitting internal batch costs, margins, and purchase pricing).
  - Pure-PHP vector SVG QR code generator (`SecurityService::generateQrSvg`) embedding verification URLs without external network dependencies.
  - Robust 404 response for invalid or unverified tokens (`resources/views/sales/public-verify-not-found.blade.php`).

### 2.3 Database Backup & Restore Engine
- **Controller**: `app/Http/Controllers/BackupController.php`
- **Service**: `app/Services/BackupService.php`
- **Features**:
  - Automated database backup snapshots stored in protected private storage (`storage/app/backups/`).
  - Support for native MySQL CLI (`mysqldump`) with graceful pure-PHP PDO query exporter fallback (`dumpDatabaseViaPdo`).
  - SHA-256 cryptographic checksum calculation on dump generation and validation prior to restoration.
  - Automated retention pruning based on configurable backup count thresholds (`backup_retention_count`).
  - High-security database restoration guarded by:
    - RBAC authorization check (`backup.restore` permission required; Cashiers and lower roles blocked with 403).
    - Explicit confirmation token requirement (`confirm_text = 'RESTORE'`).
    - Automatic pre-restoration safety snapshot created prior to applying destructive dumps.
    - Full transaction-safe SQLite restoration with deferred foreign key checks.

### 2.4 Enterprise Security Center
- **Controller**: `app/Http/Controllers/SecurityCenterController.php`
- **Service**: `app/Services/SecurityService.php`
- **Features**:
  - Security overview dashboard aggregating critical metrics: failed logins (24h), active 2FA enrolments, locked accounts, and high/critical audit events.
  - **Login Security & Rate Limiting**:
    - Forensic logging of failed login attempts (`failed_login_attempts` table).
    - Automatic IP/identifier lockout upon exceeding threshold (default 5 attempts in 15 minutes).
    - Strict credential privacy: plaintext passwords and sensitive authentication data are strictly redacted from security event context details.
  - **Two-Factor Authentication (2FA / TOTP Foundation)**:
    - Pure-PHP RFC 6238 Base32 TOTP engine with zero third-party dependencies.
    - Secret generation, SVG QR code rendering for authenticator apps, confirmation verification, and encrypted recovery code generation.
    - Administrative 2FA emergency reset facility for locked-out staff.
  - **Password Policy Enforcement**:
    - Minimum length requirement (8–32 chars), mixed-case enforcement, numeric character requirement, and special symbol checks.
  - **Session Security & Termination**:
    - Active session count monitoring with global session revocation and individual user session termination.
  - **IP Restriction / Allowlist Foundation**:
    - Global and administrative IP allowlist CIDR/wildcard validator (`SecurityService::isIpAllowed`).

### 2.5 Unified Settings Hub
- **Controller**: `app/Http/Controllers/SettingsHubController.php`
- **View**: `resources/views/settings/index.blade.php`
- **Coverage**: Tabbed navigation spanning 14 functional settings categories:
  1. General Pharmacy & Identity
  2. Localization & Currency
  3. POS & Dispensary Behavior
  4. Inventory & Expiry Controls
  5. Purchases & Suppliers
  6. Financial & Accounts
  7. Notifications & Alerts
  8. Loyalty & Customer Rewards
  9. Invoices & Receipts
  10. Backup & Snapshot Automation
  11. Security & Authentication Policies
  12. Prefix & Numbering Sequences
  13. System Health & Environment Diagnostics
  14. Safe Maintenance Operations (config, route, and view cache clearing)

---

## 3. Database Schema Extensions (Phase 7)

```sql
-- Backups
CREATE TABLE backups (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    filename VARCHAR(255) UNIQUE,
    disk VARCHAR(255) DEFAULT 'local',
    path VARCHAR(255),
    type VARCHAR(30) DEFAULT 'database',
    size_bytes BIGINT UNSIGNED DEFAULT 0,
    status VARCHAR(30) DEFAULT 'completed',
    checksum VARCHAR(100) NULL,
    created_by BIGINT UNSIGNED NULL,
    notes TEXT NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

-- Security Events
CREATE TABLE security_events (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NULL,
    event_type VARCHAR(50) INDEX,
    severity VARCHAR(20) DEFAULT 'info' INDEX,
    ip_address VARCHAR(45) NULL INDEX,
    user_agent TEXT NULL,
    details JSON NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP INDEX,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Failed Login Attempts
CREATE TABLE failed_login_attempts (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    identifier VARCHAR(255) INDEX,
    ip_address VARCHAR(45) NULL INDEX,
    user_agent TEXT NULL,
    attempted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP INDEX
);

-- Sales Extension
ALTER TABLE sales ADD COLUMN verification_token VARCHAR(64) UNIQUE NULL AFTER invoice_number;

-- Users Extension (2FA)
ALTER TABLE users ADD COLUMN two_factor_secret TEXT NULL AFTER password;
ALTER TABLE users ADD COLUMN two_factor_recovery_codes TEXT NULL AFTER two_factor_secret;
ALTER TABLE users ADD COLUMN two_factor_confirmed_at TIMESTAMP NULL AFTER two_factor_recovery_codes;
```

---

## 4. Verification & Regression Results

- **Phase 7 Test Suite**: 24 tests passed (81 assertions, 0 failures, 0 errors).
- **Full Regression Suite**: 160 tests passed across all Phase 1 through Phase 7 test suites (711 assertions, 0 failures, 0 errors).
- **Zero Regression**: Phase 1, Phase 2, Phase 3, Phase 4A, Phase 4B, Phase 4C, Phase 4D, Phase 5, Phase 6 remain 100% verified.

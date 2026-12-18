# Phase 6 — Management, Administration & Control System Documentation

## Overview
Phase 6 converts the administration and control foundations of the Smart Pharmacy Management System into robust, enterprise-grade production modules. All modules are fully integrated with existing Phase 1–5 workflows (sales, purchases, returns, inventory, accounts, shifts, and P&L), preserving all data, designs, and architectural principles.

---

## 1. Staff Lifecycle & Management
- **Staff Listing**: Server-side filtering by role, status (`active`, `inactive`, `suspended`), department, and search keywords with pagination.
- **Unique Staff ID Generation**: `StaffService::generateStaffCode()` generates collision-resistant formatted codes (`STF-00001`) with database-backed sequence checks, avoiding unsafe `COUNT(*) + 1` concurrency race conditions.
- **Creation & Profile Linking**: Atomically creates `User` and `StaffProfile` records inside a database transaction, storing department, designation, joining date, emergency contact, address, and salary.
- **Account Status Enforcement**:
  - `active`: Normal authenticated access.
  - `inactive`: Authentication strictly blocked at backend login (`Auth\LoginController`), preserving all historical transaction links (sales, purchases, audits).
  - `suspended`: Authentication strictly blocked with specific suspension message, retaining full historical accountability.
- **Password Management**: Passwords are encrypted with bcrypt (`Hash::make`), validated against strong password rules (`min(8)->mixedCase()->numbers()`), and never displayed or exposed in plaintext.
- **Self-Protection & Final Super Admin Guard**:
  - `StaffService::isFinalSuperAdmin($user)` blocks any attempt to deactivate, suspend, demote, or delete the last remaining active Super Admin.
  - Users are strictly prohibited from deleting their own active account.
  - Deletion of staff with transactional records (sales, purchases, approvals, shift logs) is safely blocked, defaulting to deactivation/suspension.

---

## 2. Roles, Permissions & Fine-Grained RBAC
- **Role Architecture**: System roles (`super_admin`, `admin`, `manager`, `pharmacist`, `cashier`, `inventory_staff`) are protected from accidental deletion. Custom roles can be created and assigned permissions.
- **Permission Matrix**: Visually distinct, high-contrast ON/OFF toggle controls:
  - **ON**: Vibrant emerald green `#10b981` pill with checkmark.
  - **OFF**: Muted slate gray `#64748b` pill with crossmark.
  - **Group Actions**: Per-module *Select All* and *Clear All* buttons.
  - **Global Actions**: Global *Select All* and *Clear All* with Super Admin safety locks.
- **Backend Authorization**:
  - Every administrative and operational route is guarded by `permission:<slug>` middleware.
  - Direct URL and API access without required permissions yields standard HTTP 403 Forbidden.
  - Sensitive `profit.view` remains strictly guarded, concealing gross profit, net profit, margins, and P&L summaries from unauthorized staff.

---

## 3. Operational Approval Center
- **Unified Queue**: Integrates all operational approval workflows (`stock_adjustment`, `stock_count`, `purchase`, `sales_return`, `purchase_return`, `refund`, `expense`, `discount`, `recall`) without creating duplicate systems.
- **Concurrency & Decision Locking**:
  - `ApprovalService::approve()` and `ApprovalService::reject()` use `lockForUpdate()` within atomic database transactions.
  - Pre-checks status to reject simultaneous or double decisions, ensuring an approval or rejection executes exactly once.
- **Approval Numbers**: Auto-generates collision-resistant identifiers (`APR-YYYYMM-00001`).
- **Audit & Responsibility**: Approver user ID, timestamp, and optional approval notes are permanently logged.
- **Rejection Policy**: Mandatory reason (`min:3` characters) enforced by backend form request.
- **Self-Approval Policy**:
  - Configurable via `approval_self_approval_allowed` setting.
  - By default, requesters cannot approve their own sensitive requests unless they possess Super Admin authorization.
- **Domain Effect Dispatch**: Approving a request triggers the respective module transaction (e.g. finalizing stock adjustment ledger entries, releasing expense payments).

---

## 4. Notifications Center & Bell Integration
- **In-App Notifications**: Displays real-time alerts categorized by priority (`low`, `normal`, `high`, `urgent`) with actionable URLs.
- **Topbar Bell**:
  - Dynamic unread count badge fed via `View::composer` into the navbar across all views.
  - Interactive dropdown showing the latest 5 unread alerts with direct action links.
- **Deduplication Engine**:
  - `NotificationService::send()` checks for existing unread notifications of the same type and reference ID before inserting a new record.
  - Prevents uncontrolled duplicate alerts during repeated background checks.
- **Configurable Notification Rules**:
  - Admin settings for Low Stock, Out of Stock, Near Expiry, Expiry Warning Days, Recall alerts, and Approval alerts.

---

## 5. Barcode & Label Generation
- **Internal Barcode Generator**:
  - `BarcodeService::generateInternalBarcode()` creates unique 12-digit barcodes starting with internal retail prefix `200`.
  - Database uniqueness check with retry loops ensures absolute barcode collision resistance.
- **Native Pure-PHP Barcode Renderer**:
  - Native Code 128 (Subset B) SVG generator (`BarcodeService::generateCode128Svg()`).
  - Zero external paid APIs, zero external npm/gem dependencies, and 100% offline support.
- **Printing Templates**:
  - Printable sheets formatted for Small (40x25mm), Medium (50x30mm), and Large (60x40mm) thermal and sheet labels.
  - Built-in `@media print` CSS cleanly strips layout headers, sidebars, and backgrounds for clean hardware printing.
  - Supports bulk label printing with configurable quantity per batch.

---

## 6. Loyalty & Discounts
- **Loyalty Settings**: Configurable earn spend ratio (`loyalty_spend_per_point`), point redemption monetary value (`loyalty_point_redemption_value`), and minimum/maximum redemption thresholds.
- **Automated Point Earning**:
  - Integrated into POS checkout (`PosSaleService`): automatically calculates and credits earned points to customer account upon completed sale.
- **Proportional Reversal on Returns**:
  - Integrated into Sales Return processing (`SalesReturnService`): refunded amounts automatically calculate and reverse previously earned points, preventing illegitimate point retention.
- **Double Redemption & Over-Draft Protection**:
  - `LoyaltyService::redeemPoints()` uses `lockForUpdate()` within transactions to prevent race conditions and over-redemption.
- **Customer Points Ledger**: Complete immutable audit trail (`loyalty_transactions`) logging every earn, redeem, and return reversal transaction.
- **Promotional Coupons**:
  - Backend validation for active date ranges, minimum purchase thresholds, usage limits, and maximum discount caps.
  - Endpoint `api/coupons/validate` provides POS integration with immediate feedback.

---

## 7. Audit Logs & Forensic Accountability
- **Immutable Audit Trail**:
  - No update or delete endpoints exist for audit records.
  - Captures action, module, record type, record ID, IP address, user agent, old values, and new values.
- **Sensitive Field Redaction**:
  - Automatically purges passwords, password confirmations, remember tokens, API secrets, and 2FA keys prior to writing to the audit log.
- **Human-Readable Diff Viewer**:
  - `AuditLogController::show()` and `AuditService::formatDiff()` present clear before/after comparisons rather than raw JSON dumps.

---

## 8. Central Trash & Recovery
- **Unified Catalog**: Aggregates soft-deleted master records across Medicines, Customers, Suppliers, and Categories.
- **Conflict-Aware Restoration**:
  - Validates uniqueness constraints (such as duplicate active medicine SKU or conflicting customer phone number) before executing restoration.
  - Safe error reporting without database state corruption.
- **Permanent Purge Protection**: Restricts hard-deletion to records with no historical transactional dependencies (sales, purchases, ledger entries).

---

## 9. My Profile & Session Management
- **Personal Profile**:
  - Allows updating name, email, phone, and profile photo avatar with file validation.
  - Disallows modifying own role, staff ID, or security status.
- **Secure Password Change**:
  - Requires current password verification, strong password complexity, and confirmation.
- **Session Controls**:
  - Lists active database sessions with browser, IP address, and last activity timestamps.
  - Single-click *Logout Other Sessions* terminates all concurrent remote logins.

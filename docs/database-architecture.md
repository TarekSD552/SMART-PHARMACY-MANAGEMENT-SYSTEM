# SMART PHARMACY MANAGEMENT SYSTEM
## Phase 2: Complete Database Architecture & Core Data Foundation

This document details the complete, normalized, and enterprise-grade database schema created for the **Smart Pharmacy Management System**. It serves as the single source of truth for the data models, entity relationships, stock ledger, unit conversions, financial ledgers, and future scalability paths.

---

## 1. High-Level Entity Relationship Diagram (ERD)

```mermaid
erDiagram
    PHARMACIES ||--o{ STAFF_PROFILES : employs
    USERS ||--o| STAFF_PROFILES : has
    USERS ||--o{ SALES : processes
    USERS ||--o{ PURCHASES : creates
    USERS ||--o{ CASH_SHIFTS : operates
    USERS ||--o{ AUDIT_LOGS : generates

    SUPPLIERS ||--o{ PURCHASES : supplies
    SUPPLIERS ||--o{ PURCHASE_ORDERS : receives
    SUPPLIERS ||--o{ MEDICINE_BATCHES : provides
    SUPPLIERS ||--o{ SUPPLIER_PAYMENTS : paid_via

    MEDICINE_CATEGORIES ||--o{ MEDICINES : categorizes
    GENERIC_NAMES ||--o{ MEDICINES : classifies
    MANUFACTURERS ||--o{ MEDICINES : manufactures
    DOSAGE_FORMS ||--o{ MEDICINES : formulates
    UNITS ||--o{ MEDICINES : base_unit
    UNITS ||--o{ MEDICINE_UNIT_CONVERSIONS : packaging_unit

    MEDICINES ||--o{ MEDICINE_UNIT_CONVERSIONS : converts_to
    MEDICINES ||--o{ MEDICINE_BATCHES : contains
    MEDICINES ||--o{ STOCK_MOVEMENTS : tracks
    MEDICINES ||--o{ PURCHASE_ITEMS : purchased_in
    MEDICINES ||--o{ SALE_ITEMS : sold_in

    MEDICINE_BATCHES ||--o{ STOCK_MOVEMENTS : batch_ledger
    MEDICINE_BATCHES ||--o{ SALE_ITEMS : dispensed_from
    MEDICINE_BATCHES ||--o{ PURCHASE_ITEMS : received_into

    CUSTOMERS ||--o{ SALES : purchases
    CUSTOMERS ||--o{ PRESCRIPTIONS : holds
    CUSTOMERS ||--o{ CUSTOMER_PAYMENTS : pays
    CUSTOMERS ||--o{ LOYALTY_TRANSACTIONS : earns

    PRESCRIPTIONS ||--o{ PRESCRIPTION_ITEMS : contains
    PRESCRIPTIONS ||--o{ SALES : fulfills

    SALES ||--o{ SALE_ITEMS : includes
    SALES ||--o{ SALE_PAYMENTS : settled_by
    SALES ||--o{ SALES_RETURNS : returned_in

    ACCOUNTS ||--o{ ACCOUNT_TRANSACTIONS : records
    ACCOUNTS ||--o{ SALE_PAYMENTS : deposited_into
    ACCOUNTS ||--o{ EXPENSES : debited_from
    ACCOUNTS ||--o{ CUSTOMER_PAYMENTS : received_in
    ACCOUNTS ||--o{ SUPPLIER_PAYMENTS : paid_from

    CASH_REGISTERS ||--o{ CASH_SHIFTS : manages
    CASH_SHIFTS ||--o{ CASH_SHIFT_TRANSACTIONS : audits
```

---

## 2. Table Dictionary & Schema Specifications

The schema consists of **59 tables** (including 49 new Phase 2 domain tables) engineered with strict foreign key constraints, appropriate indexing on query paths, and financial field precision.

### 2.1 Business Profile & Staff Management
- **`pharmacies`**: Core business/store entity (`code`, `license_number`, `tax_number`, `currency`, `timezone`, `invoice_footer`, `status`). Prepared for single-location today and effortless branch referencing tomorrow.
- **`departments`**: Administrative and operational divisions (`Dispensary`, `Clinical`, `Inventory`, `Accounts`).
- **`designations`**: Professional job titles (`Chief Pharmacist`, `Cashier`, `Inventory Controller`).
- **`staff_profiles`**: Supporting details linked 1-to-1 with `users` table (`employee_code`, `joining_date`, `emergency_contact`, `national_id`, `salary`). Preserves Phase 1 authentication and RBAC cleanly.

### 2.2 Medicine Master & Flexible Unit Conversion
- **`medicine_categories`**: Therapeutic classifications (`Antibiotics`, `Analgesics`, `Antihypertensives`).
- **`generic_names`**: Active pharmacological chemical entities and contraindications.
- **`manufacturers`**: Pharmaceutical production houses (`Pfizer`, `Novartis`, `GSK`).
- **`dosage_forms`**: Physical administration types (`Tablet`, `Capsule`, `Syrup`, `Injection`).
- **`units`**: Standard reference measurement units (`Piece`, `Strip`, `Box`, `Bottle`, `Vial`).
- **`medicines`**: Central drug catalog with `sku`, `barcode`, `strength`, `shelf_location`, `reorder_level`, `min_stock`, `max_stock`, prescription flags, and tax rates.
- **`medicine_unit_conversions`**: **Flexible multiplier matrix**. Solves the pharmacy packaging challenge (e.g., 1 Box = 10 Strips = 100 Tablets). Enables purchasing in bulk (Boxes) and selling in fractional units (Strips or Tablets) with dedicated unit barcodes and pricing.

### 2.3 Batches & Inventory Stock Ledger
- **`medicine_batches`**: Multi-batch tracking. Each batch carries its own `batch_number`, `expiry_date` (indexed for FEFO), `purchase_cost`, `selling_price`, `received_quantity`, and `available_quantity`.
- **`stock_movements`**: **Immutable stock ledger**. Every inventory delta (Purchase, Sale, Return, Adjustment, Damage, Expiry, Recall) creates an audited movement record with `quantity_in`, `quantity_out`, `base_quantity`, `balance_after`, `unit_cost`, and polymorphic reference linking.
- **`stock_adjustments` & `stock_adjustment_items`**: Dual-entry manual adjustment tracking (increase/decrease) with approval state and unit cost subtotaling.
- **`stock_counts` & `stock_count_items`**: Physical stock audit reconciliation comparing `system_quantity` vs. `physical_quantity` and isolating discrepancy values.

### 2.4 Suppliers, Procurement & Purchases
- **`suppliers`**: Vendor records with `supplier_code`, credit limits, and contact coordinates.
- **`purchase_requests` & `purchase_request_items`**: Internal replenishment demand requisition with approval workflows.
- **`purchase_orders` & `purchase_order_items`**: Formal purchase commitments issued to vendors.
- **`purchases` & `purchase_items`**: Inbound goods delivery registry recording supplier invoices, batch creation, unit costs, discounts, and payment status (`unpaid`, `partially_paid`, `paid`).
- **`purchase_returns` & `purchase_return_items`**: Outbound returns to suppliers with debit references and reason tracking.

### 2.5 Customers, Prescriptions & Loyalty
- **`customers`**: Patient registry with `customer_code`, credit limit, opening balance, and nullable `user_id` (enabling seamless integration with a future Customer Portal).
- **`prescriptions` & `prescription_items`**: Clinical prescription registry capturing patient, doctor, hospital, dosage regimen (`1-0-1`), and dispensing status.
- **`loyalty_transactions`**: Ledger for customer reward points (`earn`, `redeem`, `adjustment`, `expire`) tied to POS sales.

### 2.6 Sales / POS & Payment Methods
- **`payment_methods`**: Configurable tenders (`cash`, `card`, `bank`, `mobile_banking`) mapped to chart of accounts.
- **`sales`**: POS transaction ledger with `invoice_number`, cashier ID, customer link, subtotal, discount, tax, grand total, paid, due, change, and payment status.
- **`sale_items`**: Line items recording dispensed `batch_id`, unit, quantity, retail `unit_price`, and **`unit_cost`** (historical batch purchase cost) to accurately compute `profit_margin`.
- **`sale_payments`**: Supports split payments per sale (e.g. paying part cash and part card).
- **`sales_returns`, `sales_return_items` & `refunds`**: Customer return handling with batch restock linkage and customer refund disbursement records.

### 2.7 Accounts, Ledgers & Settlement
- **`accounts`**: Chart of accounts representing cash drawers, bank accounts, and mobile clearing accounts.
- **`account_transactions`**: Financial transaction ledger recording credits and debits with running `balance_after` and polymorphic linking.
- **`customer_payments`**: Settlement ledger for customer credit / receivables.
- **`supplier_payments`**: Settlement ledger for accounts payable.
- **`expense_categories` & `expenses`**: Operational expense management with attachment paths and approval statuses.
- **`income_categories` & `other_incomes`**: Non-operational revenue streams.

### 2.8 Cash Registers & Daily Shifts
- **`cash_registers`**: Physical POS station hardware identifiers.
- **`cash_shifts`**: Cashier shift sessions tracking `opening_balance`, `closing_time`, `expected_closing_balance`, `actual_closing_balance`, and `difference`.
- **`cash_shift_transactions`**: Cash drawer audit trail for cash drops, float additions, and payouts.

### 2.9 Operations, Compliance & System Settings
- **`discount_rules` & `coupons`**: Promotional campaign rules with minimum purchase and date bounds.
- **`medicine_recalls` & `medicine_recall_items`**: Regulatory batch quarantine engine. Quarantined batches are flagged with `is_recalled = true` to prevent dispensary counter sales.
- **`approval_requests` & `approval_actions`**: Generic approval workflow engine supporting multi-tier authorization for purchases, stock adjustments, returns, and expenses.
- **`application_notifications` & `notification_rules`**: Internal dispensary alert queue for near-expiry, low stock, and security alerts.
- **`audit_logs`**: System audit trail capturing user, action, module, before/after JSON diffs, IP address, and browser agent.
- **`invoice_settings`**: Layout, thermal/A4 sizing, barcode, QR code, and header/footer configurations.
- **`settings`**: Scalable key-value configuration storage.

---

## 3. Core Architectural Mechanisms

### 3.1 Unit Conversion Logic (Pack / Strip / Piece)
The system treats the smallest indivisible form (e.g., Tablet, Capsule, Ampoule, Milliliter) as the **Base Unit**. All inventory balances in `medicine_batches` and `stock_movements` are tracked in base units.
The `medicine_unit_conversions` table establishes multipliers:
$$\text{Base Quantity} = \text{Input Quantity} \times \text{Conversion Factor}$$
- *Example*: 
  - Base Unit = `Tablet` (factor = 1.0)
  - Strip = 10 Tablets (factor = 10.0)
  - Box = 10 Strips = 100 Tablets (factor = 100.0)
  - When purchasing 5 Boxes: $5 \times 100 = 500$ Tablets added to stock ledger.
  - When selling 2 Strips: $2 \times 10 = 20$ Tablets deducted from batch balance.

### 3.2 FEFO (First Expire, First Out) Support
To prevent medication spoilage:
1. `expiry_date` is indexed on `medicine_batches`.
2. Dispensary queries prioritize batches where `is_blocked = false`, `is_recalled = false`, and `available_quantity > 0`, sorted by `expiry_date ASC`.
3. Batches with $\le 90$ days to expiration automatically reflect the `near_expiry` status.

### 3.3 Historical Cost & Profit Margins
Standard ERP systems frequently lose historical margin accuracy when supplier prices change. In this architecture:
- `sale_items.unit_cost` snapshots the exact purchase cost of the specific `medicine_batches` record being dispensed.
- Gross profit is calculated per line item and stored in `profit_margin`:
$$\text{profit\_margin} = (\text{unit\_price} - \text{unit\_cost} - \text{discount}) \times \text{quantity}$$

---

## 4. Future Expansion Strategy

| Future Horizon | Architectural Readiness in Phase 2 |
| :--- | :--- |
| **Multi-Branch / Warehouse** | `pharmacies` table exists as the tenant/store root. When multi-branch is scheduled, a `pharmacy_id` or `branch_id` can be referenced by stock locations and inventory transfers without schema refactoring. |
| **Customer Portal** | `customers.user_id` is defined as a nullable foreign key to `users`. Linking a customer to an authentication login requires zero migration changes. |
| **Mobile App & API** | All master entities have normalized relational structures, REST-ready status enums, and timestamped audit logs. |
| **Online Orders & Delivery** | `sales.status` supports `held` and `pending`; delivery addresses can link directly to customer profiles. |

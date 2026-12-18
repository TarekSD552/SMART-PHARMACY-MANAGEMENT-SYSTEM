# Phase 4A — Purchase, Stock Receiving & Supplier Payable System

## 1. Overview & Objectives

Phase 4A introduces a production-grade, mathematically consistent inbound procurement, stock receiving, and accounts payable workflow for the Smart Pharmacy Management System.

### Core Processing Flow
```text
Supplier
   ↓
Purchase (Header & Line Items)
   ↓
Medicine + Batch Lot + Expiry + Unit Conversion
   ↓
Stock Receiving (Atomic DB Transaction)
   ↓
Stock Movement Ledger (Audit Trail)
   ↓
Supplier Payable (Transaction-Driven)
   ↓
Supplier Payment Disbursement (Chart of Accounts Integration)
```

---

## 2. Purchase Lifecycle

The purchase workflow enforces strict separation between draft preparation and final stock receipt:

1. **DRAFT**:
   - Initial purchase order record saved with vendor, invoice reference, and intended lines.
   - **Zero inventory impact**: Batches are not created or updated; no stock movements are recorded.
   - **Zero financial payable**: Supplier payable balance is unaffected.
   - Unrestricted editing and ordinary deletion are permitted for authorized users.
2. **RECEIVED**:
   - Confirmed goods receipt. Executes inside **one atomic database transaction** with row-level locking (`lockForUpdate()`).
   - Validates active supplier, medicine catalog, batch rules, expiry dates, and unit conversions.
   - Mathematical conversion from purchase units to base units.
   - Creates or updates `MedicineBatch` records with cost-per-base-unit calculations.
   - Generates immutable `StockMovement` records (Movement Type: `purchase`).
   - Computes supplier payable and disburses optional immediate payments via chart of accounts.
   - **Idempotency Protection**: Once marked `received`, subsequent receive requests are rejected immediately. Ordinary editing and deletion are locked.
3. **COMPLETED**:
   - Status indicating complete fulfillment and accounting settlement.

---

## 3. Mathematical Unit Conversion Architecture

Purchasing occurs in commercial packaging units (Box, Strip, Bottle, Pack, Carton), while inventory and dispensing operate on the medicine's base unit (e.g., Tablet, Capsule, ml, Piece).

- **Conversion Resolution**:
  - If `purchase_unit_id == base_unit_id`: Conversion factor = `1.0`.
  - Otherwise, lookup configured conversion in `medicine_unit_conversions`.
  - **No Guesswork**: If unit conversion is missing, receiving is strictly blocked with:
    `"Unit conversion is not configured for this medicine."`
- **Base Quantity Formula**:
  $$\text{Base Quantity} = (\text{Quantity} + \text{Free Quantity}) \times \text{Conversion Factor}$$
- **Cost Allocation**:
  $$\text{Cost per Base Unit} = \frac{\text{Unit Cost}}{\text{Conversion Factor}}$$
- **Live Preview UX**: The procurement interface displays an instant conversion badge (e.g. `⇄ 5 Boxes = 500 Tablets`).

---

## 4. Batch & Lot Traceability

- **Multi-Batch Isolation**: Medicines can have multiple active batches with distinct expiry dates, costs, MRPs, and selling prices.
- **Batch Reuse vs Creation**:
  - If a batch with `medicine_id` + `batch_number` already exists, its `received_quantity` and `available_quantity` are incremented safely.
  - Otherwise, a new batch is created with near-expiry calculation ($\le 90$ days marks status as `near_expiry`).
- **Expiry Validation**:
  - If `expiry_date <= today`: Receiving is **blocked by default** to prevent expired stock entry.
  - If `manufacturing_date > expiry_date`: Blocked.

---

## 5. Free / Bonus Quantity Accounting

- Bonus/free quantities from suppliers (e.g., "Buy 10 Boxes, Get 1 Free"):
  - **Inventory Received**: 11 Boxes equivalent into stock.
  - **Financial Payable**: Computed strictly over the 10 paid boxes ($10 \times \text{Cost}$).
  - Free quantity does NOT inflate the supplier payable balance.

---

## 6. Supplier Payable & Chronological Ledger

- **Transaction-Driven Balance**:
  $$\text{Outstanding Due} = \text{Opening Balance} + \sum \text{Received Purchases} - \sum \text{Supplier Payments}$$
- **Ledger Entries**:
  - Initial Opening Balance (Credit)
  - Purchases (Credit / Incurred Payable)
  - Payments (Debit / Settled Payable)
  - Running balance computed chronologically.
- **Overpayment Protection**:
  - Payment amount $> \text{Outstanding Due}$ is rejected to prevent artificial negative liabilities.

---

## 7. Financial Chart of Accounts Integration

- Disbursing a supplier payment creates an atomic `account_transactions` debit record:
  - Account `current_balance` is decremented.
  - Transaction type: `TransactionType::DEBIT` (Outflow).
  - Linked to `SupplierPayment` reference.

---

## 8. Role-Based Access Control (RBAC)

Granular permissions protect all endpoints:
- `purchases.view` / `purchase.view`
- `purchases.create` / `purchase.create`
- `purchases.edit` / `purchase.edit`
- `purchases.delete` / `purchase.delete`
- `purchases.receive` / `purchase.receive`
- `purchases.payment` / `purchase.payment`
- `suppliers.payment` / `supplier.payment`
- `suppliers.ledger` / `supplier.ledger`

---

## 9. Verification & Automated Test Coverage

The Phase 4A test suite (`tests/Feature/PhaseFourAPurchaseSystemTest.php`) covers all 12 core requirements:
1. `test_draft_purchase_saves_without_affecting_stock_or_payable` (Requirement 55)
2. `test_purchase_receiving_updates_batches_and_stock_ledger_with_conversion` (Requirement 56)
3. `test_free_bonus_quantity_increases_stock_without_increasing_payable` (Requirement 57)
4. `test_same_medicine_with_multiple_batches_remain_independently_traceable` (Requirement 58)
5. `test_duplicate_receive_is_strictly_prevented` (Requirement 59)
6. `test_transaction_rollback_cleans_up_on_failure` (Requirement 60)
7. `test_purchase_payment_flow_and_supplier_ledger` (Requirement 61)
8. `test_full_payment_sets_due_to_zero_and_status_to_paid` (Requirement 62)
9. `test_overpayment_is_rejected` (Requirement 63)
10. `test_expired_batch_receiving_is_blocked` (Requirement 64)
11. `test_missing_unit_conversion_blocks_receiving_without_guessing` (Requirement 65)
12. `test_unauthorized_user_cannot_perform_restricted_purchase_actions` (Requirement 66)

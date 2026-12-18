# Phase 4C — Sales Return, Refund, Purchase Return & Exact Stock Reversal Documentation

## 1. Executive Overview

Phase 4C implements a production-grade, traceable, and mathematically sound Return, Refund, and Stock Reversal engine for the Smart Pharmacy Management System. The architecture strictly adheres to the core principle:

> **Every return must be traceable to the original transaction. Never create stock or money from an unverified return.**

---

## 2. Sales Return Lifecycle

```
Original Sale Invoice (Completed)
   │
   ├── Lookup Sale (Invoice #, Sale #, Customer)
   │
   ├── Load Eligible Items (Calculate: Sold Qty - Already Returned = Max Returnable)
   │
   ├── User Inputs: Return Quantities, Disposition, Return Reason
   │
   ├── Server-side Validation & Concurrency Lock (`lockForUpdate`)
   │     ├─ Over-return rejection: `requested_qty <= max_returnable`
   │     ├─ Disposition inspection: auto-downgrades to 'expired' or 'quarantine' if batch expired/blocked
   │     └─ Historical pricing recalculation (proportional discount and tax allocation)
   │
   ├── Settlement Division:
   │     ├─ If Sale has Due: Reduce Due first (`due_adjusted = min(due, return_value)`)
   │     └─ Remainder: Cash/Digital Refund (`refunded_amount = return_value - due_adjusted`)
   │
   ├── Atomic Database Transaction Execution:
   │     ├─ Create `sales_returns` record (status: `completed`)
   │     ├─ Create `sales_return_items` records
   │     ├─ Stock Update: If disposition == 'restock', increment exact batch `available_quantity`
   │     ├─ Stock Movement: Log `SALES_RETURN` (in) or `DAMAGED`/`EXPIRED` (zero in)
   │     ├─ Sale Update: Adjust `due_amount`, `payment_status`, and `return_status`
   │     ├─ Financial Entries: Create `refunds` row and `AccountTransaction` DEBIT outflow
   │     ├─ Customer Ledger: Record Sales Return credit and Refund debit
   │     └─ Audit Trail: Write structured audit record
```

---

## 3. Exact Batch Reversal Strategy

When FEFO allocates medicine across multiple batches at the point of sale (e.g., 20 units from Batch A and 30 units from Batch B):
1. **Traceability to SaleItem**: Each distinct batch is represented as an explicit `SaleItem` row with foreign keys to `batch_id`, historical `unit_cost`, historical `unit_price`, and `base_quantity`.
2. **Deterministic Reversal**: Return requests specify the exact `sale_item_id`. When a customer returns items from that specific line, inventory is restored to the **exact batch** from which it was dispensed.
3. **No Arbitrary Restocking**: The system strictly forbids returning items to generic or currently active batches.
4. **Unit Conversion Preservation**: Base unit restoration is derived from historical conversion ratios (`base_quantity / quantity`) captured at the time of sale, protecting against subsequent conversion master changes.

---

## 4. Stock Disposition Architecture

Not all returned customer items should be put back on dispensary shelves:
- **Restock / Sellable**: Condition is intact, packaging unopened, batch is valid, not recalled, and unexpired. Batch `available_quantity` is incremented and a `SALES_RETURN` stock ledger entry is recorded.
- **Damaged**: Unsellable physical stock. Batch `available_quantity` is NOT incremented. Logged with `DAMAGED` stock movement with 0 quantity in.
- **Expired**: Even if the user selected 'restock', the server checks `$batch->expiry_date->isPast()`. If the batch expired after the sale, disposition is automatically overridden to `expired`, blocking sellable stock restoration.
- **Quarantine / Recalled**: If the batch is flagged as recalled (`is_recalled = true`) or blocked (`is_blocked = true`), the disposition is forced to `quarantine`, preventing unsafe dispensation.

---

## 5. Refund & Financial Calculations

All return values are computed using **original historical economics**:
- **Gross Subtotal**: `Return Qty * Original Unit Price`
- **Line Discount Allocation**: Proportional to return quantity: `(Return Qty / Sold Qty) * Original Line Discount`
- **Tax Allocation**: Proportional reversal: `(Return Qty / Sold Qty) * Original Line Tax`
- **Net Return Value**: `Subtotal - Discount Allocation + Tax Allocation`

### Customer Due Adjustment Rule:
1. If the sale was fully paid (`due_amount == 0`), the full return value becomes a cash or digital refund.
2. If the sale has outstanding due (`due_amount > 0`):
   - `Due Adjusted = min(Current Due, Total Return Value)`
   - `Refund Amount = Total Return Value - Due Adjusted`
   - Outstanding invoice due is decreased by `Due Adjusted`.
   - Only the excess refundable amount generates an immediate cash/digital account outflow.

---

## 6. Purchase Return Lifecycle

```
Original Purchase (Received)
   │
   ├── Lookup Purchase (Purchase #, Supplier)
   │
   ├── Load Returnable Items:
   │     ├─ Original Paid Qty & Free Qty
   │     ├─ Already Returned Paid & Free
   │     └─ Physical Batch Stock Check (`batch.available_quantity`)
   │
   ├── Over-Return & Current Stock Validation:
   │     ├─ `return_paid <= remaining_paid`
   │     ├─ `return_free <= remaining_free`
   │     └─ `(return_paid + return_free) * conversion_factor <= batch.available_quantity`
   │
   ├── Financial Return Valuation:
   │     ├─ Paid Quantity: `Return Paid Qty * Historical Purchase Cost - Discount + Tax`
   │     └─ Free Quantity: Decrements physical stock but yields 0.00 financial credit
   │
   ├── Settlement Division:
   │     ├─ Reduce Supplier Payable: `due_adjusted = min(purchase_due, return_value)`
   │     └─ Supplier Refund Receivable: `refund_amount = return_value - due_adjusted`
   │
   ├── Atomic Database Transaction Execution:
   │     ├─ Deduct exact batch: `batch.available_quantity -= base_deduct`
   │     ├─ Create `stock_movements` with `movement_type = PURCHASE_RETURN`
   │     ├─ Update Purchase `due_amount` and `return_status`
   │     ├─ If immediate refund received: Create `SupplierRefund`, credit Account
   │     ├─ Update Supplier Ledger
   │     └─ Audit Trail
```

---

## 7. Available Batch Stock Capping (Requirement 38, 86)

A pharmacy cannot physically ship items back to a supplier if those items have already been dispensed or sold to patients:
- Before any purchase return is approved or processed, the system locks the exact received `MedicineBatch` row and validates:
  $$\text{Requested Return Base Units} \le \text{Current Batch } \mathtt{available\_quantity}$$
- If stock is insufficient, the transaction is rejected with an explicit validation error stating current physical batch stock.

---

## 8. Concurrency & Double-Submit Protection

1. **Pessimistic Locking**: `DB::transaction()` with `lockForUpdate()` is applied to the original `Sale` / `Purchase`, line items, and batch records.
2. **Re-computation Under Lock**: Already-returned quantities are recalculated inside the transaction lock from confirmed return records.
3. **Idempotent Guard**: If a concurrent or double-clicked request is submitted, subsequent operations evaluate the updated already-returned quantities and fail validation before mutating inventory or balances.

---

## 9. Immutability of Finalized Returns

1. **No Edit**: `edit` and `update` routes on completed returns throw 403 Forbidden with messages informing staff that finalized financial and inventory records cannot be altered.
2. **No Deletion**: `destroy` actions are strictly blocked to preserve continuous audit and financial ledgers.
3. **Controlled Reversal**: Any further business adjustments require a distinct, auditable contra-transaction.

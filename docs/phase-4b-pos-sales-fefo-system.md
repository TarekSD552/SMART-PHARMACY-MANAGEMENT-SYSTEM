# Phase 4B — POS, Sales, FEFO, Customer Payment & Invoice System Architecture

## 1. Overview & Architecture

Phase 4B implements a production-grade, fast, keyboard-first, and concurrency-safe Point of Sale (POS) and Sales management system for the Smart Pharmacy Management System.

Built entirely on the verified Phase 2 database schema, the system enforces real business calculations with zero artificial or hard-coded totals. It is integrated seamlessly with multi-batch inventory, FEFO batch allocation, historical purchase cost tracking (COGS), multi-tender split payments, customer receivables, double-entry financial ledger accounting, and thermal (80mm) + A4 invoice generation.

---

## 2. Sale Lifecycle

```
Draft / Active Cart (Browser)
      ↓
(Optional) Hold Sale (Persisted with status='draft', stock untouched)
      ↓
Resume Held Sale (Stock and prices re-validated in real-time)
      ↓
Checkout Request (With UUID idempotency_key)
      ↓
DB Transaction with Pessimistic Row Locking (`lockForUpdate`)
      ↓
1. Validate Cashier, Customer & Cart Items
2. Unit Conversion to Base Units
3. FEFO Allocation across Eligible Batches
4. Server-Side Price & Tax Calculation
5. Authorization Checks (Discount / Price Override RBAC)
6. Customer Credit Limit Check (for partial/due sales)
7. Stock Deductions (`medicine_batches.quantity` & `medicines.total_stock`)
8. Stock Movement Journal Entry (`StockMovement` type SALE)
9. Sale Record Creation (`Sale` status completed)
10. Item & Batch Allocation Records (`SaleItem` with historical cost)
11. Multi-tender Payment Records (`SalePayment`)
12. Financial Inflow Transactions (`Transaction` type CREDIT to linked accounts)
13. Customer Balance & Audit Log Tracking
      ↓
Commit Transaction
      ↓
Invoice Generation (Thermal 80mm or A4 Print View)
```

---

## 3. FEFO (First Expired, First Out) Algorithm

Pharmacy regulations require medicines nearing expiration to be dispensed before newer stock.

### Allocation Rules
1. **Safety Filters**: Only batches where:
   - `is_active = 1`
   - `status = 'available'`
   - `expiry_date > CURDATE()` (Expired batches are strictly blocked)
   - `quantity > 0`
2. **Deterministic Sort Order**:
   - `ORDER BY expiry_date ASC, created_at ASC, id ASC`
   - This provides deterministic tie-breaking for batches sharing the identical expiration date.
3. **Multi-Batch Allocation**:
   - When a requested quantity exceeds the available stock of the first batch, the algorithm automatically consumes the remainder from subsequent valid batches in strict FEFO order.
   - Example: Selling 50 units when Batch A has 20 (expiring 2026-10-01) and Batch B has 100 (expiring 2027-01-01):
     - Batch A provides 20 units.
     - Batch B provides 30 units.
4. **Manual Batch Selection**:
   - Authorized users with `pos.manual-batch` permission can bypass FEFO to select a specific batch.
   - Even in manual mode, safety filters remain non-negotiable: expired, recalled, or blocked batches cannot be selected.
5. **Near-Expiry Warning**:
   - Batches with expiration within 90 days are visually flagged with an amber badge for cashier awareness, without being blocked if still valid.

---

## 4. Unit Conversion & Stock Deduction Mathematics

Medicines are stocked in base units (e.g., Tablets, Pieces, ml). However, pharmacists frequently dispense boxes or strips.

### Conversion Architecture
- **Base Unit**: The canonical unit in which `medicine_batches.quantity` and `medicines.total_stock` are stored.
- **Conversion Factor**: A multiplier defined in `medicine_unit_conversions` or `medicines.units`.
  - Example: `1 Box = 10 Strips`, `1 Strip = 10 Tablets` -> `1 Box = 100 Tablets` (multiplier = 100).
- **Mathematical Deduction**:
  $$\text{Base Quantity} = \text{Sale Quantity} \times \text{Conversion Multiplier}$$
  - Selling 2 Boxes (multiplier 100) deducts 200 base units from inventory.
- **Selling Price Hierarchy**:
  - If a unit has a dedicated `selling_price` in its conversion table, that price is used.
  - Otherwise, price is calculated as:
    $$\text{Unit Price} = \text{Base Unit Price} \times \text{Conversion Multiplier}$$

---

## 5. Historical Purchase Cost & Profit Preservation

Accurate Gross Profit and COGS (Cost of Goods Sold) calculations cannot rely on current medicine purchase prices, as stock is acquired over time at varying costs.

- Every `SaleItem` records the exact `unit_cost` of the batch from which it was allocated.
- When a line item splits across multiple batches with different purchase costs:
  - Separate `SaleItem` rows or allocation metadata track the respective batch cost for each slice.
- **Item Gross Profit**:
  $$\text{Line Profit} = \text{Line Total Net} - (\text{Allocated Base Qty} \times \text{Batch Unit Cost})$$
- This guarantees audit-proof historical profit reporting regardless of future supplier price increases.

---

## 6. Concurrency Protection & Double-Submit Safeguards

In high-volume pharmacies with concurrent cashiers, overselling and race conditions are mitigated at the database layer:

1. **Pessimistic Locking (`lockForUpdate`)**:
   - When checking out, target rows in `medicine_batches` and `medicines` are locked using `SELECT ... FOR UPDATE` inside an atomic transaction.
   - Cashier B's transaction waits until Cashier A completes or rolls back, preventing simultaneous depletion below zero.
2. **Re-validation Inside Transaction**:
   - Stock availability is verified *after* acquiring row locks.
3. **Idempotency Key Protection**:
   - Every checkout payload includes a client-generated UUID `idempotency_key`.
   - If the same key is submitted within 120 seconds (e.g. double-click, network retry), the system retrieves the existing sale rather than re-executing deduction or payment.

---

## 7. Customer Receivable & Credit Limit Architecture

1. **Walk-in Customer Rule**:
   - Walk-in customers (`customer_id` is null or code is `WALK-IN`) are permitted for full-cash or fully settled transactions only.
   - Partial or due sales to walk-in customers are rejected.
2. **Credit Limit Enforcement**:
   - For identifiable customers with a configured `credit_limit > 0`:
     $$\text{Existing Outstanding Due} + \text{New Invoice Due} \le \text{Credit Limit}$$
   - Transactions exceeding the limit are blocked unless explicitly authorized.
3. **Customer Ledger Service**:
   - Outstanding balances are computed from actual transaction history (`Sale` due amounts minus `CustomerPayment` amounts).
   - Payments are booked against specific invoices or the customer's oldest outstanding receivables.
   - Over-collection beyond outstanding due is rejected.
   - Every payment logs an inflow `Transaction` (`TransactionType::CREDIT`) into the chosen active financial `Account`.

---

## 8. Multi-Tender & Split Payments

POS supports splitting the total bill across multiple active payment methods:
- **Cash**: Automatically calculates change tendered. Change is not customer due.
- **Digital / Bank (bKash, Nagad, Card, Rocket)**: Requires transaction reference or slip number. Full card numbers are never stored.
- **Due**: Handled as an accounts receivable balance for identified customers.
- Each payment tender creates an independent `SalePayment` linked to the designated financial `Account`.

---

## 9. Hold and Resume Cart Architecture

- Cashiers can place a customer's active cart on hold (`SaleStatus::DRAFT`).
- The entire cart state, customer ID, discounts, and item selections are serialized to `sales.cart_payload`.
- **Zero Premature Deductions**: Holding a sale **never** deducts inventory, never generates account entries, and never posts receivables.
- **Resuming**: When resumed, prices and batch stock are fully re-validated against current live inventory before completing the checkout.

---

## 10. Role-Based Access Control (RBAC) & Security

Phase 4B enforces fine-grained permissions:
- `sales.view`: View sales list, detail views, and receipts.
- `sales.create` / `sales.complete`: Access POS and finalize sales.
- `sales.hold` / `sales.cancel-held`: Place carts on hold or discard held carts.
- `sales.reprint`: Reprint past invoices.
- `pos.discount`: Apply manual line-item or order-level discounts beyond default rules.
- `pos.price-override`: Override selling prices at POS checkout (logged to audit trail).
- `pos.manual-batch`: Manually select a specific batch instead of standard FEFO.
- `customer.payment`: Collect customer due balances.
- `customer.ledger`: Inspect chronological customer accounts ledger.

---

## 11. Invoice Formats

1. **Thermal Receipt (80mm)**:
   - Optimized for thermal roll printers with clean dashed borders, high-contrast monospace typography, no extraneous margins, and automatic cut formatting.
2. **A4 Standard Invoice**:
   - Formal invoice layout with company header, logo, customer details, tax breakdown, payment status stamp, and terms/signature blocks.

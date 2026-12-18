# Phase 4D — Advanced Inventory, Stock Taking, Expiry, Recall & Reorder System Documentation

## 1. Architectural Overview & Single Source of Truth
In accordance with Core Pharmacy Principles (Phase 1 through Phase 4C), **Inventory quantity is never directly edited or overwritten**. Every quantity delta is transactionally explainable and bound to an immutable `StockMovement` ledger entry with exact batch traceability (`batch_id`), base unit normalization (`base_quantity`), user attribution, and timestamping.

The system source of truth derives from:
$$\text{Current Physical Batch Stock} = \text{Initial Received Quantity} + \sum \text{Stock Movements (In - Out)}$$

### Sellable Stock Definition
Physical stock on shelves does not equal sellable inventory available for retail POS dispensing. The system enforces strict real-time filtering:
A batch is sellable if and only if:
1. `available_quantity > 0`
2. `is_blocked == false` (not in quarantine)
3. `is_recalled == false` (not recalled)
4. `status NOT IN ('expired', 'recalled', 'depleted', 'blocked')`
5. `expiry_date > today()`

---

## 2. Implemented Subsystems

### 2.1 Advanced Inventory Dashboard
- **Dynamic Real Metrics**:
  - Total Active Medicines & Batches
  - Available Sellable Stock & Total Cost Basis Valuation
  - Low Stock & Out-of-Stock Counts
  - Near Expiry (<=90d) & Expired Batches Count
  - Damaged Write-Off & Quarantined Batches
  - Recalled Units On-Hand
  - Potential Financial Risk vs Confirmed Financial Loss
- **Interactive Visualizations**:
  - Valuation by Category Breakdown
  - Expiry Risk Distribution Timeline (Critical <=30d, Warning 31-90d, Healthy)
  - Monthly Inventory In vs Out Movements

### 2.2 Human-Readable Packaging Conversion
Where multi-tier packaging units exist for a medicine (e.g. 1 Box = 10 Strips = 100 Tablets):
- 537 Tablets displays dynamically as **5 Boxes, 3 Strips, 7 Tablets**.
- Base internal mathematical consistency is always preserved in integer/decimal base units.

### 2.3 Batch-Wise Stock & Immutable Stock Ledger
- Complete batch lifecycle inspection: Batch Number, Expiry Date, Manufacturing Date, Unit Purchase Cost, MRP, Selling Price, and Computed Holding Value.
- Chronological stock ledger with filtering by movement type (`PURCHASE`, `SALE`, `SALES_RETURN`, `PURCHASE_RETURN`, `ADJUSTMENT_INCREASE`, `ADJUSTMENT_DECREASE`, `STOCK_COUNT_GAIN`, `STOCK_COUNT_LOSS`, `DAMAGED`, `DISPOSAL`, `QUARANTINE`).

### 2.4 Controlled Stock Adjustments & Approvals
- **Adjustment Types**: `Adjustment In (+)` and `Adjustment Out (-)`.
- **Predefined Categorical Reasons**: Damaged, Broken, Expired, Theft/Loss, Found Stock, Data Correction, Disposal.
- **Strict Guardrails**:
  - Negative Stock Prevention: Rejects any Adjustment Out exceeding batch available balance.
  - Strict Unit Conversion: Multiplies by packaging conversion factor to base units. Missing unit conversion aborts the request.
  - Approval Lifecycle: `draft` &rarr; `pending_approval` &rarr; `approved` &rarr; `applied`.
  - Atomic Ledger & Double-Apply Protection: Pessimistic locking (`lockForUpdate()`) and state check prevent duplicate application.

### 2.5 Physical Stocktaking & Variance Reconciliation
- **Session Scopes**: All Medicines, Specific Category, Specific Manufacturer, or Selected Medicines.
- **Snapshot Baseline**: Captures immutable system quantities at session creation.
- **Variance Formulas**:
  $$\text{Variance} = \text{Physical Count} - \text{System Snapshot}$$
  $$\text{Value Difference} = \text{Variance} \times \text{Batch Purchase Cost}$$
- **Discrepancy Ledger Application**:
  - Positive Variance (&gt; 0) generates `STOCK_COUNT_GAIN` movement.
  - Negative Variance (&lt; 0) generates `STOCK_COUNT_LOSS` movement.
  - Double apply protection blocks duplicate posting.

### 2.6 Damaged Stock Management
- Immediate write-off and stock deduction for broken, leaked, crushed, or degraded medicines.
- Instantly creates `DAMAGED` stock movement and marks batches depleted if quantity reaches zero.

### 2.7 Quarantine & Blocked Batches
- Quarantined stock physically remains in pharmacy records but is instantly excluded from POS dispensary search and FEFO allocation.
- Safe release workflow: Revalidates that batch is unexpired and not subject to active recall before releasing back to sellable inventory.

### 2.8 Expiry Management & Loss Estimation
- Real-time window classification:
  - Expired: Passed expiry date (Confirmed financial loss).
  - Critical: Expiring within 30 days.
  - Warning: Expiring within 31–90 days.
  - Upcoming: Expiring within 91–180 days.
  - Safe expired batch disposal generates `DISPOSAL` movement and audit logging.

### 2.9 Medicine Recalls & Patient Traceability
- Targets specific batches rather than blind medicine-wide wipeouts.
- **Active Recall Effect**: Automatically locks target batch and blocks POS sales.
- **Patient/Sales Traceability**: Reconstructs past sales from batch allocation records, identifying affected customers, sale dates, invoice numbers, and dispensing staff.
- **Resolution**: Explicit supervisor choice (Release if cleared, Destroy/Dispose, Return to Supplier, or Keep Blocked).

### 2.10 Low Stock, Reorder Suggestions & Purchase Draft Integration
- Deterministic Reorder Suggestions:
  $$\text{Target Level} = \max(\text{Reorder Level} \times 2, \text{Min Stock} \times 2, \text{Preferred Reorder Quantity})$$
  $$\text{Suggested Order Qty} = \max(0, \text{Target Level} - \text{Sellable Stock})$$
- Direct 1-Click Purchase Draft Creation: Pre-fills purchase order with suggested quantity, preferred vendor, and last historical acquisition cost.

### 2.11 Auditing, Concurrency & RBAC
- Granular permissions for all actions: `inventory.view`, `inventory.ledger`, `inventory.adjustment.*`, `stock-count.*`, `quarantine.*`, `damaged.*`, `expiry.*`, `recall.*`, `reorder.*`.
- Concurrency protected with database row-level locks and transactional rollbacks on any failure.

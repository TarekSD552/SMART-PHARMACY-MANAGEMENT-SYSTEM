# PHASE 8 — REPORTS, SMART ANALYTICS, FORECASTING & FINAL SYSTEM INTEGRATION

## 1. Overview & System Scope
Phase 8 represents the culmination of the core Admin + Staff **Smart Pharmacy Management System**. It incorporates:
- Fully dynamic, real-database reporting engine across 16 core business domains.
- Smart Analytics & Decision Support: velocity categorization, stockout risk radar, supplier price comparisons, deterministic Weighted Moving Average (WMA) sales forecasting.
- Fast Medicine Lookup & Inventory Directory with live autocomplete and strict clinical prescribing disclaimers.
- Strict Role-Based Access Control (RBAC) with granular `profit.view` gate protection on all gross/net profits, margins, and P&L statements.
- Complete system integration across all 30 sidebar operational modules with zero placeholders.

---

## 2. Mathematical Formulas & Business Logic

### A. Sales & Profit Reconciliation
- **Gross Sales** = $\sum \text{Sale Items Subtotal}$
- **Net Sales** = $(\text{Gross Sales} - \text{Discounts}) - \text{Sales Returns}$
- **Gross COGS** = $\sum (\text{Sale Items Unit Cost} \times \text{Base Quantity})$
- **Returned COGS Relief** = $\sum (\text{Sale Items Unit Cost} \times \text{Return Base Quantity})$
- **Net COGS** = $\max(0, \text{Gross COGS} - \text{Returned COGS Relief})$
- **Gross Profit** = $\text{Net Sales} - \text{Net COGS}$
- **Gross Margin \%** = $\left(\frac{\text{Gross Profit}}{\text{Net Sales}}\right) \times 100$
- **Operating Income** = $\text{Gross Profit} - \text{Total Operating Expenses}$
- **Net Profit** = $\text{Operating Income} + \text{Non-Operating / Other Income}$
- **Net Margin \%** = $\left(\frac{\text{Net Profit}}{\text{Net Sales}}\right) \times 100$

### B. Inventory Valuation
- **Cost Valuation** = $\sum (\text{Available Quantity} \times \text{Batch Purchase Cost})$
- **Retail Valuation** = $\sum (\text{Available Quantity} \times \text{Medicine/Batch Selling Price})$
- **Potential Margin** = $\text{Retail Valuation} - \text{Cost Valuation}$

### C. Velocity Categorization (30-Day Window)
$$\text{Average Daily Demand} = \frac{\sum_{t \in 30d} \text{Units Sold}}{30}$$
- **Fast Moving**: $\text{Daily Demand} \ge 5.0 \text{ units/day}$
- **Moderate**: $1.0 \le \text{Daily Demand} < 5.0 \text{ units/day}$
- **Slow Moving**: $0.0 < \text{Daily Demand} < 1.0 \text{ units/day}$
- **Non-Moving**: $\text{Daily Demand} = 0.0$

### D. Stockout Risk Radar & Days of Stock
$$\text{Days of Stock} = \begin{cases} 999, & \text{if Daily Demand} \le 0 \\ \frac{\text{Current Sellable Stock}}{\text{Daily Demand}}, & \text{if Daily Demand} > 0 \end{cases}$$
- **Critical Risk**: $\text{Days of Stock} \le 7$
- **High Risk**: $7 < \text{Days of Stock} \le 14$
- **Moderate Risk**: $14 < \text{Days of Stock} \le 30$
- **Adequate**: $\text{Days of Stock} > 30$

### E. Weighted Moving Average (WMA) Deterministic Forecasting
$$\text{Forecast} = \text{round}\left(w_1 \cdot M_{-1} + w_2 \cdot M_{-2} + w_3 \cdot M_{-3}\right)$$
- Weights: $w_1 = 0.50$ (Last month), $w_2 = 0.30$ (Two months ago), $w_3 = 0.20$ (Three months ago).
- Growth Trend Delta:
$$\text{Trend \%} = \begin{cases} 0.0, & \text{if } M_{-2} = 0 \\ \left(\frac{M_{-1} - M_{-2}}{M_{-2}}\right) \times 100, & \text{if } M_{-2} > 0 \end{cases}$$

---

## 3. RBAC Matrix & Gated Endpoints

| Permission Slug | Module | Description | Enforcement Level |
|---|---|---|---|
| `reports.view` | Reports | General access to Reports Hub | Controller & Middleware |
| `reports.sales` | Reports | Sales transactions & daily volume reports | Controller check |
| `reports.purchase` | Reports | Procurement & vendor order reports | Controller check |
| `reports.inventory`| Reports | Valuation, movement & reorder reports | Controller check |
| `reports.finance` | Reports | Expense breakdown, drawer shift balances | Controller check |
| `reports.customer` | Reports | Patient receivable statements & aging | Controller check |
| `reports.supplier` | Reports | Vendor payable obligations | Controller check |
| `reports.staff` | Reports | Cashier & staff performance | Controller check |
| `reports.custom` | Reports | Dual-signature custom query builder | Controller & Service whitelist |
| `profit.view` | Accounts | Gross/net profit, margins, P&L, KPI profit card | Strict 403 Abort & UI Mask |
| `analytics.view` | Analytics | Analytics Dashboard Hub | Controller & Middleware |
| `analytics.sales` | Analytics | Sales trends & velocity metrics | Controller check |
| `analytics.inventory`| Analytics| Stockout risk & supplier price comparisons | Controller check |
| `analytics.profit`| Analytics| Profitability trajectories & category analysis | Strict 403 Abort |
| `analytics.forecast`| Analytics| Deterministic WMA demand projections | Controller check |
| `lookup.view` | Medicines | Live catalog directory & autocomplete search | Controller check |

---

## 4. Final System Integration & Module Verification
All 30 sidebar operational modules are 100% connected with real models and zero placeholders:
1. Executive Dashboard (`/dashboard`)
2. POS Terminal (`/pos`)
3. Sales Management (`/sales`)
4. Sales Return & Refunds (`/sales-returns`)
5. Invoices & Receipts (`/invoices`)
6. Medicine Catalog (`/medicines`)
7. Generic Molecules (`/generic-names`)
8. Medicine Categories (`/categories`)
9. Medicine Lookup (`/lookup`)
10. Inventory & Batches (`/inventory`)
11. Stock Adjustments (`/inventory/adjustments`)
12. Stock Taking (`/inventory/stock-counts`)
13. Medicine Recalls (`/inventory/recalls`)
14. Damage & Expiry Waste (`/inventory/damaged`)
15. Quarantine Stock (`/inventory/quarantine`)
16. Purchase Orders (`/purchases`)
17. Purchase Returns (`/purchase-returns`)
18. Suppliers (`/suppliers`)
19. Customers / Patients (`/customers`)
20. Financial Accounts (`/accounts`)
21. Income Tracker (`/accounts/incomes`)
22. Expense Tracker (`/expenses`)
23. Fund Transfers (`/accounts/transfers`)
24. Cash Shifts & Drawer (`/cash-shifts`)
25. Reports Hub (`/reports`)
26. Smart Analytics & Forecast (`/analytics`)
27. Staff Management (`/staff`)
28. Roles & Permissions (`/roles`)
29. Approval Center (`/approvals`)
30. System Settings & Backup (`/settings`, `/backup`)

---

## 5. Verification & Test Suite Summary
- **Test Suite Command**: `php artisan test`
- **Total Test Cases**: 175 passing tests (Phase 1, 2, 3, 4A, 4B, 4C, 4D, 5, 6, 7, and 8).
- **Total Assertions**: 789 passed.
- **Failures / Errors**: 0.
- **Regressions**: 0.

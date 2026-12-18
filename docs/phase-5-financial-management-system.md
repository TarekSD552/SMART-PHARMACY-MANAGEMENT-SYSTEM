# Phase 5 — Accounts, Cash Register, Expenses, Receivable/Payable & P&L Foundation

## 1. Accounting Principle & Financial Source of Truth
- **Transaction-Driven Architecture**: Account balances are NEVER silently modified. Every movement of funds is backed by an `AccountTransaction` with date, account, direction (credit/debit), amount, running balance, user, reference polymorphic relation, and notes.
- **Transactional Synchronization**: Account cached balances (`accounts.current_balance`) are synchronized using database transactions with row-level locking (`lockForUpdate()`) to prevent race conditions and phantom updates.
- **Opening Balance Traceability**: Creating an account with an opening balance automatically posts an immutable `OPENING_BALANCE` transaction (`reference_type = Account::class`), establishing an unbroken ledger trail. Casual updates to opening balance after transactions exist are prohibited.

## 2. Financial Accounts & Payment Method Mapping
- **Accounts Supported**: Physical Cash Drawers, Bank Accounts, Mobile Financial Services (bKash, Nagad, Rocket), Card Settlement Accounts, and custom accounts.
- **Configurable Attributes**: Account Name, Account Type (`cash`, `bank`, `mobile_banking`, `other`), Account Number/IBAN, Opening Balance, Current Balance, Status, Is Default, and Negative Balance Policy (`allow_negative`).
- **Payment Method Mapping**: Payment methods (Cash, Card, bKash, Nagad) are mapped to designated financial accounts (`payment_methods.account_id`). Split POS payments allocate each portion to its respective account.

## 3. Fund Transfer Engine
- **Atomicity**: Fund transfers execute in a single database transaction.
- **Dual Ledger**: Creates linked `TRANSFER_OUT` (debit from source) and `TRANSFER_IN` (credit to destination).
- **Validation**: Source != Destination, Amount > 0, Source has sufficient balance if overdraft prohibited, accounts active, user authorized.
- **Transfer Fee Support**: Transfer fee is separately accounted for as an outflow transaction from the source account.
- **Rollback Guarantee**: If either debit or credit fails, both entries roll back immediately.

## 4. Income & Expense Management
- **Income (Non-Sales Revenue)**: Dedicated `OtherIncome` module for clinic consultation, diagnostic commissions, rent, and miscellaneous earnings. Automatically posts account credit transactions. Sales revenue is strictly kept in the sales ledger to eliminate double-counting.
- **Expense Lifecycle**:
  - `draft`: Editable, no money movement.
  - `pending_approval`: Submitted for managerial sign-off, no money movement.
  - `approved`: Sign-off completed, ready for disbursement.
  - `paid`: Outflow transaction posted to account, balance updated atomically.
- **Immutability & Safety**: Paid expenses cannot be edited in amount or account, and cannot be deleted. Soft-deletes are restricted to draft/pending states with RBAC.

## 5. Customer Receivables & Due Collection
- **Transaction-Driven Receivables**: Customer due balances derive from `sales.due_amount - customer_payments.amount`.
- **Due Collection Integration**: Reuses `CustomerLedgerService::recordPayment()`, creating customer payment records, crediting mapped accounts, updating customer ledgers, and logging audit trails.
- **Overpayment Guard**: Payments exceeding outstanding invoice/customer due are rejected.
- **Receivable Aging**: Bucketed into Current (0-30 days), 31-60 days, 61-90 days, and 90+ days based on invoice dates.

## 6. Supplier Payables & Supplier Payments
- **Transaction-Driven Payables**: Derives from verified `purchases.due_amount - supplier_payments.amount`. Unpaid purchases do NOT generate fake cash outflows.
- **Payment Integration**: Reuses `SupplierPaymentService::recordPayment()`, deducting from target accounts with row locks, reducing purchase/supplier due, and posting debit account transactions.
- **Payable Aging**: Bucketed into Current (0-30 days), 31-60 days, 61-90 days, and 90+ days based on purchase invoice dates.

## 7. Cash Register & Cashier Shift Lifecycle
- **Shift State Machine**:
  - `CLOSED` → `OPEN SHIFT` (Records cashier, register, opening cash float).
  - `ACTIVE TRANSACTIONS` (POS cash sales, cash due collections, drawer cash-in/out, cash refunds, cash expenses).
  - `CLOSE SHIFT` (Cashier enters actual counted cash).
  - `RECONCILIATION` (System computes expected cash and variance: shortage or excess).
- **Expected Cash Calculation**:
  `Expected Cash = Opening Cash + Cash Sales + Cash Customer Collections + Drawer Cash In - Cash Refunds - Cash Expenses - Supplier Cash Payments - Drawer Cash Out`
  Non-cash digital payments (bKash, cards, banks) are strictly excluded from the physical drawer calculation.
- **Closing Safety & Idempotency**: Shift closing is atomic and protected against double-closing via state verification and database locking. Closed shifts are immutable.

## 8. Revenue vs Cash Collection & Purchase vs Payment
- **Revenue vs Collection**: Sales revenue represents total invoiced value; cash collection represents actual payments received. Sales with customer due reflect the full revenue in P&L while tracking the unpaid balance in receivables.
- **Purchase vs Payment**: Medicine purchases represent inventory asset additions; supplier payments represent cash outflows. Unpaid purchases increase supplier payables without impacting immediate cash flow or operating expenses.

## 9. Profit & Loss Foundation & Historical COGS
- **Historical COGS Calculation**: COGS is computed per sale item as `quantity * historical_batch_cost` recorded at checkout from the allocated batch. Current medicine purchase price increases never alter historical COGS.
- **Sales Return COGS Reversal**: Returned medicines reverse COGS proportionally: `return_quantity * original_batch_unit_cost`, properly adjusting Net COGS and Gross Profit.
- **Purchases are Inventory Assets**: Medicine purchases are NOT treated as operating expenses; inventory cost enters P&L only upon medicine sale via COGS.
- **P&L Formula**:
  - `Net Sales = Completed Gross Sales - Completed Sales Returns`
  - `Gross Profit = Net Sales - Net COGS`
  - `Net Operating Profit = Gross Profit + Other Income - Operating Expenses`
  - `Gross Margin % = (Gross Profit / Net Sales) * 100`
  - `Net Margin % = (Net Profit / Net Sales) * 100`

## 10. RBAC, Profit Privacy & Audit Logging
- **Profit Privacy**: Sensitive profitability data (`Gross Profit`, `Net Profit`, margins) is guarded by the `profit.view` permission. Users without this permission receive HTTP 403 Forbidden on P&L routes and profit KPI cards are omitted from financial views.
- **Audit Logging**: All financial actions (account creation, opening balance posting, income recording, expense approval and payment, fund transfers, shift open/close, supplier/customer payments) write structured audit log entries.

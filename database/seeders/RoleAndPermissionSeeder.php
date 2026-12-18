<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleAndPermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Initial Roles
        $rolesData = [
            [
                'name' => 'Super Admin',
                'slug' => 'super_admin',
                'description' => 'Complete system control, full administrative access and configuration rights.',
                'is_system' => true,
            ],
            [
                'name' => 'Admin',
                'slug' => 'admin',
                'description' => 'Pharmacy management, inventory, purchases, sales, and staff management.',
                'is_system' => true,
            ],
            [
                'name' => 'Manager',
                'slug' => 'manager',
                'description' => 'Oversees day-to-day operations, approvals, inventory, and shift reports.',
                'is_system' => true,
            ],
            [
                'name' => 'Pharmacist',
                'slug' => 'pharmacist',
                'description' => 'Dispenses medicines, checks prescriptions, medicine lookup, and handles sales.',
                'is_system' => true,
            ],
            [
                'name' => 'Cashier',
                'slug' => 'cashier',
                'description' => 'Handles POS billing, shift register, and invoice printing.',
                'is_system' => true,
            ],
            [
                'name' => 'Inventory Staff',
                'slug' => 'inventory_staff',
                'description' => 'Manages stock in/out, supplier purchases, stock taking, and expiry tracking.',
                'is_system' => true,
            ],
        ];

        $roles = [];
        foreach ($rolesData as $role) {
            $roles[$role['slug']] = Role::updateOrCreate(
                ['slug' => $role['slug']],
                $role
            );
        }

        // 2. Permission Foundation
        // Actions: view, create, edit, delete, approve, export, print
        $modules = [
            'dashboard' => 'Dashboard',
            'pos' => 'POS & Sales',
            'medicines' => 'Medicines',
            'inventory' => 'Inventory',
            'purchases' => 'Purchases',
            'suppliers' => 'Suppliers',
            'customers' => 'Customers',
            'prescriptions' => 'Prescriptions',
            'reports' => 'Reports',
            'staff' => 'Staff Management',
            'settings' => 'Settings',
        ];

        $actions = [
            'view' => 'View',
            'create' => 'Create',
            'edit' => 'Edit',
            'delete' => 'Delete',
            'approve' => 'Approve',
            'export' => 'Export',
            'print' => 'Print',
        ];

        $allPermissionIds = [];

        foreach ($modules as $modSlug => $modName) {
            foreach ($actions as $actSlug => $actName) {
                // Some combinations may not be applicable everywhere, but provides standard RBAC foundation
                $slug = "{$modSlug}.{$actSlug}";
                $permission = Permission::updateOrCreate(
                    ['slug' => $slug],
                    [
                        'name' => "{$actName} {$modName}",
                        'module' => $modName,
                        'description' => "Permission to {$actName} in {$modName} module.",
                    ]
                );
                $allPermissionIds[] = $permission->id;
            }
        }

        // Additional granular domain permissions for Phase 4A
        $extraPermissions = [
            'purchases.receive' => ['name' => 'Receive Purchases', 'module' => 'Purchases', 'desc' => 'Permission to inspect and receive inbound purchase stock.'],
            'purchases.payment' => ['name' => 'Payment Purchases', 'module' => 'Purchases', 'desc' => 'Permission to record payment on purchases.'],
            'suppliers.payment' => ['name' => 'Supplier Payments', 'module' => 'Suppliers', 'desc' => 'Permission to disburse supplier payable payments.'],
            'suppliers.ledger' => ['name' => 'Supplier Ledger', 'module' => 'Suppliers', 'desc' => 'Permission to view supplier statement and ledger.'],
            // Singular aliases for flexible RBAC matching
            'purchase.view' => ['name' => 'View Purchase (Alias)', 'module' => 'Purchases', 'desc' => 'Alias for purchases.view'],
            'purchase.create' => ['name' => 'Create Purchase (Alias)', 'module' => 'Purchases', 'desc' => 'Alias for purchases.create'],
            'purchase.edit' => ['name' => 'Edit Purchase (Alias)', 'module' => 'Purchases', 'desc' => 'Alias for purchases.edit'],
            'purchase.delete' => ['name' => 'Delete Purchase (Alias)', 'module' => 'Purchases', 'desc' => 'Alias for purchases.delete'],
            'purchase.receive' => ['name' => 'Receive Purchase (Alias)', 'module' => 'Purchases', 'desc' => 'Alias for purchases.receive'],
            'purchase.payment' => ['name' => 'Payment Purchase (Alias)', 'module' => 'Purchases', 'desc' => 'Alias for purchases.payment'],
            'supplier.payment' => ['name' => 'Supplier Payment (Alias)', 'module' => 'Suppliers', 'desc' => 'Alias for suppliers.payment'],
            'supplier.ledger' => ['name' => 'Supplier Ledger (Alias)', 'module' => 'Suppliers', 'desc' => 'Alias for suppliers.ledger'],
            // Phase 4B Specific POS and Sales Permissions
            'sales.view' => ['name' => 'View Sales', 'module' => 'POS & Sales', 'desc' => 'Permission to view sales transactions and lists.'],
            'sales.create' => ['name' => 'Create Sale', 'module' => 'POS & Sales', 'desc' => 'Permission to initiate a new POS checkout.'],
            'sales.complete' => ['name' => 'Complete Sale', 'module' => 'POS & Sales', 'desc' => 'Permission to finalize and charge a sale.'],
            'sales.hold' => ['name' => 'Hold Sale', 'module' => 'POS & Sales', 'desc' => 'Permission to place a cart on hold.'],
            'sales.cancel-held' => ['name' => 'Cancel Held Sale', 'module' => 'POS & Sales', 'desc' => 'Permission to cancel a held sale.'],
            'sales.reprint' => ['name' => 'Reprint Invoice', 'module' => 'POS & Sales', 'desc' => 'Permission to reprint sales invoices.'],
            'pos.access' => ['name' => 'Access POS', 'module' => 'POS & Sales', 'desc' => 'Permission to access the POS terminal screen.'],
            'pos.discount' => ['name' => 'Apply Discount', 'module' => 'POS & Sales', 'desc' => 'Permission to apply line or invoice discounts.'],
            'pos.manual-batch' => ['name' => 'Manual Batch Selection', 'module' => 'POS & Sales', 'desc' => 'Permission to manually choose a specific batch instead of auto-FEFO.'],
            'pos.price-override' => ['name' => 'Override Selling Price', 'module' => 'POS & Sales', 'desc' => 'Permission to manually override medicine unit selling price.'],
            'customer.payment' => ['name' => 'Customer Due Collection', 'module' => 'Customers', 'desc' => 'Permission to collect customer receivable payments.'],
            'customer.ledger' => ['name' => 'Customer Ledger', 'module' => 'Customers', 'desc' => 'Permission to view customer statement and ledger.'],
            'customers.payment' => ['name' => 'Customer Payments (Alias)', 'module' => 'Customers', 'desc' => 'Alias for customer.payment'],
            'customers.ledger' => ['name' => 'Customer Ledger (Alias)', 'module' => 'Customers', 'desc' => 'Alias for customer.ledger'],
            // Phase 4C Returns & Refunds Permissions
            'sales-return.view' => ['name' => 'View Sales Returns', 'module' => 'Returns & Refunds', 'desc' => 'Permission to view customer sales return records.'],
            'sales-return.create' => ['name' => 'Create Sales Return', 'module' => 'Returns & Refunds', 'desc' => 'Permission to initiate customer sales return.'],
            'sales-return.approve' => ['name' => 'Approve Sales Return', 'module' => 'Returns & Refunds', 'desc' => 'Permission to approve pending sales returns.'],
            'sales-return.complete' => ['name' => 'Complete Sales Return', 'module' => 'Returns & Refunds', 'desc' => 'Permission to finalize and restock sales return.'],
            'sales-return.refund' => ['name' => 'Process Customer Refund', 'module' => 'Returns & Refunds', 'desc' => 'Permission to disburse refund cash/digital payment.'],
            'sales-return.print' => ['name' => 'Print Return Receipt', 'module' => 'Returns & Refunds', 'desc' => 'Permission to print return credit notes.'],
            'purchase-return.view' => ['name' => 'View Purchase Returns', 'module' => 'Returns & Refunds', 'desc' => 'Permission to view purchase returns to suppliers.'],
            'purchase-return.create' => ['name' => 'Create Purchase Return', 'module' => 'Returns & Refunds', 'desc' => 'Permission to initiate purchase return.'],
            'purchase-return.approve' => ['name' => 'Approve Purchase Return', 'module' => 'Returns & Refunds', 'desc' => 'Permission to approve pending purchase returns.'],
            'purchase-return.complete' => ['name' => 'Complete Purchase Return', 'module' => 'Returns & Refunds', 'desc' => 'Permission to finalize and deduct stock for purchase return.'],
            'purchase-return.supplier-refund' => ['name' => 'Record Supplier Refund', 'module' => 'Returns & Refunds', 'desc' => 'Permission to record supplier refund money received.'],
            'returns.override-window' => ['name' => 'Override Return Window', 'module' => 'Returns & Refunds', 'desc' => 'Permission to return items outside standard return window.'],
            'returns.non-sellable-disposition' => ['name' => 'Process Non-Sellable Return', 'module' => 'Returns & Refunds', 'desc' => 'Permission to route return to damaged/expired waste.'],
            // Phase 4D Advanced Inventory & Stock Management Permissions
            'inventory.ledger' => ['name' => 'View Stock Ledger', 'module' => 'Inventory', 'desc' => 'Permission to view complete inventory movement ledger.'],
            'inventory.valuation' => ['name' => 'View Inventory Valuation', 'module' => 'Inventory', 'desc' => 'Permission to view stock valuation and cost breakdown.'],
            'inventory.adjustment.view' => ['name' => 'View Stock Adjustments', 'module' => 'Inventory', 'desc' => 'Permission to view stock adjustment vouchers.'],
            'inventory.adjustment.create' => ['name' => 'Create Stock Adjustment', 'module' => 'Inventory', 'desc' => 'Permission to initiate stock adjustment in/out.'],
            'inventory.adjustment.approve' => ['name' => 'Approve Stock Adjustment', 'module' => 'Inventory', 'desc' => 'Permission to approve pending stock adjustments.'],
            'inventory.adjustment.apply' => ['name' => 'Apply Stock Adjustment', 'module' => 'Inventory', 'desc' => 'Permission to apply adjustments and update inventory.'],
            'stock-count.view' => ['name' => 'View Stock Counts', 'module' => 'Inventory', 'desc' => 'Permission to view physical stock count sessions.'],
            'stock-count.create' => ['name' => 'Create Stock Count', 'module' => 'Inventory', 'desc' => 'Permission to initiate physical stocktaking session.'],
            'stock-count.submit' => ['name' => 'Submit Stock Count', 'module' => 'Inventory', 'desc' => 'Permission to submit physical count entries for review.'],
            'stock-count.approve' => ['name' => 'Approve Stock Count', 'module' => 'Inventory', 'desc' => 'Permission to approve stock count variances.'],
            'stock-count.apply' => ['name' => 'Apply Stock Count Variance', 'module' => 'Inventory', 'desc' => 'Permission to reconcile variances and adjust stock.'],
            'expiry.view' => ['name' => 'View Expiry Tracking', 'module' => 'Inventory', 'desc' => 'Permission to monitor expiring and expired batches.'],
            'expiry.process' => ['name' => 'Process Expired Stock', 'module' => 'Inventory', 'desc' => 'Permission to write off or dispose expired stock.'],
            'recall.view' => ['name' => 'View Medicine Recalls', 'module' => 'Inventory', 'desc' => 'Permission to view recall registry and history.'],
            'recall.create' => ['name' => 'Create Medicine Recall', 'module' => 'Inventory', 'desc' => 'Permission to initiate medicine batch recall.'],
            'recall.approve' => ['name' => 'Approve Medicine Recall', 'module' => 'Inventory', 'desc' => 'Permission to approve batch recall requests.'],
            'recall.activate' => ['name' => 'Activate Medicine Recall', 'module' => 'Inventory', 'desc' => 'Permission to block recalled batches from dispensary.'],
            'recall.resolve' => ['name' => 'Resolve Medicine Recall', 'module' => 'Inventory', 'desc' => 'Permission to resolve and clear recall actions.'],
            'reorder.view' => ['name' => 'View Reorder Suggestions', 'module' => 'Inventory', 'desc' => 'Permission to view low stock and reorder alerts.'],
            'reorder.manage' => ['name' => 'Manage Reorder Levels', 'module' => 'Inventory', 'desc' => 'Permission to configure reorder thresholds and purchase drafts.'],
            'quarantine.view' => ['name' => 'View Quarantined Stock', 'module' => 'Inventory', 'desc' => 'Permission to view blocked/quarantined batches.'],
            'quarantine.manage' => ['name' => 'Manage Quarantine', 'module' => 'Inventory', 'desc' => 'Permission to block or release quarantined batches.'],
            'damaged.view' => ['name' => 'View Damaged Stock', 'module' => 'Inventory', 'desc' => 'Permission to view damaged inventory reports.'],
            'damaged.manage' => ['name' => 'Record Damaged Stock', 'module' => 'Inventory', 'desc' => 'Permission to write off broken/damaged inventory.'],
            // Dot-notation aliases
            'sales.return' => ['name' => 'Sales Return (Alias)', 'module' => 'Returns & Refunds', 'desc' => 'Alias for sales-return.create'],
            'purchases.return' => ['name' => 'Purchase Return (Alias)', 'module' => 'Returns & Refunds', 'desc' => 'Alias for purchase-return.create'],
            // Phase 5 Financial & Cash Register Permissions
            'accounts.view' => ['name' => 'View Accounts', 'module' => 'Accounts', 'desc' => 'Permission to view financial accounts and balances.'],
            'accounts.create' => ['name' => 'Create Account', 'module' => 'Accounts', 'desc' => 'Permission to create new financial accounts.'],
            'accounts.edit' => ['name' => 'Edit Account', 'module' => 'Accounts', 'desc' => 'Permission to modify financial account settings.'],
            'accounts.transaction-view' => ['name' => 'View Account Ledger', 'module' => 'Accounts', 'desc' => 'Permission to view account transaction ledger.'],
            'income.view' => ['name' => 'View Incomes', 'module' => 'Accounts', 'desc' => 'Permission to view manual/other business income.'],
            'income.create' => ['name' => 'Record Income', 'module' => 'Accounts', 'desc' => 'Permission to record non-sales business income.'],
            'expense.view' => ['name' => 'View Expenses', 'module' => 'Accounts', 'desc' => 'Permission to view business operating expenses.'],
            'expense.create' => ['name' => 'Create Expense', 'module' => 'Accounts', 'desc' => 'Permission to enter new expenses.'],
            'expense.edit' => ['name' => 'Edit Expense', 'module' => 'Accounts', 'desc' => 'Permission to modify draft expenses.'],
            'expense.approve' => ['name' => 'Approve Expense', 'module' => 'Accounts', 'desc' => 'Permission to approve pending expenses.'],
            'expense.pay' => ['name' => 'Disburse Expense Payment', 'module' => 'Accounts', 'desc' => 'Permission to execute expense cash/bank outflow.'],
            'cash-in.create' => ['name' => 'Record Cash In', 'module' => 'Accounts', 'desc' => 'Permission to inject owner capital or authorized cash in.'],
            'cash-out.create' => ['name' => 'Record Cash Out', 'module' => 'Accounts', 'desc' => 'Permission to record authorized cash out.'],
            'transfer.view' => ['name' => 'View Transfers', 'module' => 'Accounts', 'desc' => 'Permission to view account fund transfers.'],
            'transfer.create' => ['name' => 'Create Fund Transfer', 'module' => 'Accounts', 'desc' => 'Permission to execute inter-account fund transfers.'],
            'transfer.approve' => ['name' => 'Approve Fund Transfer', 'module' => 'Accounts', 'desc' => 'Permission to approve large fund transfers.'],
            'receivable.view' => ['name' => 'View Receivables', 'module' => 'Accounts', 'desc' => 'Permission to view customer outstanding receivables and aging.'],
            'receivable.collect' => ['name' => 'Collect Receivable', 'module' => 'Accounts', 'desc' => 'Permission to collect customer receivables.'],
            'payable.view' => ['name' => 'View Payables', 'module' => 'Accounts', 'desc' => 'Permission to view supplier payables and aging.'],
            'payable.pay' => ['name' => 'Pay Supplier Payable', 'module' => 'Accounts', 'desc' => 'Permission to disburse supplier payments.'],
            'cash-register.view' => ['name' => 'View Cash Registers', 'module' => 'Cash Register', 'desc' => 'Permission to view cash registers.'],
            'cash-register.manage' => ['name' => 'Manage Cash Registers', 'module' => 'Cash Register', 'desc' => 'Permission to configure and add cash registers.'],
            'cash-shift.open' => ['name' => 'Open Cash Shift', 'module' => 'Cash Register', 'desc' => 'Permission to start a cashier shift.'],
            'cash-shift.close' => ['name' => 'Close Cash Shift', 'module' => 'Cash Register', 'desc' => 'Permission to close cashier shift and count cash.'],
            'cash-shift.view-all' => ['name' => 'View All Shifts', 'module' => 'Cash Register', 'desc' => 'Permission to view shift history across all cashiers.'],
            'financial.pnl' => ['name' => 'View Profit and Loss', 'module' => 'Accounts', 'desc' => 'Permission to view pharmacy P&L statements.'],
            'financial.export' => ['name' => 'Export Financial Data', 'module' => 'Accounts', 'desc' => 'Permission to export accounts, shift, and P&L summaries.'],
            'profit.view' => ['name' => 'View Sensitive Profit Data', 'module' => 'Accounts', 'desc' => 'Permission to view gross profit, net profit, and profit margins.'],
            // Phase 6 Management, Administration & Control Permissions
            'staff.view' => ['name' => 'View Staff', 'module' => 'Staff', 'desc' => 'Permission to view staff members and profiles.'],
            'staff.create' => ['name' => 'Create Staff', 'module' => 'Staff', 'desc' => 'Permission to create new staff accounts.'],
            'staff.edit' => ['name' => 'Edit Staff', 'module' => 'Staff', 'desc' => 'Permission to modify staff details and status.'],
            'staff.delete' => ['name' => 'Delete / Deactivate Staff', 'module' => 'Staff', 'desc' => 'Permission to deactivate or remove staff.'],
            'roles.view' => ['name' => 'View Roles & Permissions', 'module' => 'Roles & Permissions', 'desc' => 'Permission to view roles and permission matrix.'],
            'roles.create' => ['name' => 'Create Role', 'module' => 'Roles & Permissions', 'desc' => 'Permission to create custom user roles.'],
            'roles.edit' => ['name' => 'Edit Role Permissions', 'module' => 'Roles & Permissions', 'desc' => 'Permission to modify role permissions and matrix.'],
            'roles.delete' => ['name' => 'Delete Role', 'module' => 'Roles & Permissions', 'desc' => 'Permission to remove custom roles.'],
            'approvals.view' => ['name' => 'View Approval Center', 'module' => 'Approvals', 'desc' => 'Permission to view operational approval queue.'],
            'approvals.action' => ['name' => 'Approve or Reject Requests', 'module' => 'Approvals', 'desc' => 'Permission to approve or reject requests with audit.'],
            'notifications.view' => ['name' => 'View Notifications', 'module' => 'Notifications', 'desc' => 'Permission to view in-app alerts and notifications.'],
            'notifications.manage' => ['name' => 'Manage Notification Rules', 'module' => 'Notifications', 'desc' => 'Permission to configure alert rules and thresholds.'],
            'barcodes.view' => ['name' => 'View Barcode & Labels', 'module' => 'Barcode & Labels', 'desc' => 'Permission to view barcode manager and preview labels.'],
            'barcodes.generate' => ['name' => 'Generate Internal Barcode', 'module' => 'Barcode & Labels', 'desc' => 'Permission to generate internal barcodes for medicines.'],
            'barcodes.print' => ['name' => 'Print Barcode Labels', 'module' => 'Barcode & Labels', 'desc' => 'Permission to print single and bulk barcode label sheets.'],
            'loyalty.view' => ['name' => 'View Loyalty & Discounts', 'module' => 'Loyalty & Discounts', 'desc' => 'Permission to view customer points and discount campaigns.'],
            'loyalty.manage' => ['name' => 'Manage Loyalty & Points', 'module' => 'Loyalty & Discounts', 'desc' => 'Permission to configure rules and adjust points.'],
            'coupons.view' => ['name' => 'View Coupons', 'module' => 'Loyalty & Discounts', 'desc' => 'Permission to view promotional coupon codes.'],
            'coupons.manage' => ['name' => 'Manage Coupons', 'module' => 'Loyalty & Discounts', 'desc' => 'Permission to create, edit and toggle coupons.'],
            'audit.view' => ['name' => 'View Audit Trail', 'module' => 'Audit Logs', 'desc' => 'Permission to view system audit logs and change diffs.'],
            'trash.view' => ['name' => 'View Trash & Recovery', 'module' => 'Trash & Recovery', 'desc' => 'Permission to view soft-deleted records.'],
            'trash.restore' => ['name' => 'Restore Trashed Records', 'module' => 'Trash & Recovery', 'desc' => 'Permission to restore deleted medicines and customers.'],
            'trash.purge' => ['name' => 'Purge Trashed Records', 'module' => 'Trash & Recovery', 'desc' => 'Permission to permanently delete eligible records.'],
            'profile.view' => ['name' => 'View Profile', 'module' => 'Profile', 'desc' => 'Permission to view personal profile and sessions.'],
            'profile.edit' => ['name' => 'Edit Profile', 'module' => 'Profile', 'desc' => 'Permission to update personal profile and change password.'],
            // Phase 7 System Tools, Security, Backup, Invoice & Settings
            'import.view' => ['name' => 'View Import Hub', 'module' => 'Import / Export', 'desc' => 'Permission to view import center and upload previews.'],
            'import.execute' => ['name' => 'Execute Data Import', 'module' => 'Import / Export', 'desc' => 'Permission to execute CSV/Excel data imports.'],
            'export.view' => ['name' => 'View Export Hub', 'module' => 'Import / Export', 'desc' => 'Permission to view export center and available datasets.'],
            'export.execute' => ['name' => 'Execute Data Export', 'module' => 'Import / Export', 'desc' => 'Permission to export system catalogs and transaction data.'],
            'invoice.view' => ['name' => 'View Invoices', 'module' => 'Invoices', 'desc' => 'Permission to view sales invoices and receipt ledger.'],
            'invoice.print' => ['name' => 'Print Invoices', 'module' => 'Invoices', 'desc' => 'Permission to print thermal receipts and A4 invoices.'],
            'invoice.export' => ['name' => 'Export Invoices', 'module' => 'Invoices', 'desc' => 'Permission to export invoice records.'],
            'invoice.settings' => ['name' => 'Configure Invoices', 'module' => 'Invoices', 'desc' => 'Permission to customize invoice templates and print layouts.'],
            'backup.view' => ['name' => 'View Backups', 'module' => 'Backup & Restore', 'desc' => 'Permission to view disaster recovery dashboard and backup history.'],
            'backup.create' => ['name' => 'Create Backup', 'module' => 'Backup & Restore', 'desc' => 'Permission to generate database and storage backup snapshots.'],
            'backup.download' => ['name' => 'Download Backup', 'module' => 'Backup & Restore', 'desc' => 'Permission to download backup archive files.'],
            'backup.restore' => ['name' => 'Restore Backup', 'module' => 'Backup & Restore', 'desc' => 'High-privilege permission to restore database from backup.'],
            'backup.delete' => ['name' => 'Delete Backup', 'module' => 'Backup & Restore', 'desc' => 'Permission to delete archived backup files.'],
            'backup.settings' => ['name' => 'Configure Backups', 'module' => 'Backup & Restore', 'desc' => 'Permission to configure automated backup frequency and retention.'],
            'security.view' => ['name' => 'View Security Center', 'module' => 'Security', 'desc' => 'Permission to view security dashboard and KPIs.'],
            'security.events' => ['name' => 'View Security Events', 'module' => 'Security', 'desc' => 'Permission to inspect security event log and failed logins.'],
            'security.settings' => ['name' => 'Configure Security', 'module' => 'Security', 'desc' => 'Permission to configure rate limits, password rules and IP allowlists.'],
            'security.2fa-reset' => ['name' => 'Reset User 2FA', 'module' => 'Security', 'desc' => 'Permission to reset two-factor authentication for users.'],
            'security.session-revoke' => ['name' => 'Revoke User Sessions', 'module' => 'Security', 'desc' => 'Permission to revoke remote active device sessions.'],
            'settings.view' => ['name' => 'View Settings', 'module' => 'Settings', 'desc' => 'Permission to view system configurations.'],
            'settings.general' => ['name' => 'Manage General Settings', 'module' => 'Settings', 'desc' => 'Permission to update pharmacy information and branding.'],
            'settings.pos' => ['name' => 'Manage POS Settings', 'module' => 'Settings', 'desc' => 'Permission to configure POS policies and limits.'],
            'settings.inventory' => ['name' => 'Manage Inventory Settings', 'module' => 'Settings', 'desc' => 'Permission to configure inventory thresholds and FEFO.'],
            'settings.financial' => ['name' => 'Manage Financial Settings', 'module' => 'Settings', 'desc' => 'Permission to configure accounts and payment routing.'],
            'settings.security' => ['name' => 'Manage Security Settings', 'module' => 'Settings', 'desc' => 'Permission to update security policies and IP allowlists.'],
            'settings.maintenance' => ['name' => 'Run System Maintenance', 'module' => 'Settings', 'desc' => 'Permission to trigger safe application cache flushing and diagnostics.'],
            // Phase 8 Reports & Smart Analytics Permissions
            'reports.sales' => ['name' => 'Sales Reports', 'module' => 'Reports', 'desc' => 'Permission to generate detailed sales and invoice reports.'],
            'reports.purchase' => ['name' => 'Purchase Reports', 'module' => 'Reports', 'desc' => 'Permission to generate procurement and supplier purchase reports.'],
            'reports.inventory' => ['name' => 'Inventory Reports', 'module' => 'Reports', 'desc' => 'Permission to generate stock, valuation, expiry and movement reports.'],
            'reports.finance' => ['name' => 'Financial Reports', 'module' => 'Reports', 'desc' => 'Permission to view P&L, expense and ledger reports.'],
            'reports.customer' => ['name' => 'Customer Reports', 'module' => 'Reports', 'desc' => 'Permission to view customer statement and due reports.'],
            'reports.supplier' => ['name' => 'Supplier Reports', 'module' => 'Reports', 'desc' => 'Permission to view supplier statement and payable reports.'],
            'reports.staff' => ['name' => 'Staff Reports', 'module' => 'Reports', 'desc' => 'Permission to view operational cashier and staff performance.'],
            'reports.custom' => ['name' => 'Custom Report Builder', 'module' => 'Reports', 'desc' => 'Permission to design and execute whitelisted custom reports.'],
            'analytics.view' => ['name' => 'View Smart Analytics', 'module' => 'Analytics', 'desc' => 'Permission to access the Smart Analytics decision-support dashboard.'],
            'analytics.sales' => ['name' => 'Sales Trend Analytics', 'module' => 'Analytics', 'desc' => 'Permission to inspect sales velocity and trend comparisons.'],
            'analytics.inventory' => ['name' => 'Inventory Risk Analytics', 'module' => 'Analytics', 'desc' => 'Permission to inspect stockout risks and reorder recommendations.'],
            'analytics.profit' => ['name' => 'Profitability Analytics', 'module' => 'Analytics', 'desc' => 'Permission to view profit margins and category profitability.'],
            'analytics.forecast' => ['name' => 'Demand Forecasting', 'module' => 'Analytics', 'desc' => 'Permission to access explainable sales and unit demand forecasts.'],
            'lookup.view' => ['name' => 'Medicine Lookup', 'module' => 'Medicines', 'desc' => 'Permission to use rapid real-time medicine inventory lookup.'],
        ];

        foreach ($extraPermissions as $slug => $data) {
            $perm = Permission::updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $data['name'],
                    'module' => $data['module'],
                    'description' => $data['desc'],
                ]
            );
            $allPermissionIds[] = $perm->id;
        }

        // Assign all permissions to Super Admin and Admin
        $roles['super_admin']->permissions()->sync($allPermissionIds);
        $roles['admin']->permissions()->sync($allPermissionIds);

        // Assign specific permissions to Manager
        $managerPermissions = Permission::whereIn('module', ['Dashboard', 'POS & Sales', 'Medicines', 'Inventory', 'Purchases', 'Suppliers', 'Customers', 'Prescriptions', 'Reports', 'Analytics', 'Profile', 'Invoices', 'Import / Export'])
            ->pluck('id');
        $roles['manager']->permissions()->sync($managerPermissions);

        // Assign specific permissions to Pharmacist
        $pharmacistPermissions = Permission::whereIn('module', ['Dashboard', 'POS & Sales', 'Medicines', 'Prescriptions', 'Customers', 'Profile', 'Invoices'])
            ->whereIn('slug', [
                'dashboard.view',
                'pos.view', 'pos.create', 'pos.print', 'pos.access', 'pos.manual-batch',
                'sales.view', 'sales.create', 'sales.complete', 'sales.hold', 'sales.cancel-held', 'sales.reprint',
                'medicines.view', 'medicines.create', 'medicines.edit', 'lookup.view',
                'prescriptions.view', 'prescriptions.create', 'prescriptions.edit', 'prescriptions.approve',
                'customers.view', 'customers.create', 'customer.payment', 'customer.ledger',
                'customers.payment', 'customers.ledger',
                'profile.view', 'profile.edit',
                'invoice.view', 'invoice.print',
            ])->pluck('id');
        $roles['pharmacist']->permissions()->sync($pharmacistPermissions);

        // Assign specific permissions to Cashier
        $cashierPermissions = Permission::whereIn('slug', [
            'dashboard.view',
            'pos.view', 'pos.create', 'pos.print', 'pos.access',
            'sales.view', 'sales.create', 'sales.complete', 'sales.hold', 'sales.cancel-held', 'sales.reprint',
            'customers.view', 'customers.create', 'customer.payment', 'customer.ledger',
            'customers.payment', 'customers.ledger',
            'medicines.view',
            'cash-register.view',
            'cash-shift.open',
            'cash-shift.close',
            'profile.view', 'profile.edit',
            'invoice.view', 'invoice.print',
        ])->pluck('id');
        $roles['cashier']->permissions()->sync($cashierPermissions);

        // Assign specific permissions to Inventory Staff
        $inventoryPermissions = Permission::whereIn('module', ['Dashboard', 'Medicines', 'Inventory', 'Purchases', 'Suppliers', 'Profile', 'Import / Export'])
            ->whereIn('slug', [
                'dashboard.view',
                'medicines.view', 'medicines.create', 'medicines.edit',
                'inventory.view', 'inventory.create', 'inventory.edit', 'inventory.print', 'inventory.export',
                'purchases.view', 'purchases.create', 'purchases.edit', 'purchases.receive',
                'purchase.view', 'purchase.create', 'purchase.edit', 'purchase.receive',
                'suppliers.view', 'suppliers.create', 'suppliers.edit',
                'profile.view', 'profile.edit',
                'import.view', 'import.execute',
                'export.view', 'export.execute',
            ])->pluck('id');
        $roles['inventory_staff']->permissions()->sync($inventoryPermissions);
    }
}

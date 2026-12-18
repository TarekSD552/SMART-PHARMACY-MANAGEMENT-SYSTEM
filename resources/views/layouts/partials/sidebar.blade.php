<aside class="app-sidebar">
    <!-- Sidebar Header / Brand -->
    <div class="sidebar-header">
        <a href="{{ route('dashboard') }}" class="sidebar-brand">
            <div class="brand-icon">
                <i class="bi bi-prescription2"></i>
            </div>
            <div class="brand-text-wrap">
                <span class="brand-title">Smart Pharmacy</span>
                <span class="brand-subtitle">Enterprise ERP</span>
            </div>
        </a>
        <button type="button" class="btn btn-sm d-lg-none text-muted sidebar-toggle-btn p-0" aria-label="Close Sidebar">
            <i class="bi bi-x-lg fs-5"></i>
        </button>
    </div>

    <!-- Sidebar Body / Navigation in Strict Numerical Order 1 -> 30 -->
    <div class="sidebar-body">
        <ul class="sidebar-nav">
            <!-- 1. Dashboard -->
            <li class="nav-item">
                <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" data-bs-toggle="tooltip" data-bs-placement="right" title="Executive Dashboard">
                    <i class="bi bi-grid-1x2-fill"></i>
                    <span class="nav-text">1. Dashboard</span>
                </a>
            </li>

            <!-- 2. POS Terminal -->
            <li class="nav-item">
                <a href="{{ route('pos') }}" class="nav-link {{ request()->is('pos*') ? 'active' : '' }}" data-bs-toggle="tooltip" data-bs-placement="right" title="POS Terminal">
                    <i class="bi bi-calculator"></i>
                    <span class="nav-text">2. POS Terminal</span>
                    <span class="badge sidebar-badge bg-primary text-white">POS</span>
                </a>
            </li>

            <!-- 3. Medicines -->
            <li class="nav-item">
                <a href="{{ route('medicines.index') }}" class="nav-link {{ request()->is('medicines*') || request()->is('modules/medicines') ? 'active' : '' }}" data-bs-toggle="tooltip" data-bs-placement="right" title="Medicines Catalog">
                    <i class="bi bi-capsule"></i>
                    <span class="nav-text">3. Medicines</span>
                </a>
            </li>

            <!-- 4. Inventory -->
            <li class="nav-item">
                <a href="{{ route('inventory') }}" class="nav-link {{ request()->is('inventory') || request()->is('modules/inventory') ? 'active' : '' }}" data-bs-toggle="tooltip" data-bs-placement="right" title="Inventory Batches">
                    <i class="bi bi-boxes"></i>
                    <span class="nav-text">4. Inventory</span>
                </a>
            </li>

            <!-- 5. Purchases -->
            <li class="nav-item">
                <a href="{{ route('purchases.index') }}" class="nav-link {{ request()->is('purchases*') ? 'active' : '' }}" data-bs-toggle="tooltip" data-bs-placement="right" title="Purchases & GRN">
                    <i class="bi bi-cart-check"></i>
                    <span class="nav-text">5. Purchases</span>
                </a>
            </li>

            <!-- 6. Suppliers -->
            <li class="nav-item">
                <a href="{{ route('suppliers.index') }}" class="nav-link {{ request()->is('suppliers*') || request()->is('modules/suppliers') ? 'active' : '' }}" data-bs-toggle="tooltip" data-bs-placement="right" title="Supplier Directory">
                    <i class="bi bi-truck"></i>
                    <span class="nav-text">6. Suppliers</span>
                </a>
            </li>

            <!-- 7. Customers -->
            <li class="nav-item">
                <a href="{{ route('customers.index') }}" class="nav-link {{ request()->is('customers*') || request()->is('modules/customers') ? 'active' : '' }}" data-bs-toggle="tooltip" data-bs-placement="right" title="Customers / Patients">
                    <i class="bi bi-people"></i>
                    <span class="nav-text">7. Customers</span>
                </a>
            </li>

            <!-- 8. Prescriptions -->
            <li class="nav-item">
                <a href="{{ route('prescriptions') }}" class="nav-link {{ request()->is('prescriptions*') ? 'active' : '' }}" data-bs-toggle="tooltip" data-bs-placement="right" title="Prescriptions">
                    <i class="bi bi-file-earmark-medical"></i>
                    <span class="nav-text">8. Prescriptions</span>
                </a>
            </li>

            <!-- 9. Returns & Refunds -->
            <li class="nav-item">
                <a href="{{ route('returns') }}" class="nav-link {{ request()->is('returns') || request()->is('modules/returns') ? 'active' : '' }}" data-bs-toggle="tooltip" data-bs-placement="right" title="Returns & Refunds">
                    <i class="bi bi-arrow-counterclockwise"></i>
                    <span class="nav-text">9. Returns &amp; Refunds</span>
                </a>
            </li>

            <!-- 10. Accounts -->
            <li class="nav-item">
                <a href="{{ route('accounts') }}" class="nav-link {{ request()->is('accounts*') || (request()->is('finance*') && !request()->is('finance/registers*') && !request()->is('finance/shifts*')) ? 'active' : '' }}" data-bs-toggle="tooltip" data-bs-placement="right" title="Ledgers & Accounts">
                    <i class="bi bi-bank"></i>
                    <span class="nav-text">10. Accounts</span>
                </a>
            </li>

            <!-- 11. Cash Register -->
            <li class="nav-item">
                <a href="{{ route('shifts') }}" class="nav-link {{ request()->is('shifts*') || request()->is('finance/registers*') || request()->is('finance/shifts*') ? 'active' : '' }}" data-bs-toggle="tooltip" data-bs-placement="right" title="Register & Shifts">
                    <i class="bi bi-clock-history"></i>
                    <span class="nav-text">11. Cash Register</span>
                </a>
            </li>

            <!-- 12. Reports -->
            <li class="nav-item">
                <a href="{{ route('reports') }}" class="nav-link {{ request()->is('reports*') ? 'active' : '' }}" data-bs-toggle="tooltip" data-bs-placement="right" title="Statements & Reports">
                    <i class="bi bi-file-earmark-bar-graph"></i>
                    <span class="nav-text">12. Reports</span>
                </a>
            </li>

            <!-- 13. Analytics -->
            <li class="nav-item">
                <a href="{{ route('analytics') }}" class="nav-link {{ request()->is('analytics*') ? 'active' : '' }}" data-bs-toggle="tooltip" data-bs-placement="right" title="Smart Analytics">
                    <i class="bi bi-graph-up-arrow"></i>
                    <span class="nav-text">13. Analytics</span>
                    <span class="badge sidebar-badge bg-info text-white">AI</span>
                </a>
            </li>

            <!-- 14. Medicine Lookup -->
            <li class="nav-item">
                <a href="{{ route('lookup') }}" class="nav-link {{ request()->is('lookup*') ? 'active' : '' }}" data-bs-toggle="tooltip" data-bs-placement="right" title="Medicine Lookup">
                    <i class="bi bi-search"></i>
                    <span class="nav-text">14. Medicine Lookup</span>
                </a>
            </li>

            <!-- 15. Staff Management -->
            <li class="nav-item">
                <a href="{{ route('staff.index') }}" class="nav-link {{ request()->is('staff*') || request()->is('modules/staff') ? 'active' : '' }}" data-bs-toggle="tooltip" data-bs-placement="right" title="Staff Management">
                    <i class="bi bi-person-badge"></i>
                    <span class="nav-text">15. Staff Management</span>
                </a>
            </li>

            <!-- 16. Roles & Permissions -->
            <li class="nav-item">
                <a href="{{ route('roles.index') }}" class="nav-link {{ request()->is('roles*') || request()->is('modules/roles') ? 'active' : '' }}" data-bs-toggle="tooltip" data-bs-placement="right" title="Roles & Permissions">
                    <i class="bi bi-shield-lock"></i>
                    <span class="nav-text">16. Roles &amp; Permissions</span>
                </a>
            </li>

            <!-- 17. Approval Center -->
            <li class="nav-item">
                <a href="{{ route('approvals') }}" class="nav-link {{ request()->is('approvals') || request()->is('modules/approvals') ? 'active' : '' }}" data-bs-toggle="tooltip" data-bs-placement="right" title="Approval Center">
                    <i class="bi bi-patch-check"></i>
                    <span class="nav-text">17. Approval Center</span>
                </a>
            </li>

            <!-- 18. Barcode & Labels -->
            <li class="nav-item">
                <a href="{{ route('barcodes') }}" class="nav-link {{ request()->is('barcodes') || request()->is('modules/barcodes') ? 'active' : '' }}" data-bs-toggle="tooltip" data-bs-placement="right" title="Barcode & Labels">
                    <i class="bi bi-upc-scan"></i>
                    <span class="nav-text">18. Barcode &amp; Labels</span>
                </a>
            </li>

            <!-- 19. Notifications -->
            <li class="nav-item">
                <a href="{{ route('notifications') }}" class="nav-link {{ request()->is('notifications') || request()->is('modules/notifications') ? 'active' : '' }}" data-bs-toggle="tooltip" data-bs-placement="right" title="Notifications">
                    <i class="bi bi-bell"></i>
                    <span class="nav-text">19. Notifications</span>
                </a>
            </li>

            <!-- 20. Stock Taking -->
            <li class="nav-item">
                <a href="{{ route('stocktaking') }}" class="nav-link {{ request()->is('stocktaking') || request()->is('modules/stocktaking') ? 'active' : '' }}" data-bs-toggle="tooltip" data-bs-placement="right" title="Stock Taking">
                    <i class="bi bi-clipboard-check"></i>
                    <span class="nav-text">20. Stock Taking</span>
                </a>
            </li>

            <!-- 21. Recall Center -->
            <li class="nav-item">
                <a href="{{ route('recall') }}" class="nav-link {{ request()->is('recall') || request()->is('modules/recall') ? 'active' : '' }}" data-bs-toggle="tooltip" data-bs-placement="right" title="Medicine Recall">
                    <i class="bi bi-shield-x"></i>
                    <span class="nav-text">21. Recall Center</span>
                </a>
            </li>

            <!-- 22. Loyalty & Discount -->
            <li class="nav-item">
                <a href="{{ route('loyalty') }}" class="nav-link {{ request()->is('loyalty') || request()->is('modules/loyalty') ? 'active' : '' }}" data-bs-toggle="tooltip" data-bs-placement="right" title="Loyalty & Discounts">
                    <i class="bi bi-tag"></i>
                    <span class="nav-text">22. Loyalty &amp; Discount</span>
                </a>
            </li>

            <!-- 23. Audit Logs -->
            <li class="nav-item">
                <a href="{{ route('audit') }}" class="nav-link {{ request()->is('audit') || request()->is('modules/audit') ? 'active' : '' }}" data-bs-toggle="tooltip" data-bs-placement="right" title="Audit Logs">
                    <i class="bi bi-journal-text"></i>
                    <span class="nav-text">23. Audit Logs</span>
                </a>
            </li>

            <!-- 24. Trash & Recovery -->
            <li class="nav-item">
                <a href="{{ route('trash') }}" class="nav-link {{ request()->is('trash') || request()->is('modules/trash') ? 'active' : '' }}" data-bs-toggle="tooltip" data-bs-placement="right" title="Trash & Recovery">
                    <i class="bi bi-trash3"></i>
                    <span class="nav-text">24. Trash &amp; Recovery</span>
                </a>
            </li>

            <!-- 25. Import / Export -->
            <li class="nav-item">
                <a href="{{ route('import-export') }}" class="nav-link {{ request()->is('import-export') || request()->is('modules/import-export') ? 'active' : '' }}" data-bs-toggle="tooltip" data-bs-placement="right" title="Import / Export">
                    <i class="bi bi-arrow-down-up"></i>
                    <span class="nav-text">25. Import / Export</span>
                </a>
            </li>

            <!-- 26. Sales & Invoices -->
            <li class="nav-item">
                <a href="{{ route('sales.index') }}" class="nav-link {{ request()->is('sales*') || request()->is('invoices*') ? 'active' : '' }}" data-bs-toggle="tooltip" data-bs-placement="right" title="Sales Ledger & Invoices">
                    <i class="bi bi-receipt"></i>
                    <span class="nav-text">26. Sales &amp; Invoices</span>
                </a>
            </li>

            <!-- 27. Backup & Restore -->
            <li class="nav-item">
                <a href="{{ route('backup') }}" class="nav-link {{ request()->is('backup') || request()->is('modules/backup') ? 'active' : '' }}" data-bs-toggle="tooltip" data-bs-placement="right" title="Disaster Recovery">
                    <i class="bi bi-database-check"></i>
                    <span class="nav-text">27. Backup &amp; Restore</span>
                </a>
            </li>

            <!-- 28. Security Center -->
            <li class="nav-item">
                <a href="{{ route('security') }}" class="nav-link {{ request()->is('security') || request()->is('modules/security') ? 'active' : '' }}" data-bs-toggle="tooltip" data-bs-placement="right" title="Security Center">
                    <i class="bi bi-shield-check"></i>
                    <span class="nav-text">28. Security Center</span>
                </a>
            </li>

            <!-- 29. Settings -->
            <li class="nav-item">
                <a href="{{ route('settings') }}" class="nav-link {{ request()->is('settings') || request()->is('modules/settings') ? 'active' : '' }}" data-bs-toggle="tooltip" data-bs-placement="right" title="Pharmacy Settings">
                    <i class="bi bi-gear"></i>
                    <span class="nav-text">29. Settings</span>
                </a>
            </li>

            <!-- 30. My Profile -->
            <li class="nav-item">
                <a href="{{ route('profile.index') }}" class="nav-link {{ request()->routeIs('profile.index') ? 'active' : '' }}" data-bs-toggle="tooltip" data-bs-placement="right" title="My Profile">
                    <i class="bi bi-person-circle"></i>
                    <span class="nav-text">30. My Profile</span>
                </a>
            </li>

            <!-- Auxiliary Admin Catalogs -->
            @can('master-data.manage')
            <li class="nav-item">
                <a href="{{ route('master-data.index') }}" class="nav-link {{ request()->is('master-data*') ? 'active' : '' }}" data-bs-toggle="tooltip" data-bs-placement="right" title="Master Data Catalogs">
                    <i class="bi bi-database-gear"></i>
                    <span class="nav-text">Master Data Catalogs</span>
                </a>
            </li>
            @endcan
        </ul>
    </div>
</aside>
<div class="sidebar-overlay"></div>

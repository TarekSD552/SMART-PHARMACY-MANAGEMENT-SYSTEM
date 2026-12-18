<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class ModulePlaceholderController extends Controller
{
    /**
     * Show a standardized Phase 1 placeholder screen for future modules.
     */
    public function show(string $module): View
    {
        $modulesInfo = [
            'pos' => [
                'title' => 'POS & Sales Terminal',
                'phase' => 'Phase 2 (Upcoming)',
                'icon' => 'bi-calculator',
                'description' => 'High-speed Point of Sale terminal with barcode scanning, batch selection, discounts, multi-payment tenders, split bill, and instant thermal receipt printing.',
                'planned_features' => ['Rapid Barcode Scanner Support', 'Prescription Integration', 'Multi-Payment & Split Tenders', 'Offline POS Sync Capability'],
            ],
            'medicines' => [
                'title' => 'Medicines Catalog',
                'phase' => 'Phase 2 (Upcoming)',
                'icon' => 'bi-capsule',
                'description' => 'Comprehensive pharmaceutical database including generic names, therapeutic categories, dosage forms, manufacturer details, and tax groups.',
                'planned_features' => ['Generic & Brand Cross-Reference', 'Dosage & Strength Categorization', 'Manufacturer Master Data', 'Regulatory Schedule Tracking'],
            ],
            'inventory' => [
                'title' => 'Inventory & Batch Management',
                'phase' => 'Phase 2 (Upcoming)',
                'icon' => 'bi-boxes',
                'description' => 'Real-time multi-batch tracking, expiry date alerts, shelf/rack mapping, stock adjustments, and reorder point automation.',
                'planned_features' => ['FEFO (First-Expired-First-Out) Auto Priority', 'Batch & Lot Tracking', 'Warehouse & Shelf Locations', 'Stock Adjustments & Write-Offs'],
            ],
            'purchases' => [
                'title' => 'Purchase Orders & GRN',
                'phase' => 'Phase 3 (Upcoming)',
                'icon' => 'bi-cart-check',
                'description' => 'Procurement lifecycle from requisition to Purchase Order (PO), Goods Received Note (GRN), and supplier invoice verification.',
                'planned_features' => ['Automated Reorder PO Generation', 'Supplier Price Quotation Tracking', 'GRN Inspection & Verification', 'Return to Vendor (RTV)'],
            ],
            'suppliers' => [
                'title' => 'Supplier Directory & Ledger',
                'phase' => 'Phase 3 (Upcoming)',
                'icon' => 'bi-truck',
                'description' => 'Maintain verified pharmaceutical distributors, payment terms, contact persons, credit ledgers, and compliance records.',
                'planned_features' => ['Distributor Credit Balances', 'Contract Pricing', 'Delivery Lead Time Tracking', 'Payment Schedules'],
            ],
            'customers' => [
                'title' => 'Customer & Patient Records',
                'phase' => 'Phase 3 (Upcoming)',
                'icon' => 'bi-people',
                'description' => 'Patient profiles, allergy history, chronic disease prescriptions, credit accounts, and loyalty rewards.',
                'planned_features' => ['Patient Medical History & Allergies', 'Customer Credit Ledger', 'Loyalty Points System', 'Prescription History'],
            ],
            'prescriptions' => [
                'title' => 'Prescription Management',
                'phase' => 'Phase 2 (Upcoming)',
                'icon' => 'bi-file-earmark-medical',
                'description' => 'Doctor prescription upload, verification workflow, dosage validation, and refill scheduling.',
                'planned_features' => ['Digital & Scanned Rx Validation', 'Doctor Information Register', 'Dispensing Audit Trail', 'Refill Alerts'],
            ],
            'returns' => [
                'title' => 'Returns & Refunds',
                'phase' => 'Phase 3 (Upcoming)',
                'icon' => 'bi-arrow-counterclockwise',
                'description' => 'Manage customer medicine returns, expiry quarantine, credit notes, cash refunds, and restocking validation.',
                'planned_features' => ['Invoice-Linked Returns', 'Tamper & Expiry Verification', 'Credit Note Generation', 'Waste/Quarantine Routing'],
            ],
            'accounts' => [
                'title' => 'Accounts & Financial Ledger',
                'phase' => 'Phase 4 (Upcoming)',
                'icon' => 'bi-bank',
                'description' => 'Double-entry pharmacy accounting, expense tracking, supplier payments, cash inflows, and daily balancing.',
                'planned_features' => ['Chart of Accounts', 'Expense Categories & Approvals', 'Bank & Cash Reconciliations', 'Profit & Loss Reporting'],
            ],
            'shifts' => [
                'title' => 'Cash Register & Shift Management',
                'phase' => 'Phase 2 (Upcoming)',
                'icon' => 'bi-clock-history',
                'description' => 'Daily register opening float, shift handovers, cash counting reconciliation, and manager closing sign-off.',
                'planned_features' => ['Register Open/Close Float Count', 'Cash Drop Tracking', 'Shift Discrepancy Auditing', 'Shift Summary Thermal Print'],
            ],
            'reports' => [
                'title' => 'Reports & Statements',
                'phase' => 'Phase 4 (Upcoming)',
                'icon' => 'bi-file-earmark-bar-graph',
                'description' => 'Detailed reporting suite for sales, tax summaries, inventory valuations, fast/slow-moving medicines, and customer dues.',
                'planned_features' => ['Sales Summary by Category/User', 'Tax / GST / VAT Reports', 'Dead Stock Analysis', 'Export to PDF / Excel / CSV'],
            ],
            'analytics' => [
                'title' => 'Smart Analytics & Forecasting',
                'phase' => 'Phase 4 (Upcoming)',
                'icon' => 'bi-graph-up',
                'description' => 'Predictive stock forecasting, seasonal illness trends, revenue projections, and peak shopping hour heatmaps.',
                'planned_features' => ['Demand Forecasting', 'Seasonality Anomaly Detection', 'Basket Size Analysis', 'Gross Margin Optimization'],
            ],
            'lookup' => [
                'title' => 'Rapid Medicine Lookup',
                'phase' => 'Phase 2 (Upcoming)',
                'icon' => 'bi-search',
                'description' => 'High-performance medicine search engine with generic equivalents, side effects, shelf locations, and alternatives.',
                'planned_features' => ['Instant Keyboard Shortcut (Ctrl+K)', 'Generic Molecule Cross-Match', 'Contraindication Warnings', 'Live Stock Availability'],
            ],
            'staff' => [
                'title' => 'Staff Management',
                'phase' => 'Phase 3 (Upcoming)',
                'icon' => 'bi-person-badge',
                'description' => 'Manage pharmacists, cashiers, and storekeepers with role assignment, shifts, contact details, and account status toggling.',
                'planned_features' => ['Employee Directory', 'Role & Permission Assignment', 'Shift Assignment', 'Account Deactivation Toggle'],
            ],
            'roles' => [
                'title' => 'Roles & Permissions Manager',
                'phase' => 'Phase 3 (Upcoming)',
                'icon' => 'bi-shield-lock',
                'description' => 'Visual matrix to grant granular permissions (View, Create, Edit, Delete, Approve, Export, Print) across all pharmacy modules.',
                'planned_features' => ['Interactive Matrix Grid', 'Custom Role Builder', 'Module-Level Permission Toggles', 'Audit of Permission Changes'],
            ],
            'approvals' => [
                'title' => 'Approval Center',
                'phase' => 'Phase 3 (Upcoming)',
                'icon' => 'bi-patch-check',
                'description' => 'Centralized workflow for manager approval on price overrides, high-value purchase orders, credit limits, and stock disposals.',
                'planned_features' => ['Pending Requisition Queue', 'Discount & Price Override Authorization', 'Multi-Tier Manager Approvals', 'One-Click Action Audit'],
            ],
            'barcodes' => [
                'title' => 'Barcode & Label Generator',
                'phase' => 'Phase 2 (Upcoming)',
                'icon' => 'bi-upc-scan',
                'description' => 'Generate and batch print standard Code128, EAN-13, and QR codes for medicine strips, boxes, and shelf tags.',
                'planned_features' => ['Zebra & Thermal Label Sizing', 'Custom Label Templates', 'Batch Printing with Expiry & Batch', 'Direct POS Scan Ready'],
            ],
            'notifications' => [
                'title' => 'System Notifications',
                'phase' => 'Phase 3 (Upcoming)',
                'icon' => 'bi-bell',
                'description' => 'Automated alerts for critical stock thresholds, near-expiry alerts, purchase deliveries, and system events.',
                'planned_features' => ['In-App Toast & Badge Alerts', 'Expiry Danger Notifications', 'Low Stock Push Alerts', 'Configurable Alert Rules'],
            ],
            'stocktaking' => [
                'title' => 'Stock Taking & Physical Audit',
                'phase' => 'Phase 3 (Upcoming)',
                'icon' => 'bi-clipboard-check',
                'description' => 'Conduct physical inventory audits, cycle counting, discrepancy calculations, and manager adjustment reconciliation.',
                'planned_features' => ['Blind Cycle Counting Mode', 'Mobile Barcode Scanner Audit', 'Discrepancy Variance Reporting', 'Adjustment Ledger Sync'],
            ],
            'recall' => [
                'title' => 'Medicine Recall Management',
                'phase' => 'Phase 3 (Upcoming)',
                'icon' => 'bi-exclamation-octagon',
                'description' => 'Batch quarantine and official recall protocol triggered by regulatory notices or manufacturer alerts.',
                'planned_features' => ['Instant Batch Lock & Freeze', 'Dispensed Patient Traceability', 'Vendor Return Protocol', 'Regulatory Audit Logs'],
            ],
            'loyalty' => [
                'title' => 'Loyalty & Discount Schemes',
                'phase' => 'Phase 4 (Upcoming)',
                'icon' => 'bi-tag',
                'description' => 'Tiered customer loyalty programs, seasonal promotional discounts, doctor commission rules, and promotional coupons.',
                'planned_features' => ['Customer Reward Points', 'Promotional Bundle Pricing', 'Coupon Code Engine', 'Senior / Chronic Patient Rebates'],
            ],
            'audit' => [
                'title' => 'System Audit Logs',
                'phase' => 'Phase 4 (Upcoming)',
                'icon' => 'bi-journal-text',
                'description' => 'Immutable audit trails recording every login, stock adjustment, price change, invoice modification, and deletion.',
                'planned_features' => ['Detailed Before/After Diffs', 'IP & Device Signature Capture', 'Timestamped User Activity', 'Tamper-Proof History'],
            ],
            'trash' => [
                'title' => 'Trash & Data Recovery',
                'phase' => 'Phase 3 (Upcoming)',
                'icon' => 'bi-trash3',
                'description' => 'Soft-deleted records recovery center for accidentally deleted invoices, medicines, customers, and suppliers.',
                'planned_features' => ['One-Click Record Restore', 'Permanent Deletion Authorization', 'Filter by Module / Date', 'Auto-Purge Retention Policy'],
            ],
            'import-export' => [
                'title' => 'Import / Export Hub',
                'phase' => 'Phase 3 (Upcoming)',
                'icon' => 'bi-arrow-down-up',
                'description' => 'Bulk CSV/Excel import for drug catalogs, opening stock, supplier price lists, and comprehensive export capabilities.',
                'planned_features' => ['Bulk CSV / XLSX Importer', 'Template Download', 'Data Validation & Error Mapping', 'Full Database Backup Exports'],
            ],
            'invoices' => [
                'title' => 'Invoice Management',
                'phase' => 'Phase 2 (Upcoming)',
                'icon' => 'bi-receipt',
                'description' => 'Search, re-print, duplicate, email, or void customer sales invoices and delivery challans.',
                'planned_features' => ['Thermal & A4 Invoice Templates', 'PDF Generation & Direct Print', 'Payment Status Tracking', 'Void / Re-issue Controls'],
            ],
            'backup' => [
                'title' => 'Backup & Disaster Recovery',
                'phase' => 'Phase 4 (Upcoming)',
                'icon' => 'bi-database-check',
                'description' => 'Automated MySQL database snapshots, cloud storage synchronization, and point-in-time restore tools.',
                'planned_features' => ['Manual Snapshot Creation', 'Automated Daily / Weekly Cron', 'Encrypted Archive Downloads', 'Database Restore Wizard'],
            ],
            'security' => [
                'title' => 'Security Center',
                'phase' => 'Phase 4 (Upcoming)',
                'icon' => 'bi-shield-check',
                'description' => 'Session monitoring, IP whitelisting, two-factor authentication configuration, and login attempt rate limiting.',
                'planned_features' => ['Active User Session Invalidation', 'Failed Login Lockdown', '2FA Authenticator Setup', 'Security Event Alerts'],
            ],
            'settings' => [
                'title' => 'Pharmacy Settings',
                'phase' => 'Phase 2 (Upcoming)',
                'icon' => 'bi-gear',
                'description' => 'Configure pharmacy profile, business registration/license numbers, tax rules, currency symbols, and invoice footers.',
                'planned_features' => ['Pharmacy Name, Logo & License Info', 'Tax / VAT Configuration', 'Currency & Decimal Formatting', 'Thermal Printer Setup'],
            ],
        ];

        $data = $modulesInfo[$module] ?? [
            'title' => ucwords(str_replace(['-', '_'], ' ', $module)),
            'phase' => 'Future Phase',
            'icon' => 'bi-layers',
            'description' => 'This module navigation and architectural foundation is prepared for upcoming phases.',
            'planned_features' => ['Standardized Model & Controller', 'Role-Based Authorization', 'Modern Bootstrap 5 UI'],
        ];

        return view('modules.placeholder', [
            'slug' => $module,
            'title' => $data['title'],
            'phase' => $data['phase'],
            'icon' => $data['icon'],
            'description' => $data['description'],
            'planned_features' => $data['planned_features'],
        ]);
    }
}

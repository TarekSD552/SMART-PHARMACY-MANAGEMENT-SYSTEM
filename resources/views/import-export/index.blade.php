@extends('layouts.app')

@section('title', 'Import & Export Hub')

@section('content')
<div class="container-fluid px-0">
    <!-- PAGE HEADER -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Import / Export</li>
                </ol>
            </nav>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h1 class="h3 fw-bold mb-0 text-body" style="letter-spacing: -0.025em;">Data Import &amp; Export Center</h1>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-1">Secure ETL Engine</span>
            </div>
            <p class="text-muted small mb-0">Centralized batch data ingestion and streaming report extraction with schema validation and rollback safety.</p>
        </div>
    </div>

    <!-- SUMMARY METRICS -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="card-variant-a card-theme-blue p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Medicines Catalog</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ number_format($counts['medicines']) }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-capsule fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card-variant-a card-theme-cyan p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Active Batches</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ number_format($counts['batches']) }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-boxes fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card-variant-a card-theme-purple p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Registered Customers</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ number_format($counts['customers']) }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-people fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card-variant-a card-theme-indigo p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Suppliers</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ number_format($counts['suppliers']) }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-truck fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- MAIN INTERACTION PANELS -->
    <div class="row g-4">
        <!-- 1. DATA INGESTION / IMPORT -->
        <div class="col-lg-6">
            <div class="card-variant-d p-4 h-100">
                <div class="d-flex align-items-center justify-content-between mb-3 border-bottom pb-3">
                    <div>
                        <h5 class="fw-bold mb-1 text-primary"><i class="bi bi-cloud-arrow-up me-2"></i>Batch Data Ingestion</h5>
                        <p class="text-muted small mb-0">Upload CSV / Excel spreadsheets to ingest catalog records or initial stock.</p>
                    </div>
                    <span class="badge bg-info-subtle text-info border border-info-subtle px-2 py-1">2-Step Workflow</span>
                </div>

                @can('import.execute')
                <form action="{{ route('import.upload') }}" method="POST" enctype="multipart/form-data" class="mb-4">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">1. Select Target Ingestion Entity <span class="text-danger">*</span></label>
                        <select name="type" id="importType" class="form-select @error('type') is-invalid @enderror" required>
                            <option value="">-- Choose Module --</option>
                            <option value="medicines">Medicines Catalog</option>
                            <option value="categories">Medicine Categories</option>
                            <option value="generics">Generic Formulations</option>
                            <option value="manufacturers">Pharmaceutical Manufacturers</option>
                            <option value="suppliers">Suppliers Directory</option>
                            <option value="customers">Customers / Patients</option>
                            <option value="opening_stock">Opening Stock / Initial Batches</option>
                        </select>
                        @error('type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold small">2. Duplicate Handling Policy <span class="text-danger">*</span></label>
                        <select name="duplicate_strategy" class="form-select" required>
                            <option value="skip" selected>Skip (Ignore incoming duplicates, keep existing database records)</option>
                            <option value="update">Update (Refresh existing master fields if matched by code/SKU)</option>
                            <option value="reject">Strict Reject (Abort entire import if any duplicate exists)</option>
                        </select>
                        <div class="form-text small">Duplicate detection is strictly keyed on SKU, Barcode, Phone, or Batch Number.</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold small">3. Choose File (CSV / TXT / XLSX) <span class="text-danger">*</span></label>
                        <input type="file" name="file" class="form-control @error('file') is-invalid @enderror" accept=".csv,.txt,.xlsx,.xls" required>
                        @error('file')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text small">Max size: 10MB. Files are verified with server-side MIME inspection.</div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mt-4">
                        <span class="text-muted small"><i class="bi bi-shield-check text-success me-1"></i>Never executes code</span>
                        <button type="submit" class="btn btn-primary px-4 fw-semibold">
                            <i class="bi bi-file-earmark-spreadsheet me-1"></i> Upload &amp; Preview Schema
                        </button>
                    </div>
                </form>
                @else
                <div class="alert alert-warning">
                    <i class="bi bi-lock me-1"></i> You have read-only import rights. Ingestion execution requires <code>import.execute</code> permission.
                </div>
                @endcan

                <!-- SAMPLE CSV TEMPLATES DOWNLOAD -->
                <div class="p-3 bg-body-tertiary rounded-3 border">
                    <h6 class="fw-bold mb-2 small text-uppercase text-muted"><i class="bi bi-download me-1"></i>Download Verified Template Schemas</h6>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="{{ route('import.sample', 'medicines') }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-filetype-csv me-1"></i>Medicines CSV</a>
                        <a href="{{ route('import.sample', 'categories') }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-filetype-csv me-1"></i>Categories CSV</a>
                        <a href="{{ route('import.sample', 'generics') }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-filetype-csv me-1"></i>Generics CSV</a>
                        <a href="{{ route('import.sample', 'manufacturers') }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-filetype-csv me-1"></i>Manufacturers CSV</a>
                        <a href="{{ route('import.sample', 'suppliers') }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-filetype-csv me-1"></i>Suppliers CSV</a>
                        <a href="{{ route('import.sample', 'customers') }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-filetype-csv me-1"></i>Customers CSV</a>
                        <a href="{{ route('import.sample', 'opening_stock') }}" class="btn btn-sm btn-outline-success"><i class="bi bi-filetype-csv me-1"></i>Stock Batches CSV</a>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. CENTRAL STREAMING EXPORT CENTER -->
        <div class="col-lg-6">
            <div class="card-variant-d p-4 h-100">
                <div class="d-flex align-items-center justify-content-between mb-3 border-bottom pb-3">
                    <div>
                        <h5 class="fw-bold mb-1 text-teal"><i class="bi bi-cloud-arrow-down me-2"></i>Export Center (Streaming CSV)</h5>
                        <p class="text-muted small mb-0">Authorized, memory-safe data extraction with zero memory exhaustion.</p>
                    </div>
                    <span class="badge bg-teal-subtle text-teal border border-teal-subtle px-2 py-1">Buffered Chunking</span>
                </div>

                <div class="row g-3">
                    <!-- Master Catalogs -->
                    <div class="col-12">
                        <div class="fw-bold small text-muted text-uppercase mb-2">Master Catalogs</div>
                        <div class="d-flex flex-wrap gap-2">
                            <a href="{{ route('export.download', 'medicines') }}" class="btn btn-sm btn-outline-secondary">
                                <i class="bi bi-capsule me-1 text-primary"></i>Medicines
                            </a>
                            <a href="{{ route('export.download', 'inventory') }}" class="btn btn-sm btn-outline-secondary">
                                <i class="bi bi-boxes me-1 text-info"></i>Inventory Summary
                            </a>
                            <a href="{{ route('export.download', 'batches') }}" class="btn btn-sm btn-outline-secondary">
                                <i class="bi bi-stack me-1 text-cyan"></i>Batch Stock
                            </a>
                            <a href="{{ route('export.download', 'low_stock') }}" class="btn btn-sm btn-outline-secondary">
                                <i class="bi bi-exclamation-triangle me-1 text-warning"></i>Low Stock Alert
                            </a>
                            <a href="{{ route('export.download', 'near_expiry') }}" class="btn btn-sm btn-outline-secondary">
                                <i class="bi bi-hourglass-split me-1 text-danger"></i>Near Expiry
                            </a>
                        </div>
                    </div>

                    <!-- Commercial & Stakeholders -->
                    <div class="col-12 mt-3">
                        <div class="fw-bold small text-muted text-uppercase mb-2">Entities &amp; Transactions</div>
                        <div class="d-flex flex-wrap gap-2">
                            <a href="{{ route('export.download', 'suppliers') }}" class="btn btn-sm btn-outline-secondary">
                                <i class="bi bi-truck me-1 text-indigo"></i>Suppliers
                            </a>
                            <a href="{{ route('export.download', 'customers') }}" class="btn btn-sm btn-outline-secondary">
                                <i class="bi bi-people me-1 text-purple"></i>Customers
                            </a>
                            <a href="{{ route('export.download', 'purchases') }}" class="btn btn-sm btn-outline-secondary">
                                <i class="bi bi-cart-check me-1 text-success"></i>Purchases Ledger
                            </a>
                            <a href="{{ route('export.download', 'sales') }}" class="btn btn-sm btn-outline-secondary">
                                <i class="bi bi-receipt me-1 text-primary"></i>Sales Ledger
                            </a>
                            <a href="{{ route('export.download', 'returns') }}" class="btn btn-sm btn-outline-secondary">
                                <i class="bi bi-arrow-counterclockwise me-1 text-warning"></i>Returns
                            </a>
                        </div>
                    </div>

                    <!-- Financials & Governance -->
                    <div class="col-12 mt-3">
                        <div class="fw-bold small text-muted text-uppercase mb-2">Financials &amp; Compliance</div>
                        <div class="d-flex flex-wrap gap-2">
                            <a href="{{ route('export.download', 'expenses') }}" class="btn btn-sm btn-outline-secondary">
                                <i class="bi bi-wallet2 me-1 text-danger"></i>Expenses
                            </a>
                            <a href="{{ route('export.download', 'receivables') }}" class="btn btn-sm btn-outline-secondary">
                                <i class="bi bi-clock-history me-1 text-info"></i>Receivables
                            </a>
                            <a href="{{ route('export.download', 'payables') }}" class="btn btn-sm btn-outline-secondary">
                                <i class="bi bi-credit-card me-1 text-danger"></i>Payables
                            </a>
                            <a href="{{ route('export.download', 'staff') }}" class="btn btn-sm btn-outline-secondary">
                                <i class="bi bi-person-badge me-1 text-secondary"></i>Staff List
                            </a>
                            <a href="{{ route('export.download', 'audit_logs') }}" class="btn btn-sm btn-outline-secondary">
                                <i class="bi bi-journal-text me-1 text-dark"></i>Audit Logs
                            </a>
                        </div>
                    </div>
                </div>

                <div class="alert alert-info mt-4 mb-0 small">
                    <i class="bi bi-info-circle me-1"></i> Exports are streamed dynamically via <code>cursor()</code> and <code>php://output</code> with chunking, maintaining negligible memory footprints even for millions of rows.
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

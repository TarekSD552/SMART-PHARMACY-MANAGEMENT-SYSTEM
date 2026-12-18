@extends('layouts.app')

@section('title', 'Disaster Recovery & Backups')

@section('content')
<div class="container-fluid px-0">
    <!-- PAGE HEADER -->
    <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3 mb-4 pb-2">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Backup &amp; Restore</li>
                </ol>
            </nav>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h1 class="h3 fw-bold mb-0 text-body" style="letter-spacing: -0.025em;">Disaster Recovery &amp; System Backups</h1>
                <span class="badge bg-teal-subtle text-teal border border-teal-subtle rounded-pill px-3 py-1">High Risk Protection</span>
            </div>
            <p class="text-muted small mb-0">Secure, non-public database snapshots and media archives with SHA-256 integrity hashing and automated retention pruning.</p>
        </div>
        <div class="d-flex gap-2">
            @can('backup.create')
            <button type="button" class="btn btn-teal text-white fw-semibold" data-bs-toggle="modal" data-bs-target="#createBackupModal" style="background-color: #0d9488;">
                <i class="bi bi-cloud-arrow-up-fill me-1"></i> Create Snapshot Now
            </button>
            @endcan
        </div>
    </div>

    <!-- SUMMARY METRICS -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="card-variant-a card-theme-teal p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Available Backups</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ number_format($metrics['total_backups']) }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-database-check fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card-variant-a card-theme-cyan p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Total Backup Storage</div>
                        <div class="h3 fw-bold mb-0 text-body">{{ $metrics['total_size'] }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-hdd-network fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card-variant-a card-theme-emerald p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Latest Snapshot</div>
                        <div class="h3 fw-bold mb-0 text-body fs-6">{{ $metrics['latest_backup'] ?? $metrics['latest_backup_time'] ?? 'Never' }}</div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-clock-history fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card-variant-a card-theme-indigo p-3">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-medium">Automated Schedule</div>
                        <div class="h3 fw-bold mb-0 text-body fs-6">
                            @if($settings['auto_backup_enabled'] ?? false)
                                <span class="text-success"><i class="bi bi-check-circle-fill me-1"></i>{{ ucfirst($settings['auto_backup_frequency'] ?? 'daily') }}</span>
                            @else
                                <span class="text-muted">Disabled</span>
                            @endif
                        </div>
                    </div>
                    <div class="stat-icon p-2 rounded-3" style="background: var(--icon-bg); color: var(--icon-color);">
                        <i class="bi bi-calendar2-range fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <!-- BACKUP HISTORY TABLE -->
        <div class="col-lg-8">
            <div class="card-variant-d p-4">
                <div class="d-flex align-items-center justify-content-between mb-3 border-bottom pb-3">
                    <h5 class="fw-bold mb-0 text-body"><i class="bi bi-clock-history me-2 text-teal"></i>Immutable Backup Ledger</h5>
                    <span class="badge bg-secondary-subtle text-secondary small">Stored in Private Disk</span>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" style="font-size: 0.85rem;">
                        <thead class="table-light">
                            <tr>
                                <th>Backup Filename</th>
                                <th>Type</th>
                                <th>Size</th>
                                <th>Status</th>
                                <th>Created</th>
                                <th>Author</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($backups as $b)
                                <tr>
                                    <td>
                                        <div class="fw-bold text-body">{{ $b->filename }}</div>
                                        @if($b->checksum)
                                            <div class="text-muted small font-monospace" style="font-size: 0.72rem;">SHA-256: {{ substr($b->checksum, 0, 16) }}...</div>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge bg-info-subtle text-info text-uppercase">{{ $b->type }}</span>
                                    </td>
                                    <td class="fw-semibold">{{ $b->formatted_size }}</td>
                                    <td>
                                        @if($b->status === 'completed')
                                            <span class="badge bg-success-subtle text-success">Completed</span>
                                        @elseif($b->status === 'failed')
                                            <span class="badge bg-danger-subtle text-danger">Failed</span>
                                        @else
                                            <span class="badge bg-warning-subtle text-warning">{{ ucfirst($b->status) }}</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div>{{ $b->created_at->format('d M Y') }}</div>
                                        <div class="text-muted small">{{ $b->created_at->format('h:i A') }}</div>
                                    </td>
                                    <td>{{ $b->creator->name ?? 'System' }}</td>
                                    <td class="text-end">
                                        <div class="btn-group btn-group-sm">
                                            @can('backup.download')
                                            <a href="{{ route('backup.download', $b->id) }}" class="btn btn-outline-primary" title="Secure Download">
                                                <i class="bi bi-download"></i>
                                            </a>
                                            @endcan

                                            @can('backup.restore')
                                            <button type="button" class="btn btn-outline-warning" title="Restore Database" 
                                                data-bs-toggle="modal" data-bs-target="#restoreModal{{ $b->id }}">
                                                <i class="bi bi-arrow-counterclockwise"></i>
                                            </button>
                                            @endcan

                                            @can('backup.delete')
                                            <button type="button" class="btn btn-outline-danger" title="Purge Snapshot"
                                                data-bs-toggle="modal" data-bs-target="#deleteModal{{ $b->id }}">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                            @endcan
                                        </div>

                                        <!-- RESTORE CONFIRMATION MODAL -->
                                        @can('backup.restore')
                                        <div class="modal fade" id="restoreModal{{ $b->id }}" tabindex="-1" aria-hidden="true">
                                            <div class="modal-dialog modal-dialog-centered">
                                                <div class="modal-content text-start">
                                                    <form action="{{ route('backup.restore', $b->id) }}" method="POST">
                                                        @csrf
                                                        <div class="modal-header bg-danger text-white">
                                                            <h5 class="modal-title fw-bold"><i class="bi bi-exclamation-triangle-fill me-2"></i>CRITICAL: High Risk Restore</h5>
                                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                        </div>
                                                        <div class="modal-body">
                                                            <div class="alert alert-danger mb-3">
                                                                <strong>WARNING:</strong> Restoring this snapshot will overwrite current database state with <code>{{ $b->filename }}</code>.
                                                                A safety pre-restore backup will automatically be generated.
                                                            </div>
                                                            <p class="small text-muted mb-3">To prevent accidental execution, type <strong class="text-danger font-monospace">RESTORE</strong> in the field below to confirm your intent:</p>
                                                            <input type="text" name="confirm_text" class="form-control font-monospace mb-2 text-center fw-bold" placeholder="Type RESTORE" required autocomplete="off">
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                            <button type="submit" class="btn btn-danger fw-bold">Execute Safe Restore</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                        @endcan

                                        <!-- DELETE MODAL -->
                                        @can('backup.delete')
                                        <div class="modal fade" id="deleteModal{{ $b->id }}" tabindex="-1" aria-hidden="true">
                                            <div class="modal-dialog modal-dialog-centered">
                                                <div class="modal-content text-start">
                                                    <form action="{{ route('backup.destroy', $b->id) }}" method="POST">
                                                        @csrf
                                                        @method('DELETE')
                                                        <div class="modal-header">
                                                            <h5 class="modal-title fw-bold">Delete Backup Snapshot</h5>
                                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                        </div>
                                                        <div class="modal-body">
                                                            Are you sure you want to permanently delete snapshot <strong>{{ $b->filename }}</strong>? This action cannot be undone.
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                            <button type="submit" class="btn btn-danger">Confirm Delete</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                        @endcan
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-4 text-muted">
                                        <i class="bi bi-database-exclamation fs-3 d-block mb-2"></i>
                                        No backup snapshots created yet. Create a snapshot using the button above.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($backups->hasPages())
                    <div class="mt-3">
                        {{ $backups->links() }}
                    </div>
                @endif
            </div>
        </div>

        <!-- BACKUP CONFIGURATION & SCHEDULE POLICY -->
        <div class="col-lg-4">
            <div class="card-variant-d p-4 h-100">
                <div class="d-flex align-items-center justify-content-between mb-3 border-bottom pb-3">
                    <h5 class="fw-bold mb-0 text-body"><i class="bi bi-gear-fill me-2 text-primary"></i>Retention &amp; Schedule</h5>
                    <span class="badge bg-primary-subtle text-primary small">Policy Config</span>
                </div>

                @can('backup.settings')
                <form action="{{ route('backup.settings.update') }}" method="POST">
                    @csrf
                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" name="auto_backup_enabled" value="1" id="autoBackupSwitch" {{ ($settings['auto_backup_enabled'] ?? false) ? 'checked' : '' }}>
                        <label class="form-check-label fw-semibold" for="autoBackupSwitch">Automated Scheduled Backups</label>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Backup Frequency</label>
                        <select name="auto_backup_frequency" class="form-select">
                            <option value="daily" {{ ($settings['auto_backup_frequency'] ?? 'daily') === 'daily' ? 'selected' : '' }}>Daily (Midnight 02:00 AM)</option>
                            <option value="weekly" {{ ($settings['auto_backup_frequency'] ?? '') === 'weekly' ? 'selected' : '' }}>Weekly (Every Sunday)</option>
                            <option value="monthly" {{ ($settings['auto_backup_frequency'] ?? '') === 'monthly' ? 'selected' : '' }}>Monthly (1st of Month)</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Retention Limit (Keep Last N Backups)</label>
                        <input type="number" name="backup_retention_days" class="form-control" min="3" max="180" value="{{ $settings['backup_retention_days'] ?? 14 }}" required>
                        <div class="form-text small">Older snapshots beyond this limit are safely pruned, preserving storage.</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Default Snapshot Scope</label>
                        <select name="backup_type" class="form-select">
                            <option value="database" {{ ($settings['backup_type'] ?? 'database') === 'database' ? 'selected' : '' }}>Database Only (.sql)</option>
                            <option value="full" {{ ($settings['backup_type'] ?? '') === 'full' ? 'selected' : '' }}>Database + Application Uploads</option>
                        </select>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 fw-semibold mt-3">
                        <i class="bi bi-save me-1"></i> Save Backup Configuration
                    </button>
                </form>
                @else
                <div class="alert alert-info small">
                    <i class="bi bi-info-circle me-1"></i> Backup settings are read-only for your current role.
                </div>
                @endcan

                <div class="p-3 bg-body-tertiary rounded-3 border mt-4 small">
                    <h6 class="fw-bold mb-1"><i class="bi bi-shield-lock text-success me-1"></i>Disaster Security Model:</h6>
                    <ul class="mb-0 ps-3 text-muted">
                        <li>Backups are isolated under <code>storage/app/backups</code>.</li>
                        <li>Direct web access (public URL) is completely blocked.</li>
                        <li>Downloads require authenticated token streaming.</li>
                        <li>Restores require explicit <code>RESTORE</code> typing.</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- CREATE BACKUP MODAL -->
<div class="modal fade" id="createBackupModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="{{ route('backup.create') }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-bold"><i class="bi bi-database me-2 text-teal"></i>Create On-Demand Backup</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Snapshot Type</label>
                        <select name="type" class="form-select">
                            <option value="database" selected>Database SQL Dump (Fast, Non-blocking)</option>
                            <option value="full">Database + Storage Media</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Optional Notes / Tag</label>
                        <input type="text" name="notes" class="form-control" placeholder="e.g. Pre-upgrade snapshot, month end...">
                    </div>
                    <p class="text-muted small mb-0"><i class="bi bi-info-circle me-1"></i>The database will remain online during dump execution.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-teal text-white fw-bold" style="background-color: #0d9488;">
                        <i class="bi bi-play-circle me-1"></i> Start Backup Creation
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

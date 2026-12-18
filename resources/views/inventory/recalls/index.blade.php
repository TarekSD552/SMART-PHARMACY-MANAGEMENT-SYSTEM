@extends('layouts.app')

@section('title', 'Medicine Recalls')

@section('content')
<div class="container-fluid px-4 py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="h3 fw-bold text-dark dark:text-white mb-1">Medicine Recall Management</h2>
            <p class="text-muted small mb-0">Track manufacturer & regulatory batch recalls, block dispensing instantly, and trace affected sales</p>
        </div>
        @can('recall.create')
        <a href="{{ route('inventory.recalls.create') }}" class="btn btn-danger">
            <i class="bi bi-shield-exclamation me-1"></i> Initiate Batch Recall
        </a>
        @endcan
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light text-muted small text-uppercase">
                        <tr>
                            <th class="ps-4">Recall Number</th>
                            <th>Date</th>
                            <th>Medicine</th>
                            <th>Target Batch</th>
                            <th>Status</th>
                            <th>Severity</th>
                            <th>Initiator</th>
                            <th class="text-end pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recalls as $recall)
                        <tr>
                            <td class="ps-4 fw-bold font-monospace text-danger">
                                <a href="{{ route('inventory.recalls.show', $recall) }}" class="text-decoration-none">
                                    {{ $recall->recall_number }}
                                </a>
                            </td>
                            <td>{{ $recall->recall_date ? $recall->recall_date->format('M d, Y') : 'N/A' }}</td>
                            <td>
                                <span class="fw-bold text-dark">{{ $recall->medicine->name ?? 'All Batches' }}</span>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border font-monospace">{{ $recall->batch->batch_number ?? 'Specific Batch' }}</span>
                            </td>
                            <td>
                                @if($recall->status === 'DRAFT')
                                    <span class="badge bg-secondary">Draft</span>
                                @elseif($recall->status === 'PENDING_APPROVAL')
                                    <span class="badge bg-warning text-dark">Pending Approval</span>
                                @elseif($recall->status === 'ACTIVE')
                                    <span class="badge bg-danger animate-pulse">ACTIVE RECALL</span>
                                @elseif($recall->status === 'RESOLVED')
                                    <span class="badge bg-success">Resolved / Closed</span>
                                @else
                                    <span class="badge bg-dark">{{ $recall->status }}</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-danger-subtle text-danger">{{ $recall->severity ?? 'CRITICAL' }}</span>
                            </td>
                            <td>{{ $recall->creator->name ?? 'System' }}</td>
                            <td class="text-end pe-4">
                                <a href="{{ route('inventory.recalls.show', $recall) }}" class="btn btn-sm btn-outline-danger">
                                    <i class="bi bi-eye"></i> Trace & Manage
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="bi bi-shield-check display-6 d-block mb-2 text-success opacity-50"></i>
                                No medicine recalls recorded. All pharmacy batches are clear.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($recalls->hasPages())
        <div class="card-footer bg-transparent border-0 py-3">
            {{ $recalls->links() }}
        </div>
        @endif
    </div>
</div>
@endsection

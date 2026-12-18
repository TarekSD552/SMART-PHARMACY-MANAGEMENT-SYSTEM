@extends('layouts.app')

@section('title', 'Income Receipt - ' . $income->income_number)

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex align-items-center justify-content-between mb-4 no-print">
        <div>
            <h1 class="h3 fw-bold mb-0 text-body">{{ $income->income_number }}</h1>
            <p class="text-muted small mb-0">{{ $income->source }} &bull; {{ $income->category->name }}</p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <button onclick="window.print()" class="btn btn-outline-primary">
                <i class="bi bi-printer me-1"></i> Print Receipt
            </button>
            <a href="{{ route('finance.income.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Back
            </a>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4 col-12 col-lg-8 mx-auto p-4 bg-body">
        <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-4">
            <div>
                <h4 class="fw-bold mb-1 text-primary">SMART PHARMACY DISPENSARY</h4>
                <div class="small text-muted">Miscellaneous Income Receipt Voucher</div>
            </div>
            <div class="text-end font-monospace">
                <div class="fw-bold fs-5">{{ $income->income_number }}</div>
                <div class="text-muted small">Date: {{ $income->income_date ? $income->income_date->format('Y-m-d') : 'N/A' }}</div>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-6">
                <div class="p-3 rounded-3 bg-light border">
                    <span class="small text-uppercase fw-semibold text-muted">Income Category</span>
                    <div class="fw-bold fs-5 mt-1">{{ $income->category->name }}</div>
                </div>
            </div>
            <div class="col-6">
                <div class="p-3 rounded-3 bg-light border">
                    <span class="small text-uppercase fw-semibold text-muted">Credited Account</span>
                    <div class="fw-bold fs-5 mt-1">{{ $income->account->name }}</div>
                    <div class="small text-muted">{{ $income->account->account_number ?: 'Main Account' }}</div>
                </div>
            </div>
        </div>

        <table class="table table-bordered mb-4">
            <tbody>
                <tr>
                    <th class="w-30 bg-light">Received Amount</th>
                    <td class="font-monospace fw-bold fs-5 text-success">+{{ number_format($income->amount, 2) }}</td>
                </tr>
                <tr>
                    <th class="bg-light">Received From / Source</th>
                    <td class="fw-semibold">{{ $income->source }}</td>
                </tr>
                @if($income->description)
                <tr>
                    <th class="bg-light">Description</th>
                    <td>{{ $income->description }}</td>
                </tr>
                @endif
                <tr>
                    <th class="bg-light">Received By</th>
                    <td>{{ $income->creator?->name ?? 'System' }}</td>
                </tr>
            </tbody>
        </table>

        <div class="row pt-5 mt-4 text-center">
            <div class="col-6 border-top pt-2 small text-muted">Received By (Staff)</div>
            <div class="col-6 border-top pt-2 small text-muted">Authorized Signatory</div>
        </div>
    </div>
</div>
@endsection

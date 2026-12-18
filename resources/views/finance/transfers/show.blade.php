@extends('layouts.app')

@section('title', 'Transfer Voucher - ' . $transfer->transfer_number)

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex align-items-center justify-content-between mb-4 no-print">
        <div>
            <h1 class="h3 fw-bold mb-0 text-body">Fund Transfer Voucher</h1>
            <p class="text-muted small mb-0">{{ $transfer->transfer_number }} &bull; Traceable Money Movement</p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <button onclick="window.print()" class="btn btn-outline-primary">
                <i class="bi bi-printer me-1"></i> Print Voucher
            </button>
            <a href="{{ route('finance.transfers.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Back
            </a>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4 col-12 col-lg-8 mx-auto p-4 bg-body">
        <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-4">
            <div>
                <h4 class="fw-bold mb-1 text-primary">SMART PHARMACY DISPENSARY</h4>
                <div class="small text-muted">Inter-Account Fund Transfer Voucher</div>
            </div>
            <div class="text-end font-monospace">
                <div class="fw-bold fs-5">{{ $transfer->transfer_number }}</div>
                <div class="text-muted small">Date: {{ $transfer->transfer_date ? $transfer->transfer_date->format('Y-m-d') : 'N/A' }}</div>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-6">
                <div class="p-3 rounded-3 bg-danger-subtle border border-danger-subtle">
                    <span class="small text-uppercase fw-semibold text-danger">Debited From (Source)</span>
                    <div class="fw-bold fs-5 mt-1">{{ $transfer->fromAccount->name }}</div>
                    <div class="small text-muted">{{ $transfer->fromAccount->account_number ?: 'Physical Cash / Main' }}</div>
                    <div class="mt-2 text-danger fw-bold font-monospace">-{{ number_format($transfer->amount + $transfer->transfer_fee, 2) }}</div>
                </div>
            </div>
            <div class="col-6">
                <div class="p-3 rounded-3 bg-success-subtle border border-success-subtle">
                    <span class="small text-uppercase fw-semibold text-success">Credited To (Destination)</span>
                    <div class="fw-bold fs-5 mt-1">{{ $transfer->toAccount->name }}</div>
                    <div class="small text-muted">{{ $transfer->toAccount->account_number ?: 'Physical Cash / Main' }}</div>
                    <div class="mt-2 text-success fw-bold font-monospace">+{{ number_format($transfer->amount, 2) }}</div>
                </div>
            </div>
        </div>

        <table class="table table-bordered mb-4">
            <tbody>
                <tr>
                    <th class="w-25 bg-light">Principal Amount</th>
                    <td class="font-monospace fw-bold">{{ number_format($transfer->amount, 2) }}</td>
                </tr>
                <tr>
                    <th class="bg-light">Transfer / Gateway Fee</th>
                    <td class="font-monospace">{{ number_format($transfer->transfer_fee, 2) }}</td>
                </tr>
                <tr>
                    <th class="bg-light">Total Source Deduction</th>
                    <td class="font-monospace fw-bold text-danger">{{ number_format($transfer->amount + $transfer->transfer_fee, 2) }}</td>
                </tr>
                @if($transfer->reference_no)
                <tr>
                    <th class="bg-light">Reference / Slip #</th>
                    <td>{{ $transfer->reference_no }}</td>
                </tr>
                @endif
                @if($transfer->notes)
                <tr>
                    <th class="bg-light">Purpose / Notes</th>
                    <td>{{ $transfer->notes }}</td>
                </tr>
                @endif
                <tr>
                    <th class="bg-light">Authorized By</th>
                    <td>{{ $transfer->creator?->name ?? 'System' }}</td>
                </tr>
            </tbody>
        </table>

        <div class="row pt-5 mt-4 text-center">
            <div class="col-4 border-top pt-2 small text-muted">Initiated By</div>
            <div class="col-4 border-top pt-2 small text-muted">Checked By</div>
            <div class="col-4 border-top pt-2 small text-muted">Authorized Signatory</div>
        </div>
    </div>
</div>
@endsection

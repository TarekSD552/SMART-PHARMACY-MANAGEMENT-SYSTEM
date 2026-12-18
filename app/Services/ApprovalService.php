<?php

namespace App\Services;

use App\Enums\ApprovalStatus;
use App\Models\ApprovalAction;
use App\Models\ApprovalRequest;
use App\Models\Expense;
use App\Models\MedicineRecall;
use App\Models\Purchase;
use App\Models\PurchaseReturn;
use App\Models\SalesReturn;
use App\Models\Setting;
use App\Models\StockAdjustment;
use App\Models\StockCount;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class ApprovalService
{
    /**
     * Generate unique, collision-resistant Approval Request Number.
     * Pattern: APR-YYYYMM-00001
     */
    public static function generateRequestNumber(): string
    {
        $prefix = 'APR-' . date('Ym') . '-';
        $latest = ApprovalRequest::where('request_number', 'LIKE', $prefix . '%')
            ->orderByDesc('id')
            ->first();

        $nextNumber = 1;
        if ($latest && preg_match('/-(\d+)$/', $latest->request_number, $matches)) {
            $nextNumber = ((int) $matches[1]) + 1;
        }

        $code = $prefix . str_pad((string) $nextNumber, 5, '0', STR_PAD_LEFT);
        while (ApprovalRequest::where('request_number', $code)->exists()) {
            $nextNumber++;
            $code = $prefix . str_pad((string) $nextNumber, 5, '0', STR_PAD_LEFT);
        }

        return $code;
    }

    /**
     * Create an approval request.
     */
    public static function createRequest(
        string $requestType,
        ?Model $reference = null,
        ?int $requestedBy = null,
        ?float $amount = null,
        string $priority = 'medium',
        ?string $reason = null,
        ?array $requestedData = null
    ): ApprovalRequest {
        return DB::transaction(function () use ($requestType, $reference, $requestedBy, $amount, $priority, $reason, $requestedData) {
            return ApprovalRequest::create([
                'request_number' => self::generateRequestNumber(),
                'request_type' => $requestType,
                'reference_type' => $reference ? get_class($reference) : null,
                'reference_id' => $reference ? $reference->getKey() : null,
                'requested_by' => $requestedBy ?? auth()->id(),
                'status' => ApprovalStatus::PENDING,
                'priority' => $priority,
                'amount' => $amount,
                'reason' => $reason,
                'requested_data' => $requestedData,
            ]);
        });
    }

    /**
     * Process Approval with row locking, self-approval policy, and module effect dispatch.
     */
    public static function approve(int $requestId, User $approver, ?string $comments = null): ApprovalRequest
    {
        return DB::transaction(function () use ($requestId, $approver, $comments) {
            /** @var ApprovalRequest $approvalRequest */
            $approvalRequest = ApprovalRequest::where('id', $requestId)
                ->lockForUpdate()
                ->firstOrFail();

            // Concurrency guard: Re-check status
            if ($approvalRequest->status !== ApprovalStatus::PENDING) {
                throw new RuntimeException("Approval request #{$approvalRequest->request_number} has already been processed (Current status: {$approvalRequest->status->value}).");
            }

            // Self-approval policy check
            $selfApprovalAllowed = Setting::get('approval_self_approval_allowed', false);
            if ($approvalRequest->requested_by === $approver->id && !$approver->isSuperAdmin() && !$selfApprovalAllowed) {
                throw new RuntimeException('Self-approval is restricted. A different authorized manager must approve this request.');
            }

            $approvalRequest->status = ApprovalStatus::APPROVED;
            $approvalRequest->approver_id = $approver->id;
            $approvalRequest->save();

            ApprovalAction::create([
                'approval_request_id' => $approvalRequest->id,
                'user_id' => $approver->id,
                'action' => 'approved',
                'comments' => $comments ?: 'Approved by authorized manager.',
            ]);

            // Dispatch domain/module effect based on reference type
            self::applyApprovalEffect($approvalRequest, $approver, $comments);

            AuditService::log('approve', 'approvals', $approvalRequest, [
                'status' => 'pending',
            ], [
                'status' => 'approved',
                'approver_id' => $approver->id,
                'comments' => $comments,
            ]);

            return $approvalRequest;
        });
    }

    /**
     * Process Rejection with row locking, reason enforcement, and status dispatch.
     */
    public static function reject(int $requestId, User $approver, string $reason): ApprovalRequest
    {
        $trimmedReason = trim($reason);
        if (empty($trimmedReason)) {
            throw new InvalidArgumentException('A specific rejection reason is required.');
        }

        return DB::transaction(function () use ($requestId, $approver, $trimmedReason) {
            /** @var ApprovalRequest $approvalRequest */
            $approvalRequest = ApprovalRequest::where('id', $requestId)
                ->lockForUpdate()
                ->firstOrFail();

            // Concurrency guard: Re-check status
            if ($approvalRequest->status !== ApprovalStatus::PENDING) {
                throw new RuntimeException("Approval request #{$approvalRequest->request_number} has already been processed (Current status: {$approvalRequest->status->value}).");
            }

            $approvalRequest->status = ApprovalStatus::REJECTED;
            $approvalRequest->approver_id = $approver->id;
            $approvalRequest->save();

            ApprovalAction::create([
                'approval_request_id' => $approvalRequest->id,
                'user_id' => $approver->id,
                'action' => 'rejected',
                'comments' => $trimmedReason,
            ]);

            // Dispatch domain/module effect
            self::applyRejectionEffect($approvalRequest, $approver, $trimmedReason);

            AuditService::log('reject', 'approvals', $approvalRequest, [
                'status' => 'pending',
            ], [
                'status' => 'rejected',
                'approver_id' => $approver->id,
                'reason' => $trimmedReason,
            ]);

            return $approvalRequest;
        });
    }

    /**
     * Apply module-level business effect when an approval request is approved.
     */
    protected static function applyApprovalEffect(ApprovalRequest $approvalRequest, User $approver, ?string $comments): void
    {
        $ref = $approvalRequest->reference;
        if (!$ref) {
            return;
        }

        if ($ref instanceof Expense) {
            if ($ref->status === 'pending') {
                $ref->update([
                    'status' => 'approved',
                    'approved_by' => $approver->id,
                ]);
            }
        } elseif ($ref instanceof SalesReturn) {
            if ($ref->status === 'pending') {
                $ref->update([
                    'status' => 'approved',
                    'approved_by' => $approver->id,
                ]);
            }
        } elseif ($ref instanceof PurchaseReturn) {
            if ($ref->status === 'pending') {
                $ref->update([
                    'status' => 'approved',
                    'approved_by' => $approver->id,
                ]);
            }
        } elseif ($ref instanceof StockAdjustment) {
            if ($ref->status === 'pending') {
                $ref->update([
                    'status' => 'approved',
                    'approved_by' => $approver->id,
                ]);
            }
        } elseif ($ref instanceof StockCount) {
            if ($ref->status === 'pending') {
                $ref->update([
                    'status' => 'approved',
                    'approved_by' => $approver->id,
                ]);
            }
        } elseif ($ref instanceof MedicineRecall) {
            if ($ref->status === 'pending') {
                $ref->update([
                    'status' => 'approved',
                    'approved_by' => $approver->id,
                ]);
            }
        } elseif ($ref instanceof Purchase) {
            if ($ref->status === 'draft' || $ref->status === 'pending') {
                $ref->update([
                    'status' => 'ordered',
                ]);
            }
        }
    }

    /**
     * Apply module-level business effect when an approval request is rejected.
     */
    protected static function applyRejectionEffect(ApprovalRequest $approvalRequest, User $approver, string $reason): void
    {
        $ref = $approvalRequest->reference;
        if (!$ref) {
            return;
        }

        if ($ref instanceof Expense) {
            $ref->update([
                'status' => 'rejected',
                'approved_by' => $approver->id,
            ]);
        } elseif ($ref instanceof SalesReturn) {
            $ref->update([
                'status' => 'rejected',
                'approved_by' => $approver->id,
            ]);
        } elseif ($ref instanceof PurchaseReturn) {
            $ref->update([
                'status' => 'rejected',
                'approved_by' => $approver->id,
            ]);
        } elseif ($ref instanceof StockAdjustment) {
            $ref->update([
                'status' => 'rejected',
                'approved_by' => $approver->id,
            ]);
        } elseif ($ref instanceof MedicineRecall) {
            $ref->update([
                'status' => 'cancelled',
                'approved_by' => $approver->id,
            ]);
        }
    }
}

<?php

namespace App\Http\Controllers;

use App\Enums\ApprovalStatus;
use App\Models\ApprovalRequest;
use App\Models\User;
use App\Services\ApprovalService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;
use RuntimeException;

class ApprovalCenterController extends Controller
{
    /**
     * List all approval requests with rich filters and real-time operational cards.
     */
    public function index(Request $request)
    {
        $status = $request->input('status', 'pending');
        $query = ApprovalRequest::with(['requestedBy', 'approver', 'reference']);

        if ($status !== 'all' && in_array($status, ['pending', 'approved', 'rejected'], true)) {
            $query->where('status', $status);
        }

        if ($request->filled('type')) {
            $query->where('request_type', $request->type);
        }

        if ($request->filled('priority')) {
            $query->where('priority', $request->priority);
        }

        if ($request->filled('requester_id')) {
            $query->where('requested_by', $request->requester_id);
        }

        if ($request->filled('date')) {
            $query->whereDate('created_at', $request->date);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('request_number', 'like', "%{$search}%")
                  ->orWhere('request_type', 'like', "%{$search}%")
                  ->orWhere('reason', 'like', "%{$search}%");
            });
        }

        $requests = $query->orderByDesc('id')->paginate(15)->withQueryString();

        $today = Carbon::today();
        $counts = [
            'pending' => ApprovalRequest::where('status', ApprovalStatus::PENDING)->count(),
            'approved_today' => ApprovalRequest::where('status', ApprovalStatus::APPROVED)->whereDate('updated_at', $today)->count(),
            'rejected_today' => ApprovalRequest::where('status', ApprovalStatus::REJECTED)->whereDate('updated_at', $today)->count(),
            'my_requests' => ApprovalRequest::where('requested_by', Auth::id())->count(),
            'awaiting_my_approval' => ApprovalRequest::where('status', ApprovalStatus::PENDING)->where('requested_by', '!=', Auth::id())->count(),
            'high_priority' => ApprovalRequest::where('status', ApprovalStatus::PENDING)->whereIn('priority', ['urgent', 'high'])->count(),
            'all' => ApprovalRequest::count(),
        ];

        $requesters = User::has('role')->orderBy('name')->get();
        $availableTypes = ApprovalRequest::distinct()->pluck('request_type')->filter()->values();

        return view('approvals.index', compact('requests', 'counts', 'status', 'requesters', 'availableTypes'));
    }

    /**
     * Show detail view for an approval request.
     */
    public function show(ApprovalRequest $approvalRequest)
    {
        $approvalRequest->load(['requestedBy', 'approver', 'reference', 'actions.user']);

        return view('approvals.show', compact('approvalRequest'));
    }

    /**
     * Approve a request with concurrency locking and domain effect dispatch.
     */
    public function approve(ApprovalRequest $approvalRequest, Request $request)
    {
        try {
            $comments = $request->input('comments', 'Approved by authorized manager');
            ApprovalService::approve($approvalRequest->id, Auth::user(), $comments);

            return redirect()->route('approvals.index')
                ->with('success', "Approval request #{$approvalRequest->request_number} has been approved successfully.");
        } catch (RuntimeException | InvalidArgumentException $e) {
            return redirect()->back()
                ->with('error', $e->getMessage());
        }
    }

    /**
     * Reject a request requiring specific mandatory reason.
     */
    public function reject(ApprovalRequest $approvalRequest, Request $request)
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ], [
            'reason.required' => 'A rejection reason is mandatory to reject an operational request.',
            'reason.min' => 'Please provide a descriptive rejection reason (minimum 3 characters).',
        ]);

        try {
            ApprovalService::reject($approvalRequest->id, Auth::user(), $validated['reason']);

            return redirect()->route('approvals.index')
                ->with('success', "Approval request #{$approvalRequest->request_number} has been rejected.");
        } catch (RuntimeException | InvalidArgumentException $e) {
            return redirect()->back()
                ->with('error', $e->getMessage());
        }
    }
}

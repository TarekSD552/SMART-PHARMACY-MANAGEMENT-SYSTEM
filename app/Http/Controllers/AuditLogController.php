<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuditService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    /**
     * Audit Log Trail Index.
     */
    public function index(Request $request)
    {
        $query = AuditLog::with('user');

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->filled('module')) {
            $query->where('module', $request->module);
        }

        if ($request->filled('action')) {
            $query->where('action', $request->action);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('module', 'like', "%{$search}%")
                  ->orWhere('action', 'like', "%{$search}%")
                  ->orWhere('ip_address', 'like', "%{$search}%")
                  ->orWhere('record_id', 'like', "%{$search}%")
                  ->orWhereHas('user', fn($sq) => $sq->where('name', 'like', "%{$search}%"));
            });
        }

        $logs = $query->latest('id')->paginate(20)->withQueryString();

        $metrics = [
            'total_events' => AuditLog::count(),
            'events_today' => AuditLog::whereDate('created_at', Carbon::today())->count(),
            'modules_tracked' => AuditLog::distinct('module')->count('module'),
            'actors_count' => AuditLog::distinct('user_id')->count('user_id'),
        ];

        $users = User::orderBy('name')->get();
        $modules = AuditLog::distinct()->pluck('module')->filter()->values();
        $actions = AuditLog::distinct()->pluck('action')->filter()->values();

        return view('audit.index', compact('logs', 'metrics', 'users', 'modules', 'actions'));
    }

    /**
     * Detail view of single audit record with readable structured diff.
     */
    public function show(AuditLog $auditLog)
    {
        $auditLog->load('user');

        $diffs = AuditService::formatDiff($auditLog->old_values, $auditLog->new_values);

        return view('audit.show', compact('auditLog', 'diffs'));
    }
}

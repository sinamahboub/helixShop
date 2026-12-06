<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AuditLogController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $action = is_string($request->query('action')) ? mb_substr(trim($request->query('action')), 0, 100) : '';

        $logs = AdminAuditLog::query()
            ->with(['admin:id,name', 'targetUser:id,name'])
            ->when($action !== '', fn ($query) => $query->where('action', $action))
            ->latest()
            ->paginate(30)
            ->withQueryString()
            ->through(fn (AdminAuditLog $log): array => [
                'id' => $log->id,
                'action' => $log->action,
                'admin_name' => $log->admin?->name,
                'target_name' => $log->targetUser?->name,
                'details' => $log->details,
                'created_at' => $log->created_at?->toISOString(),
            ]);

        return Inertia::render('Admin/AuditLogs/Index', [
            'logs' => $logs,
            'actions' => AdminAuditLog::query()->distinct()->orderBy('action')->pluck('action')->all(),
            'filters' => [
                'action' => $action,
            ],
        ]);
    }
}

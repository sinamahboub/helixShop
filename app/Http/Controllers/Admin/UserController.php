<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', User::class);

        $search = is_string($request->query('q')) ? mb_substr(trim($request->query('q')), 0, 100) : '';
        $role = $request->query('role');
        $role = in_array($role, ['customer', 'admin'], true) ? $role : '';

        $users = User::query()
            ->withCount('orders')
            ->when($search !== '', fn ($query) => $query
                ->where('name', 'like', '%'.$search.'%')
                ->orWhere('email', 'like', '%'.$search.'%'))
            ->when($role !== '', fn ($query) => $query->where('role', $role))
            ->latest()
            ->paginate(20)
            ->withQueryString()
            ->through(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'mobile' => $user->mobile,
                'role' => $user->role->value,
                'email_verified_at' => $user->email_verified_at?->toISOString(),
                'orders_count' => $user->orders_count,
                'created_at' => $user->created_at?->toISOString(),
            ]);

        return Inertia::render('Admin/Users/Index', [
            'users' => $users,
            'filters' => [
                'q' => $search,
                'role' => $role,
            ],
        ]);
    }

    public function show(Request $request, User $user): Response
    {
        abort_unless($request->user()?->isAdmin(), 403);
        Gate::authorize('view', $user);

        $orders = Order::query()
            ->where('user_id', $user->id)
            ->withCount('items')
            ->latest()
            ->limit(20)
            ->get()
            ->map(fn (Order $order): array => [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'payable_amount' => $order->payable_amount,
                'order_status' => $order->order_status->value,
                'payment_status' => $order->payment_status->value,
                'items_count' => $order->items_count,
                'created_at' => $order->created_at?->toISOString(),
            ])
            ->all();

        $auditLogs = AdminAuditLog::query()
            ->where('target_user_id', $user->id)
            ->with('admin:id,name')
            ->latest()
            ->limit(20)
            ->get()
            ->map(fn (AdminAuditLog $log): array => [
                'id' => $log->id,
                'action' => $log->action,
                'admin_name' => $log->admin?->name,
                'details' => $log->details,
                'created_at' => $log->created_at?->toISOString(),
            ])
            ->all();

        return Inertia::render('Admin/Users/Show', [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'mobile' => $user->mobile,
                'role' => $user->role->value,
                'email_verified_at' => $user->email_verified_at?->toISOString(),
                'created_at' => $user->created_at?->toISOString(),
            ],
            'orders' => $orders,
            'audit_logs' => $auditLogs,
        ]);
    }
}

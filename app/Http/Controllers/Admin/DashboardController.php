<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $latestOrders = Order::query()
            ->with('user:id,name')
            ->latest()
            ->limit(5)
            ->get()
            ->map(fn (Order $order): array => [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'user_name' => $order->user?->name ?? $order->user_name,
                'payable_amount' => $order->payable_amount,
                'order_status' => $order->order_status->value,
                'payment_status' => $order->payment_status->value,
                'created_at' => $order->created_at?->toISOString(),
            ])
            ->all();

        $latestLogs = AdminAuditLog::query()
            ->with(['admin:id,name', 'targetUser:id,name'])
            ->latest()
            ->limit(5)
            ->get()
            ->map(fn (AdminAuditLog $log): array => [
                'id' => $log->id,
                'action' => $log->action,
                'admin_name' => $log->admin?->name,
                'target_name' => $log->targetUser?->name,
                'created_at' => $log->created_at?->toISOString(),
            ])
            ->all();

        return Inertia::render('Admin/Dashboard', [
            'stats' => [
                'products_count' => Product::query()->count(),
                'active_products_count' => Product::query()->active()->count(),
                'orders_count' => Order::query()->count(),
                'users_count' => User::query()->count(),
                'paid_revenue' => (int) Order::query()
                    ->where('payment_status', PaymentStatus::Successful)
                    ->sum('payable_amount'),
            ],
            'latest_orders' => $latestOrders,
            'latest_logs' => $latestLogs,
        ]);
    }
}

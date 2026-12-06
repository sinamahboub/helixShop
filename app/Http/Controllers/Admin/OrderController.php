<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\ActorType;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderStatusLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $search = is_string($request->query('q')) ? mb_substr(trim($request->query('q')), 0, 100) : '';
        $orderStatus = $request->query('order_status');
        $orderStatus = is_string($orderStatus) && in_array($orderStatus, array_column(OrderStatus::cases(), 'value'), true) ? $orderStatus : '';
        $paymentStatus = $request->query('payment_status');
        $paymentStatus = is_string($paymentStatus) && in_array($paymentStatus, array_column(PaymentStatus::cases(), 'value'), true) ? $paymentStatus : '';

        $orders = Order::query()
            ->with('user:id,name')
            ->when($search !== '', fn ($query) => $query
                ->where('order_number', 'like', '%'.$search.'%')
                ->orWhere('user_email', 'like', '%'.$search.'%')
                ->orWhereHas('user', fn ($userQuery) => $userQuery->where('email', 'like', '%'.$search.'%')))
            ->when($orderStatus !== '', fn ($query) => $query->where('order_status', $orderStatus))
            ->when($paymentStatus !== '', fn ($query) => $query->where('payment_status', $paymentStatus))
            ->latest()
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Order $order): array => [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'user_name' => $order->user?->name ?? $order->user_name,
                'user_email' => $order->user_email,
                'total_amount' => $order->total_amount,
                'payable_amount' => $order->payable_amount,
                'order_status' => $order->order_status->value,
                'payment_status' => $order->payment_status->value,
                'created_at' => $order->created_at?->toISOString(),
            ]);

        return Inertia::render('Admin/Orders/Index', [
            'orders' => $orders,
            'filters' => [
                'q' => $search,
                'order_status' => $orderStatus,
                'payment_status' => $paymentStatus,
            ],
        ]);
    }

    public function show(Request $request, Order $order): Response
    {
        abort_unless($request->user()?->isAdmin(), 403);
        Gate::authorize('view', $order);

        $order->load([
            'user:id,name,email,mobile',
            'items.product:id,title,slug',
            'transactions',
            'statusLogs.admin:id,name',
            'coupon:id,code',
            'reconciliationEvents.admin:id,name',
        ]);

        return Inertia::render('Admin/Orders/Show', [
            'order' => [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'user_id' => $order->user_id,
                'user_name' => $order->user?->name ?? $order->user_name,
                'user_email' => $order->user_email,
                'user_mobile' => $order->user_mobile,
                'address' => $order->address,
                'total_amount' => $order->total_amount,
                'discount_amount' => $order->discount_amount,
                'payable_amount' => $order->payable_amount,
                'coupon_code' => $order->coupon?->code,
                'order_status' => $order->order_status->value,
                'payment_status' => $order->payment_status->value,
                'inventory_status' => $order->inventory_status?->value,
                'paid_at' => $order->paid_at?->toISOString(),
                'reconciliation_status' => $order->reconciliation_status?->value,
                'reconciliation_note' => $order->reconciliation_note,
                'created_at' => $order->created_at?->toISOString(),
            ],
            'items' => $order->items->map(fn ($item): array => [
                'id' => $item->id,
                'product_title' => $item->product?->title ?? $item->product_title,
                'product_id' => $item->product_id,
                'quantity' => $item->quantity,
                'unit_price' => $item->unit_price,
                'total_price' => $item->total_price,
            ])->all(),
            'transactions' => $order->transactions->map(fn ($transaction): array => [
                'id' => $transaction->id,
                'gateway' => $transaction->gateway,
                'authority' => $transaction->authority,
                'amount' => $transaction->amount,
                'ref_id' => $transaction->ref_id,
                'request_status' => $transaction->request_status?->value ?? $transaction->request_status,
                'payment_status' => $transaction->payment_status?->value ?? $transaction->payment_status,
                'verified_at' => $transaction->verified_at?->toISOString(),
                'created_at' => $transaction->created_at?->toISOString(),
            ])->all(),
            'status_logs' => $order->statusLogs->map(fn ($log): array => [
                'id' => $log->id,
                'from_status' => $log->from_status,
                'to_status' => $log->to_status,
                'note' => $log->note,
                'actor_type' => $log->actor_type->value,
                'admin_name' => $log->admin?->name,
                'created_at' => $log->created_at?->toISOString(),
            ])->all(),
            'reconciliation_events' => $order->reconciliationEvents->map(fn ($event): array => [
                'id' => $event->id,
                'event_type' => $event->event_type,
                'reason' => $event->reason,
                'decision' => $event->decision,
                'actor_type' => $event->actor_type?->value ?? $event->actor_type,
                'admin_name' => $event->admin?->name,
                'created_at' => $event->created_at?->toISOString(),
            ])->all(),
        ]);
    }

    public function cancel(Request $request, Order $order): RedirectResponse
    {
        Gate::authorize('cancel', $order);

        if ($order->isPaid()) {
            return back()->with('error', 'سفارش پرداخت‌شده را نمی‌توان لغو کرد.');
        }

        $fromStatus = $order->order_status;

        $order->update([
            'order_status' => OrderStatus::Cancelled,
            'payment_status' => in_array($order->payment_status, [PaymentStatus::Unpaid, PaymentStatus::Pending], true)
                ? PaymentStatus::Cancelled
                : $order->payment_status,
        ]);

        OrderStatusLog::create([
            'order_id' => $order->id,
            'from_status' => $fromStatus->value,
            'to_status' => OrderStatus::Cancelled->value,
            'note' => 'لغو توسط مدیر از پنل مدیریت.',
            'actor_type' => ActorType::Admin,
            'admin_user_id' => $request->user()->id,
        ]);

        return back()->with('success', 'سفارش '.$order->order_number.' لغو شد.');
    }
}

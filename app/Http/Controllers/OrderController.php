<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    public function index(): Response
    {
        $orders = auth()->user()->orders()->withCount('items')->latest()->paginate(15);

        return Inertia::render('Orders/Index', [
            'orders' => $orders,
        ]);
    }

    public function show(Order $order): Response
    {
        Gate::authorize('view', $order);

        $order->load(['items.product', 'transactions', 'statusLogs', 'coupon', 'enrollments.product']);

        return Inertia::render('Orders/Show', [
            'order' => $order,
            // Enrollments drive the download buttons: only the order's own
            // enrollments, with remaining downloads, are exposed.
            'enrollments' => $order->enrollments->map(fn ($enrollment) => [
                'id' => $enrollment->id,
                'product_title' => $enrollment->product->title,
                'product_slug' => $enrollment->product->slug,
                'status' => $enrollment->status->value,
                'download_count' => $enrollment->download_count,
                'remaining_downloads' => $enrollment->remainingDownloads(),
                'can_download' => $enrollment->canDownload(),
                'has_file' => $enrollment->product->file_ref !== null && $enrollment->product->file_ref !== '',
            ])->all(),
        ]);
    }
}

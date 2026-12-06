<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\OrderService;
use Illuminate\Console\Command;

class ReleaseExpiredOrders extends Command
{
    /**
     * @var string
     */
    protected $signature = 'orders:release-expired';

    /**
     * @var string
     */
    protected $description = 'Release 15-minute inventory reservations whose orders were never paid';

    public function handle(OrderService $orders): int
    {
        $released = $orders->releaseExpiredReservations();

        $this->info("Released {$released} expired order(s).");

        return self::SUCCESS;
    }
}

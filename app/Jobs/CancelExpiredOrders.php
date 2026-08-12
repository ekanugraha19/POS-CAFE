<?php

namespace App\Jobs;

use App\Models\Order;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class CancelExpiredOrders implements ShouldQueue
{
    use Queueable;

    public function handle(): void
    {
        Order::query()
            ->where('status', Order::STATUS_PENDING)
            ->where('created_at', '<=', now()->subMinutes(10))
            ->update([
                'status' => Order::STATUS_CANCELLED,
            ]);
    }
}

<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Models\Setting;
use App\Services\OrderService;
use App\Services\ScheduleService;
use Illuminate\Console\Command;

class MarkNoShowOrders extends Command
{
    protected $signature = 'orders:mark-no-show';

    protected $description = 'Tandai booking yang tidak datang setelah toleransi sebagai No Show';

    public function handle(OrderService $orders, ScheduleService $schedule): int
    {
        if (! Setting::bool('auto_no_show', true)) {
            return self::SUCCESS;
        }
        $limit = now()->subMinutes($schedule->toleranceMinutes());
        $n = 0;
        Order::whereIn('status', Order::PRE_ARRIVAL)->where('arrival_at', '<', $limit)->each(function (Order $o) use ($orders, &$n) {
            $n += $orders->markNoShow($o) ? 1 : 0;
        });
        $this->info("{$n} booking ditandai No Show.");

        return self::SUCCESS;
    }
}

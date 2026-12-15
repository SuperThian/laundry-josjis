<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Services\Notifier;
use Illuminate\Console\Command;

class SendArrivalReminders extends Command
{
    protected $signature = 'orders:send-reminders {--within=120 : menit sebelum jadwal kedatangan}';

    protected $description = 'Kirim email pengingat kedatangan untuk booking yang segera tiba';

    public function handle(): int
    {
        $n = 0;
        Order::where('status', 'awaiting_arrival')->whereNull('reminder_sent_at')->whereNotNull('customer_email')
            ->whereBetween('arrival_at', [now(), now()->addMinutes((int) $this->option('within'))])
            ->each(function (Order $o) use (&$n) {
                $o->update(['reminder_sent_at' => now()]);
                Notifier::order($o, 'arrival_reminder');
                $n++;
            });
        $this->info("{$n} pengingat dikirim.");

        return self::SUCCESS;
    }
}

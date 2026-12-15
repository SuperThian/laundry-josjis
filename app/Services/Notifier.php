<?php

namespace App\Services;

use App\Mail\OrderNotificationMail;
use App\Models\EmailLog;
use App\Models\Order;
use App\Models\Setting;
use Illuminate\Support\Facades\Mail;

/** Kirim email transaksional lewat queue. Kegagalan tidak pernah membatalkan transaksi. */
class Notifier
{
    public const KINDS = [
        'booking_created' => 'Booking berhasil',
        'booking_confirmed' => 'Booking dikonfirmasi',
        'arrival_reminder' => 'Pengingat kedatangan',
        'invoice_issued' => 'Invoice final',
        'payment_received' => 'Pembayaran berhasil',
        'ready_for_pickup' => 'Cucian siap diambil',
        'cancelled' => 'Pembatalan',
        'refund_completed' => 'Refund',
    ];

    public static function order(Order $order, string $kind): void
    {
        if (! $order->customer_email || ! Setting::bool('mail_'.$kind, true)) {
            return;
        }
        // Order walk-in langsung dari kasir tidak perlu email "booking berhasil".
        if ($kind === 'booking_created' && $order->source !== 'website' && $order->arrival_at === null) {
            return;
        }
        try {
            Mail::to($order->customer_email)->queue(new OrderNotificationMail($order->id, $kind));
        } catch (\Throwable $e) {
            report($e);
            EmailLog::create([
                'to' => $order->customer_email, 'kind' => $kind, 'order_id' => $order->id,
                'subject' => self::KINDS[$kind] ?? $kind, 'status' => 'failed', 'error' => mb_substr($e->getMessage(), 0, 1000),
            ]);
        }
    }
}

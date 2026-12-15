<?php

namespace App\Mail;

use App\Models\EmailLog;
use App\Models\Order;
use App\Services\Notifier;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;

class OrderNotificationMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(public int $orderId, public string $kind)
    {
        $this->afterCommit();
    }

    private function order(): Order
    {
        return Order::with('items.addons')->findOrFail($this->orderId);
    }

    public function envelope(): Envelope
    {
        $o = $this->order();
        $subjects = [
            'booking_created' => 'Booking berhasil - '.$o->order_no,
            'booking_confirmed' => 'Booking dikonfirmasi - '.$o->order_no,
            'arrival_reminder' => 'Pengingat kedatangan - '.$o->order_no,
            'invoice_issued' => 'Invoice final - '.$o->order_no,
            'payment_received' => 'Pembayaran berhasil - '.$o->order_no,
            'ready_for_pickup' => 'Cucian siap diambil - '.$o->order_no,
            'cancelled' => 'Pesanan dibatalkan - '.$o->order_no,
            'refund_completed' => 'Refund diproses - '.$o->order_no,
        ];

        return new Envelope(subject: $subjects[$this->kind] ?? 'Laundry Josjis');
    }

    public function headers(): Headers
    {
        return new Headers(text: ['X-Josjis-Kind' => $this->kind, 'X-Josjis-Order' => (string) $this->orderId]);
    }

    public function content(): Content
    {
        $o = $this->order();
        $intro = match ($this->kind) {
            'booking_created' => 'Booking Anda sudah kami terima'.($o->status === 'pending_confirmation' ? ' dan sedang menunggu konfirmasi.' : '.').' Simpan nomor booking dan tautan pelacakan di bawah ini.',
            'booking_confirmed' => 'Booking Anda sudah dikonfirmasi. Kami tunggu kedatangan Anda di outlet.',
            'arrival_reminder' => 'Pengingat: Anda dijadwalkan datang ke outlet kami hari ini.',
            'invoice_issued' => 'Cucian Anda sudah ditimbang dan invoice final telah diterbitkan.',
            'payment_received' => 'Terima kasih, pembayaran Anda sudah kami terima.',
            'ready_for_pickup' => 'Cucian Anda sudah selesai dan siap diambil di outlet. Tunjukkan kode pengambilan saat mengambil.',
            'cancelled' => 'Pesanan Anda telah dibatalkan.'.($o->cancel_reason ? ' Alasan: '.$o->cancel_reason : ''),
            'refund_completed' => 'Pengembalian dana untuk pesanan Anda telah diproses.',
            default => '',
        };

        return new Content(view: 'emails.order', with: [
            'order' => $o, 'intro' => $intro, 'kind' => $this->kind,
            'trackUrl' => route('tracking.show', $o->tracking_token),
        ]);
    }

    public function failed(\Throwable $e): void
    {
        $o = Order::find($this->orderId);
        EmailLog::create([
            'to' => $o?->customer_email ?? '-', 'kind' => $this->kind, 'order_id' => $this->orderId,
            'subject' => Notifier::KINDS[$this->kind] ?? $this->kind, 'status' => 'failed', 'error' => mb_substr($e->getMessage(), 0, 1000),
        ]);
    }
}


<?php

namespace App\Listeners;

use App\Models\EmailLog;
use Illuminate\Mail\Events\MessageSent;

class LogSentEmail
{
    public function handle(MessageSent $event): void
    {
        $m = $event->message;
        $h = $m->getHeaders();
        $to = collect($m->getTo())->map(fn ($a) => $a->getAddress())->implode(', ');
        EmailLog::create([
            'to' => $to ?: '-',
            'subject' => mb_substr((string) $m->getSubject(), 0, 250),
            'kind' => $h->has('X-Josjis-Kind') ? $h->get('X-Josjis-Kind')->getBodyAsString() : 'system',
            'order_id' => $h->has('X-Josjis-Order') ? (int) $h->get('X-Josjis-Order')->getBodyAsString() : null,
            'status' => 'sent',
        ]);
    }
}

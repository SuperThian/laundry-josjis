<?php

namespace App\Http\Controllers\Admin\Ops;

use App\Models\Order;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class PrintController extends OpsController
{
    private function qr(Order $o, int $size): string
    {
        return (string) QrCode::format('svg')->size($size)->margin(0)->generate($this->trackingUrl($o));
    }

    public function nota(Order $order)
    {
        $order->load('items.addons', 'payments', 'refunds');

        return view('admin.print.nota', ['order' => $order, 'qr' => $this->qr($order, 96), 'url' => $this->trackingUrl($order)]);
    }

    public function label(Order $order)
    {
        $order->load('items');

        return view('admin.print.label', ['order' => $order, 'qr' => $this->qr($order, 90)]);
    }
}

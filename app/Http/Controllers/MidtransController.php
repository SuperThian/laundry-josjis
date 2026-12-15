<?php

namespace App\Http\Controllers;

use App\Services\PaymentService;
use Illuminate\Http\Request;

class MidtransController extends Controller
{
    public function notification(Request $r, PaymentService $payments)
    {
        [$code, $message] = $payments->handleNotification($r->all());

        return response()->json(['status' => $code, 'message' => $message], $code);
    }
}

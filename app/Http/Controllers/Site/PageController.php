<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Setting;

class PageController extends Controller
{
    public function contact()
    {
        return view('pages.contact', ['faqs' => Setting::json('faqs'), 'hours' => Hours::rows()]);
    }
}

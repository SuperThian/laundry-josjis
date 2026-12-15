<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Setting;
use App\Models\SpeedOption;

class HomeController extends Controller
{
    public function index()
    {
        $categories = ServiceCategory::active()->orderBy('sort_order')
            ->with(['services' => fn ($q) => $q->active()->with(['variants' => fn ($v) => $v->where('is_active', true)])])->get()
            ->map(function ($c) {
                $c->from_price = $c->services->flatMap->variants->min('price');
                $c->unit = $c->services->first()?->unit_label;
                $c->min_qty = $c->services->first()?->min_qty;

                return $c;
            })->filter(fn ($c) => $c->services->isNotEmpty());

        return view('home.index', [
            'categories' => $categories,
            'speeds' => SpeedOption::where('is_active', true)->orderBy('sort_order')->get(),
            'hours' => Hours::rows(),
            'faqs' => array_slice(Setting::json('faqs'), 0, 4),
            'featured' => Service::active()->with('category', 'variants')->orderBy('sort_order')->limit(6)->get(),
        ]);
    }
}

<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\ServiceCategory;

class CatalogController extends Controller
{
    public function index()
    {
        $categories = ServiceCategory::active()->orderBy('sort_order')
            ->with(['services' => fn ($q) => $q->active()->with(['variants' => fn ($v) => $v->where('is_active', true)->with('speed')])])->get()
            ->filter(fn ($c) => $c->services->isNotEmpty())->values();

        return view('catalog.index', compact('categories'));
    }

    public function show(Service $service)
    {
        abort_unless($service->is_active && $service->category?->is_active, 404);
        $service->load(['category.services' => fn ($q) => $q->active(), 'addons' => fn ($q) => $q->where('addons.is_active', true)]);
        $variants = $service->variants()->where('is_active', true)->with('speed')->get()
            ->filter(fn ($v) => $v->speed && $v->speed->is_active)->sortBy(fn ($v) => $v->speed->sort_order)->values();
        abort_if($variants->isEmpty(), 404);

        $max = \App\Models\Setting::int('booking_max_days_ahead', 14);
        $arrival = session('booking_arrival');
        $config = [
            'unit' => $service->price_unit,
            'minQty' => $service->price_unit === 'kg' ? (float) $service->min_qty : 0,
            'step' => (float) $service->rounding_step,
            'defaultQty' => $service->price_unit === 'kg' ? 5 : 1,
            'variants' => $variants->map(fn ($v) => [
                'id' => $v->id, 'name' => $v->speed->name, 'description' => $v->speed->description, 'price' => (int) $v->price,
                'hours' => $v->speed->duration_hours, 'sameDay' => $v->speed->kind === 'same_day',
                'closed' => (bool) $v->is_closed, 'closedNote' => $v->is_closed ? 'Ditutup sementara karena kapasitas produksi penuh.' : null,
                'isDefault' => (bool) $v->is_default,
            ])->all(),
            'addons' => $service->addons->map(fn ($a) => [
                'id' => $a->id, 'name' => $a->name, 'group' => $a->group, 'unit' => $a->unit, 'price' => (int) $a->price,
            ])->all(),
            'minDate' => now()->toDateString(),
            'maxDate' => now()->addDays($max)->toDateString(),
            'date' => $arrival['date'] ?? '',
            'time' => $arrival['time'] ?? '',
            'urls' => [
                'slots' => route('availability.slots'), 'check' => route('availability.check'), 'serviceId' => $service->id,
            ],
        ];

        return view('catalog.show', [
            'service' => $service, 'variants' => $variants, 'config' => $config,
            'siblings' => $service->category->services->where('id', '!=', $service->id),
            'cartCount' => count(CartSession::lines()),
        ]);
    }
}

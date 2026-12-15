<?php

namespace App\Http\Controllers\Admin\Core;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\OrderItem;
use App\Models\Service;
use App\Models\ServiceVariant;
use App\Models\SpeedOption;
use App\Services\ScheduleService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Paket & Durasi: kecepatan (speed options) dan kombinasi layanan × kecepatan. */
class VariantController extends Controller
{
    public function index(Request $r, ScheduleService $schedule)
    {
        $services = Service::with('category')->orderBy('service_category_id')->orderBy('sort_order')->get();
        $selected = $services->firstWhere('id', (int) $r->query('service')) ?? $services->first();
        $speeds = SpeedOption::orderBy('sort_order')->get();
        $variants = $selected ? $selected->variants()->get()->keyBy('speed_option_id') : collect();

        // Batas jam kedatangan paket same-day (hari ini) berdasarkan jam operasional + buffer
        $cutoffs = [];
        foreach ($speeds->where('kind', 'same_day') as $s) {
            $cutoffs[$s->id] = $schedule->latestArrivalSameDay(now(), $s->duration_hours)?->format('H.i');
        }

        return view('admin.variants.index', compact('services', 'selected', 'speeds', 'variants', 'cutoffs'));
    }

    public function storeSpeed(Request $r)
    {
        $d = $r->validate([
            'name' => ['required', 'string', 'max:60'],
            'kind' => ['required', 'in:calendar,same_day'],
            'duration_hours' => ['required', 'integer', 'min:1', 'max:720'],
            'description' => ['nullable', 'string', 'max:120'],
        ]);
        $code = Str::slug($d['name'], '_');
        $base = $code;
        for ($i = 2; SpeedOption::where('code', $code)->exists(); $i++) {
            $code = $base.'_'.$i;
        }
        $sp = SpeedOption::create($d + ['code' => $code, 'sort_order' => SpeedOption::max('sort_order') + 1]);
        ActivityLog::record('speed.created', $sp, 'Kecepatan '.$sp->name.' dibuat');

        return back()->with('success', 'Kecepatan ditambahkan.');
    }

    public function updateSpeed(Request $r, SpeedOption $speed)
    {
        $d = $r->validate([
            'name' => ['required', 'string', 'max:60'],
            'kind' => ['required', 'in:calendar,same_day'],
            'duration_hours' => ['required', 'integer', 'min:1', 'max:720'],
            'description' => ['nullable', 'string', 'max:120'],
        ]);
        $speed->update($d + ['is_active' => $r->boolean('is_active')]);
        ActivityLog::record('speed.updated', $speed, 'Kecepatan '.$speed->name.' diperbarui');

        return back()->with('success', 'Kecepatan diperbarui. Transaksi lama tidak berubah.');
    }

    public function storeVariant(Request $r)
    {
        $d = $r->validate([
            'service_id' => ['required', 'exists:services,id'],
            'speed_option_id' => ['required', 'exists:speed_options,id',
                Rule::unique('service_variants')->where('service_id', $r->input('service_id'))],
            'price' => ['required', 'integer', 'min:0', 'max:100000000'],
        ], ['speed_option_id.unique' => 'Paket ini sudah ada untuk layanan tersebut.']);
        $hasDefault = ServiceVariant::where('service_id', $d['service_id'])->where('is_default', true)->exists();
        $v = ServiceVariant::create($d + ['is_default' => ! $hasDefault, 'is_active' => true]);
        ActivityLog::record('variant.created', $v, 'Paket baru '.$v->service->name.' / '.$v->speed->name.' Rp'.$v->price);

        return redirect()->route('admin.variants.index', ['service' => $d['service_id']])->with('success', 'Paket diaktifkan untuk layanan ini.');
    }

    public function updateVariant(Request $r, ServiceVariant $variant)
    {
        $d = $r->validate([
            'price' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'closed_note' => ['nullable', 'string', 'max:120'],
        ]);
        $attrs = ['is_active' => $r->boolean('is_active'), 'is_closed' => $r->boolean('is_closed'), 'closed_note' => $d['closed_note'] ?? null];
        if (isset($d['price']) && $r->user()->can('pricing.manage')) {
            $attrs['price'] = $d['price'];
        }
        if ($r->boolean('is_default')) {
            ServiceVariant::where('service_id', $variant->service_id)->update(['is_default' => false]);
            $attrs['is_default'] = true;
        }
        $variant->update($attrs);
        ActivityLog::record('variant.updated', $variant, 'Paket '.$variant->service->name.' / '.$variant->speed->name.' diperbarui', $variant->getChanges());

        return back()->with('success', 'Paket diperbarui. Transaksi lama tetap memakai harga snapshot.');
    }

    public function destroyVariant(ServiceVariant $variant)
    {
        if (OrderItem::where('service_variant_id', $variant->id)->exists()) {
            $variant->update(['is_active' => false]);

            return back()->with('success', 'Paket pernah dipesan sehingga hanya dinonaktifkan.');
        }
        $variant->delete();

        return back()->with('success', 'Paket dihapus.');
    }
}

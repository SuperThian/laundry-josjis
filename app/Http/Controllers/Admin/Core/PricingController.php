<?php

namespace App\Http\Controllers\Admin\Core;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Addon;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\ServiceVariant;
use App\Models\SpeedOption;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Harga & Add-on. Perubahan harga master tidak mengubah transaksi lama (snapshot). */
class PricingController extends Controller
{
    public function index()
    {
        return view('admin.pricing.index', [
            'categories' => ServiceCategory::with(['services.variants'])->orderBy('sort_order')->get(),
            'speeds' => SpeedOption::orderBy('sort_order')->get(),
            'addons' => Addon::with('services:id,name')->orderBy('sort_order')->get(),
            'services' => Service::orderBy('service_category_id')->orderBy('sort_order')->get(['id', 'name', 'price_unit', 'service_category_id']),
        ]);
    }

    public function updatePrices(Request $r)
    {
        $r->validate(['prices' => ['required', 'array'], 'prices.*' => ['nullable', 'integer', 'min:0', 'max:100000000']]);
        $changed = 0;
        DB::transaction(function () use ($r, &$changed) {
            foreach ($r->input('prices') as $id => $price) {
                if ($price === null || $price === '') {
                    continue;
                }
                $v = ServiceVariant::find($id);
                if ($v && (int) $v->price !== (int) $price) {
                    ActivityLog::record('price.changed', $v, 'Harga '.$v->service->name.' / '.$v->speed->name.': Rp'.$v->price.' → Rp'.$price);
                    $v->update(['price' => (int) $price]);
                    $changed++;
                }
            }
        });

        return back()->with('success', $changed ? "{$changed} harga diperbarui. Transaksi lama tidak berubah." : 'Tidak ada perubahan harga.');
    }

    private function addonRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:160'],
            'unit' => ['required', 'in:order,kg,pcs'],
            'price' => ['required', 'integer', 'min:0', 'max:10000000'],
            'group' => ['nullable', 'in:scent'],
            'services' => ['nullable', 'array'],
            'services.*' => ['exists:services,id'],
        ];
    }

    public function storeAddon(Request $r)
    {
        $d = $r->validate($this->addonRules());
        $code = Str::slug($d['name']);
        $base = $code;
        for ($i = 2; Addon::where('code', $code)->exists(); $i++) {
            $code = $base.'-'.$i;
        }
        $addon = Addon::create([
            'code' => $code, 'name' => $d['name'], 'description' => $d['description'] ?? null, 'unit' => $d['unit'], 'price' => $d['price'],
            'group' => $d['group'] ?? null, 'is_active' => true, 'sort_order' => Addon::max('sort_order') + 1,
        ]);
        $addon->services()->sync($d['services'] ?? []);
        ActivityLog::record('addon.created', $addon, 'Add-on '.$addon->name.' dibuat');

        return back()->with('success', 'Add-on ditambahkan.');
    }

    public function updateAddon(Request $r, Addon $addon)
    {
        $d = $r->validate($this->addonRules());
        $addon->update([
            'name' => $d['name'], 'description' => $d['description'] ?? null, 'unit' => $d['unit'], 'price' => $d['price'],
            'group' => $d['group'] ?? null, 'is_active' => $r->boolean('is_active'),
        ]);
        $addon->services()->sync($d['services'] ?? []);
        ActivityLog::record('addon.updated', $addon, 'Add-on '.$addon->name.' diperbarui', $addon->getChanges());

        return back()->with('success', 'Add-on diperbarui. Transaksi lama tidak berubah.');
    }

    public function destroyAddon(Addon $addon)
    {
        if (\App\Models\OrderItemAddon::where('addon_id', $addon->id)->exists()) {
            $addon->update(['is_active' => false]);

            return back()->with('success', 'Add-on pernah dipakai sehingga hanya dinonaktifkan.');
        }
        $addon->delete();

        return back()->with('success', 'Add-on dihapus.');
    }
}

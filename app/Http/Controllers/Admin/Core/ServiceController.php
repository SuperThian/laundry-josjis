<?php

namespace App\Http\Controllers\Admin\Core;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Addon;
use App\Models\Service;
use App\Models\ServiceCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ServiceController extends Controller
{
    /** Kode tahap baku; 'qc' dan 'packing' dipakai untuk menurunkan status order. */
    public const STEP_CODES = ['inspect', 'wash', 'special_wash', 'dry', 'iron', 'finish', 'fold', 'qc', 'packing'];

    public function index(Request $r)
    {
        $q = Service::with('category')->withCount('variants');
        if ($s = trim((string) $r->query('q'))) {
            $q->where('name', 'like', "%{$s}%");
        }
        if ($r->filled('category')) {
            $q->where('service_category_id', $r->query('category'));
        }
        if ($r->query('status') === 'active') {
            $q->where('is_active', true);
        } elseif ($r->query('status') === 'inactive') {
            $q->where('is_active', false);
        }
        $services = $q->orderBy('service_category_id')->orderBy('sort_order')->paginate(20)->withQueryString();

        return view('admin.services.index', ['services' => $services, 'categories' => ServiceCategory::orderBy('sort_order')->get()]);
    }

    public function create()
    {
        return view('admin.services.form', $this->formData(new Service(['is_active' => true, 'price_unit' => 'kg', 'rounding_step' => 0, 'sort_order' => Service::max('sort_order') + 1])));
    }

    public function edit(Service $service)
    {
        return view('admin.services.form', $this->formData($service));
    }

    private function formData(Service $service): array
    {
        $service->load('steps', 'addons');

        return [
            'service' => $service,
            'categories' => ServiceCategory::orderBy('sort_order')->get(),
            'addons' => Addon::orderBy('sort_order')->get(),
            'steps' => old('steps', $service->steps->map(fn ($s) => ['code' => $s->code, 'name' => $s->name])->all()),
        ];
    }

    private function rules(): array
    {
        return [
            'service_category_id' => ['required', 'exists:service_categories,id'],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'work_type' => ['nullable', 'string', 'max:60'],
            'price_unit' => ['required', 'in:kg,pcs'],
            'min_qty' => ['nullable', 'numeric', 'min:0', 'max:999'],
            'rounding_step' => ['nullable', 'numeric', 'min:0', 'max:10'],
            'accepts_until' => ['nullable', 'date_format:H:i'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:999'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'steps' => ['nullable', 'array', 'max:12'],
            'steps.*.name' => ['required_with:steps.*.code', 'nullable', 'string', 'max:60'],
            'steps.*.code' => ['nullable', 'string', 'max:30'],
            'addons' => ['nullable', 'array'],
            'addons.*' => ['exists:addons,id'],
        ];
    }

    public function store(Request $r)
    {
        $d = $r->validate($this->rules());
        $service = DB::transaction(function () use ($r, $d) {
            $service = Service::create($this->attributes($r, $d) + ['slug' => $this->slug($d['name'])]);
            $this->syncRelations($service, $r);

            return $service;
        });
        ActivityLog::record('service.created', $service, 'Layanan '.$service->name.' dibuat');

        return redirect()->route('admin.variants.index', ['service' => $service->id])->with('success', 'Layanan dibuat. Atur paket & durasi layanan ini.');
    }

    public function update(Request $r, Service $service)
    {
        $d = $r->validate($this->rules());
        DB::transaction(function () use ($r, $d, $service) {
            $old = $service->image_path;
            $attrs = $this->attributes($r, $d);
            $service->update($attrs);
            if (isset($attrs['image_path']) && $old) {
                Storage::disk('public')->delete($old);
            }
            $this->syncRelations($service, $r);
        });
        ActivityLog::record('service.updated', $service, 'Layanan '.$service->name.' diperbarui');

        return redirect()->route('admin.services.index')->with('success', 'Layanan diperbarui.');
    }

    public function destroy(Service $service)
    {
        // Transaksi lama tetap aman (snapshot). Layanan yang pernah dipakai hanya dinonaktifkan.
        if (\App\Models\OrderItem::where('service_id', $service->id)->exists()) {
            $service->update(['is_active' => false]);

            return back()->with('success', 'Layanan sudah pernah dipesan sehingga hanya dinonaktifkan.');
        }
        ActivityLog::record('service.deleted', $service, 'Layanan '.$service->name.' dihapus');
        if ($service->image_path) {
            Storage::disk('public')->delete($service->image_path);
        }
        $service->delete();

        return back()->with('success', 'Layanan dihapus.');
    }

    private function attributes(Request $r, array $d): array
    {
        $attrs = [
            'service_category_id' => $d['service_category_id'], 'name' => $d['name'], 'description' => $d['description'] ?? null,
            'work_type' => $d['work_type'] ?? null, 'price_unit' => $d['price_unit'],
            'min_qty' => $d['price_unit'] === 'kg' ? ($d['min_qty'] ?? null) : null,
            'rounding_step' => $d['price_unit'] === 'kg' ? ($d['rounding_step'] ?? 0) : 0,
            'accepts_until' => ($d['accepts_until'] ?? null) ? $d['accepts_until'].':00' : null,
            'sort_order' => $d['sort_order'], 'is_active' => $r->boolean('is_active'),
        ];
        if ($r->hasFile('image')) {
            $attrs['image_path'] = $r->file('image')->store('services', 'public');
        }

        return $attrs;
    }

    private function syncRelations(Service $service, Request $r): void
    {
        $service->steps()->delete();
        $i = 0;
        foreach ($r->input('steps', []) as $s) {
            if (trim($s['name'] ?? '') === '') {
                continue;
            }
            $code = $s['code'] ?? '';
            $service->steps()->create([
                'code' => in_array($code, self::STEP_CODES, true) ? $code : (Str::slug($s['name'], '_') ?: 'custom'),
                'name' => $s['name'], 'sort_order' => ++$i,
            ]);
        }
        $service->addons()->sync($r->input('addons', []));
    }

    private function slug(string $name): string
    {
        $base = Str::slug($name);
        $slug = $base;
        for ($i = 2; Service::where('slug', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }
}

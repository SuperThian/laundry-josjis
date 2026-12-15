<?php

namespace App\Http\Controllers\Admin\Core;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\ServiceCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function index()
    {
        return view('admin.categories.index', ['categories' => ServiceCategory::withCount('services')->orderBy('sort_order')->get()]);
    }

    public function create()
    {
        return view('admin.categories.form', ['category' => new ServiceCategory(['is_active' => true, 'sort_order' => ServiceCategory::max('sort_order') + 1])]);
    }

    private function rules(?ServiceCategory $c = null): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('service_categories', 'name')->ignore($c?->id)],
            'description' => ['nullable', 'string', 'max:500'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:999'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function store(Request $r)
    {
        $d = $r->validate($this->rules());
        $d['slug'] = $this->slug($d['name']);
        $d['is_active'] = $r->boolean('is_active');
        $c = ServiceCategory::create($d);
        ActivityLog::record('category.created', $c, 'Kategori '.$c->name.' dibuat');

        return redirect()->route('admin.categories.index')->with('success', 'Kategori ditambahkan.');
    }

    public function edit(ServiceCategory $category)
    {
        return view('admin.categories.form', compact('category'));
    }

    public function update(Request $r, ServiceCategory $category)
    {
        $d = $r->validate($this->rules($category));
        $d['is_active'] = $r->boolean('is_active');
        $category->update($d);
        ActivityLog::record('category.updated', $category, 'Kategori '.$category->name.' diperbarui');

        return redirect()->route('admin.categories.index')->with('success', 'Kategori diperbarui.');
    }

    public function destroy(ServiceCategory $category)
    {
        if ($category->services()->exists()) {
            return back()->with('error', 'Kategori masih memiliki layanan. Nonaktifkan saja bila tidak dipakai.');
        }
        ActivityLog::record('category.deleted', $category, 'Kategori '.$category->name.' dihapus');
        $category->delete();

        return back()->with('success', 'Kategori dihapus.');
    }

    private function slug(string $name): string
    {
        $base = Str::slug($name);
        $slug = $base;
        for ($i = 2; ServiceCategory::where('slug', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }
}

<?php

namespace App\Http\Controllers\Admin\Core;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Setting;
use Illuminate\Http\Request;

class WebsiteSettingsController extends Controller
{
    public function index()
    {
        $faqs = old('faqs', Setting::json('faqs'));

        return view('admin.website.index', ['faqs' => array_values($faqs)]);
    }

    public function update(Request $r)
    {
        $d = $r->validate([
            'business_name' => ['required', 'string', 'max:80'],
            'tagline' => ['required', 'string', 'max:120'],
            'contact_phone' => ['nullable', 'string', 'max:40'],
            'contact_whatsapp' => ['nullable', 'string', 'max:40'],
            'contact_email' => ['nullable', 'email', 'max:150'],
            'contact_address' => ['nullable', 'string', 'max:300'],
            'faqs' => ['nullable', 'array', 'max:30'],
            'faqs.*.q' => ['nullable', 'string', 'max:200'],
            'faqs.*.a' => ['nullable', 'string', 'max:1000'],
        ]);
        foreach (['business_name', 'tagline'] as $k) {
            Setting::put($k, $d[$k]);
        }
        foreach (['contact_phone', 'contact_whatsapp', 'contact_email', 'contact_address'] as $k) {
            Setting::put($k, $d[$k] ?? '', 'website');
        }
        $faqs = collect($d['faqs'] ?? [])->filter(fn ($f) => trim($f['q'] ?? '') !== '' && trim($f['a'] ?? '') !== '')
            ->map(fn ($f) => ['q' => trim($f['q']), 'a' => trim($f['a'])])->values()->all();
        Setting::put('faqs', $faqs, 'website');
        ActivityLog::record('website.settings', null, 'Pengaturan website diperbarui');

        return back()->with('success', 'Pengaturan website disimpan.');
    }
}

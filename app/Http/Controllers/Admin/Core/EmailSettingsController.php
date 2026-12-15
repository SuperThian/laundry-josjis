<?php

namespace App\Http\Controllers\Admin\Core;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\EmailLog;
use App\Models\Setting;
use App\Services\Notifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class EmailSettingsController extends Controller
{
    public function index(Request $r)
    {
        $logs = EmailLog::latest('id')->when($r->query('status'), fn ($q, $s) => $q->where('status', $s))->paginate(15)->withQueryString();
        $smtp = [
            'mailer' => config('mail.default'),
            'host' => config('mail.mailers.smtp.host'),
            'port' => config('mail.mailers.smtp.port'),
            'username' => $this->mask(config('mail.mailers.smtp.username')),
            'password_set' => (bool) config('mail.mailers.smtp.password'),
            'from' => config('mail.from.address'),
            'queue' => config('queue.default'),
        ];

        return view('admin.email.index', [
            'kinds' => Notifier::KINDS, 'smtp' => $smtp, 'logs' => $logs,
            'failed' => EmailLog::where('status', 'failed')->where('created_at', '>=', now()->subDays(7))->count(),
        ]);
    }

    public function update(Request $r)
    {
        $d = $r->validate(['mail_from_name' => ['required', 'string', 'max:80'], 'mail_reply_to' => ['nullable', 'email', 'max:150']]);
        Setting::put('mail_from_name', $d['mail_from_name'], 'mail');
        Setting::put('mail_reply_to', $d['mail_reply_to'] ?? '', 'mail');
        foreach (array_keys(Notifier::KINDS) as $k) {
            Setting::put('mail_'.$k, $r->boolean('mail_'.$k), 'mail');
        }
        ActivityLog::record('email.settings', null, 'Pengaturan email diperbarui');

        return back()->with('success', 'Pengaturan email disimpan.');
    }

    public function test(Request $r)
    {
        $d = $r->validate(['to' => ['required', 'email']]);
        try {
            Mail::raw('Ini email uji dari Laundry Josjis. Jika Anda menerimanya, konfigurasi SMTP sudah benar.', fn ($m) => $m->to($d['to'])->subject('Tes email Laundry Josjis'));
        } catch (\Throwable $e) {
            EmailLog::create(['to' => $d['to'], 'subject' => 'Tes email', 'kind' => 'test', 'status' => 'failed', 'error' => mb_substr($e->getMessage(), 0, 1000)]);

            return back()->with('error', 'Gagal mengirim email uji: '.mb_substr($e->getMessage(), 0, 200));
        }

        return back()->with('success', 'Email uji dikirim ke '.$d['to'].(config('mail.default') === 'log' ? ' (mailer "log": isi email ditulis ke storage/logs, belum terkirim sungguhan).' : '.'));
    }

    private function mask(?string $v): string
    {
        if (! $v) {
            return '—';
        }
        [$u, $dom] = array_pad(explode('@', $v, 2), 2, '');

        return substr($u, 0, 2).str_repeat('•', max(2, strlen($u) - 2)).($dom ? '@'.$dom : '');
    }
}

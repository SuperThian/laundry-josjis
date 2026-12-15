@extends('layouts.admin')
@section('title', 'Pengaturan Email')
@section('content')
<x-ui.page-header title="Pengaturan Email" subtitle="Notifikasi email dikirim lewat queue memakai SMTP Gmail. Kegagalan kirim tidak membatalkan transaksi." />
<div class="grid gap-4 xl:grid-cols-3">
    <form method="POST" action="{{ route('admin.email.update') }}" class="card card-pad space-y-4 xl:col-span-2">
        @csrf @method('PUT')
        <h2 class="section-title">Pengirim & notifikasi</h2>
        <div class="grid gap-4 sm:grid-cols-2">
            <x-form.field label="Nama pengirim" name="mail_from_name" required><input name="mail_from_name" class="input" value="{{ old('mail_from_name', setting('mail_from_name', 'Laundry Josjis')) }}" required></x-form.field>
            <x-form.field label="Reply-to (opsional)" name="mail_reply_to"><input type="email" name="mail_reply_to" class="input" value="{{ old('mail_reply_to', setting('mail_reply_to')) }}"></x-form.field>
        </div>
        <div>
            <p class="label">Kirim email untuk</p>
            <div class="grid gap-2 sm:grid-cols-2">
                @foreach ($kinds as $k => $label)
                    <label class="choice items-center gap-2.5 !p-3 text-sm"><input type="checkbox" name="mail_{{ $k }}" value="1" class="rounded border-line text-primary" @checked(\App\Models\Setting::bool('mail_'.$k, true))>{{ $label }}</label>
                @endforeach
            </div>
            <p class="hint">Email hanya dikirim bila pelanggan mengisi alamat email. Reset password selalu dikirim.</p>
        </div>
        <button class="btn-primary">Simpan</button>
    </form>

    <div class="space-y-4">
        <section class="card card-pad">
            <h2 class="section-title mb-2">Koneksi SMTP</h2>
            <dl class="space-y-1.5 text-sm">
                <div class="flex justify-between"><dt class="text-muted">Mailer</dt><dd class="font-semibold">{{ $smtp['mailer'] }}</dd></div>
                <div class="flex justify-between"><dt class="text-muted">Host : port</dt><dd class="font-semibold">{{ $smtp['host'] }}:{{ $smtp['port'] }}</dd></div>
                <div class="flex justify-between"><dt class="text-muted">Username</dt><dd class="font-semibold">{{ $smtp['username'] }}</dd></div>
                <div class="flex justify-between"><dt class="text-muted">App Password</dt><dd><x-ui.badge :tone="$smtp['password_set'] ? 'green' : 'amber'">{{ $smtp['password_set'] ? 'Terisi' : 'Belum diisi' }}</x-ui.badge></dd></div>
                <div class="flex justify-between"><dt class="text-muted">Queue</dt><dd class="font-semibold">{{ $smtp['queue'] }}</dd></div>
            </dl>
            @if ($smtp['mailer'] !== 'smtp')<p class="mt-3 rounded-lg bg-amber-50 p-2.5 text-xs text-amber-800">Mailer saat ini "{{ $smtp['mailer'] }}": email belum dikirim sungguhan. Atur MAIL_MAILER=smtp, MAIL_HOST=smtp.gmail.com, MAIL_PORT=587, MAIL_USERNAME dan MAIL_PASSWORD (App Password Gmail) di file .env.</p>@endif
            <p class="mt-2 text-[11px] text-muted">Kredensial hanya diatur lewat file .env di server dan tidak disimpan di database.</p>
        </section>
        <form method="POST" action="{{ route('admin.email.test') }}" class="card card-pad space-y-3">
            @csrf
            <h2 class="section-title">Kirim email uji</h2>
            <x-form.field name="to"><input type="email" name="to" class="input" placeholder="alamat@email.com" required></x-form.field>
            <button class="btn-outline w-full"><i data-lucide="mail" class="size-4"></i>Kirim tes</button>
        </form>
    </div>
</div>

<section class="card mt-4 overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line px-5 py-3">
        <h2 class="section-title">Log pengiriman @if ($failed)<span class="ml-2 badge-red">{{ $failed }} gagal (7 hari)</span>@endif</h2>
        <form method="GET"><select name="status" class="input w-auto py-1.5" onchange="this.form.submit()"><option value="">Semua</option><option value="sent" @selected(request('status') === 'sent')>Terkirim</option><option value="failed" @selected(request('status') === 'failed')>Gagal</option></select></form>
    </div>
    <div class="overflow-x-auto">
        <table class="tbl">
            <thead><tr><th>Waktu</th><th>Penerima</th><th>Jenis</th><th>Subjek</th><th>Status</th></tr></thead>
            <tbody>
            @forelse ($logs as $l)
                <tr><td class="whitespace-nowrap text-muted">{{ wib($l->created_at, 'd M, H.i') }}</td><td>{{ $l->to }}</td><td>{{ $kinds[$l->kind] ?? $l->kind }}</td><td class="max-w-xs truncate">{{ $l->subject }}</td>
                    <td><x-ui.badge :tone="$l->status === 'sent' ? 'green' : 'red'">{{ $l->status === 'sent' ? 'Terkirim' : 'Gagal' }}</x-ui.badge>@if ($l->error)<p class="mt-1 max-w-xs text-[11px] text-red-600">{{ \Illuminate\Support\Str::limit($l->error, 140) }}</p>@endif</td></tr>
            @empty
                <tr><td colspan="5"><x-ui.empty icon="mail" title="Belum ada log email" /></td></tr>
            @endforelse
            </tbody>
        </table>
        {{ $logs->links() }}
    </div>
</section>
@endsection

<?php

namespace App\Providers;

use App\Listeners\LogSentEmail;
use App\Models\Order;
use App\Models\User;
use App\Policies\OrderPolicy;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Pagination\Paginator;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(\App\Services\ScheduleService::class);
    }

    public function boot(): void
    {
        // Super Admin memiliki seluruh kemampuan.
        Gate::before(fn (?User $u) => $u && $u->is_active && $u->hasRole('super_admin') ? true : null);
        Gate::policy(Order::class, OrderPolicy::class);
        Event::listen(MessageSent::class, LogSentEmail::class);
        Paginator::defaultView('components.pagination');
        $this->applyMailSettings();
    }

    /** Nama pengirim & reply-to dari Pengaturan Email (kredensial SMTP tetap dari .env). */
    private function applyMailSettings(): void
    {
        try {
            if (! \Illuminate\Support\Facades\Schema::hasTable('settings')) {
                return;
            }
            if ($name = \App\Models\Setting::get('mail_from_name')) {
                config(['mail.from.name' => $name]);
            }
            if ($reply = \App\Models\Setting::get('mail_reply_to')) {
                config(['mail.reply_to' => ['address' => $reply, 'name' => config('mail.from.name')]]);
            }
        } catch (\Throwable) {
            // basis data belum siap (mis. saat migrasi awal)
        }
    }
}

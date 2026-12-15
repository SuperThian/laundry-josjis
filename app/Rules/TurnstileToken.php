<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Http;

/** Validasi token Cloudflare Turnstile di backend. */
class TurnstileToken implements ValidationRule
{
    public static function enabled(): bool
    {
        return (bool) config('services.turnstile.enabled');
    }

    public static function verify(?string $token, ?string $ip = null): bool
    {
        $secret = (string) config('services.turnstile.secret_key');
        if ($token === null || $token === '' || $secret === '') {
            return false;
        }
        try {
            $res = Http::asForm()->timeout(8)->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                'secret' => $secret, 'response' => $token, 'remoteip' => $ip,
            ]);

            return $res->successful() && $res->json('success') === true;
        } catch (\Throwable) {
            return false;
        }
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! static::enabled()) {
            return;
        }
        if (! static::verify(is_string($value) ? $value : null, request()->ip())) {
            $fail('Verifikasi keamanan gagal. Muat ulang halaman dan coba lagi.');
        }
    }

    /** Rule siap pakai untuk field cf-turnstile-response. */
    public static function rules(): array
    {
        return static::enabled() ? ['required', new static] : ['nullable'];
    }
}

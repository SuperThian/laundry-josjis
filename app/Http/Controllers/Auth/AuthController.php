<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\User;
use App\Rules\TurnstileToken;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    private const CAPTCHA_AFTER = 3;

    private function failKey(Request $r): string
    {
        return 'login-fail:'.sha1(Str::lower((string) $r->input('email')).'|'.$r->ip());
    }

    public function showLogin(Request $r)
    {
        $needsCaptcha = RateLimiter::attempts($this->failKey($r)) >= self::CAPTCHA_AFTER;

        return view('auth.login', compact('needsCaptcha'));
    }

    public function login(Request $r)
    {
        $key = $this->failKey($r);
        $needsCaptcha = RateLimiter::attempts($key) >= self::CAPTCHA_AFTER;
        $r->validate([
            'email' => ['required', 'email'], 'password' => ['required', 'string'],
            'cf-turnstile-response' => $needsCaptcha ? TurnstileToken::rules() : ['nullable'],
        ], ['email.required' => 'Email wajib diisi.', 'email.email' => 'Format email tidak valid.', 'password.required' => 'Password wajib diisi.',
            'cf-turnstile-response.required' => 'Selesaikan verifikasi keamanan.']);

        $user = User::where('email', $r->input('email'))->first();
        if ($user && Hash::check($r->input('password'), $user->password) && ! $user->is_active) {
            throw ValidationException::withMessages(['email' => 'Akun Anda dinonaktifkan. Hubungi admin.']);
        }
        if (! Auth::attempt(['email' => $r->input('email'), 'password' => $r->input('password'), 'is_active' => true], $r->boolean('remember'))) {
            RateLimiter::hit($key, 900);
            throw ValidationException::withMessages(['email' => 'Email atau password salah.']);
        }
        RateLimiter::clear($key);
        $r->session()->regenerate();
        $user = $r->user();
        $user->forceFill(['last_login_at' => now()])->save();

        if ($user->isStaff()) {
            return redirect()->intended(Route::has('admin.dashboard') ? route('admin.dashboard') : url('/admin'));
        }

        return redirect()->intended(route('home'));
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $r)
    {
        $d = $r->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s]{8,20}$/'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
            'cf-turnstile-response' => TurnstileToken::rules(),
        ], [
            'name.required' => 'Nama wajib diisi.', 'email.required' => 'Email wajib diisi.', 'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah terdaftar. Silakan masuk.', 'phone.required' => 'Nomor HP wajib diisi.', 'phone.regex' => 'Nomor HP tidak valid.',
            'password.required' => 'Password wajib diisi.', 'password.confirmed' => 'Konfirmasi password tidak cocok.', 'password.min' => 'Password minimal 8 karakter.',
            'cf-turnstile-response.required' => 'Selesaikan verifikasi keamanan.',
        ]);

        // Pesanan tamu sebelumnya TIDAK ditautkan otomatis; gunakan fitur klaim di akun.
        $user = DB::transaction(function () use ($d) {
            $u = User::create(['name' => $d['name'], 'email' => $d['email'], 'phone' => $d['phone'], 'password' => $d['password'], 'is_active' => true]);
            $u->assignRole('customer');
            Customer::create(['user_id' => $u->id, 'name' => $d['name'], 'phone' => $d['phone'], 'email' => $d['email']]);

            return $u;
        });
        Auth::login($user);
        $r->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();

        return redirect()->route('home')->with('success', 'Akun berhasil dibuat. Selamat datang di Laundry Josjis!');
    }

    public function logout(Request $r)
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect()->route('home');
    }

    public function showForgot()
    {
        return view('auth.forgot');
    }

    public function sendReset(Request $r)
    {
        $r->validate([
            'email' => ['required', 'email'], 'cf-turnstile-response' => TurnstileToken::rules(),
        ], ['email.required' => 'Email wajib diisi.', 'email.email' => 'Format email tidak valid.', 'cf-turnstile-response.required' => 'Selesaikan verifikasi keamanan.']);
        Password::sendResetLink($r->only('email'));

        // Respons seragam agar keberadaan email tidak terungkap.
        return back()->with('status', 'Jika email terdaftar, tautan reset password telah dikirim. Periksa kotak masuk Anda.');
    }

    public function showReset(Request $r, string $token)
    {
        return view('auth.reset', ['token' => $token, 'email' => $r->query('email')]);
    }

    public function reset(Request $r)
    {
        $r->validate([
            'token' => ['required'], 'email' => ['required', 'email'], 'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ], ['password.confirmed' => 'Konfirmasi password tidak cocok.', 'password.min' => 'Password minimal 8 karakter.', 'password.required' => 'Password baru wajib diisi.']);

        $status = Password::reset($r->only('email', 'password', 'password_confirmation', 'token'), function (User $user, string $password) {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            event(new PasswordReset($user));
        });
        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => 'Tautan reset tidak valid atau sudah kedaluwarsa. Ajukan ulang.']);
        }

        return redirect()->route('login')->with('success', 'Password berhasil diubah. Silakan masuk.');
    }
}

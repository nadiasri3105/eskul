<?php

namespace App\Livewire\Auth;

use App\Enums\Role;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Validate;
use Livewire\Component;

#[Layout('layouts.guest')]
class Login extends Component
{
    #[Validate('required|email')]
    public string $email = '';

    #[Validate('required|string|min:6')]
    public string $password = '';

    public bool $remember = false;

    public function login(): mixed
    {
        $this->validate();

        $throttleKey = Str::transliterate(Str::lower($this->email).'|'.request()->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'email' => 'Terlalu banyak percobaan login. Coba lagi dalam '.$seconds.' detik.',
            ]);
        }

        if (! Auth::attempt(['email' => $this->email, 'password' => $this->password], $this->remember)) {
            RateLimiter::hit($throttleKey, 60);

            throw ValidationException::withMessages([
                'email' => 'Email atau password salah.',
            ]);
        }

        RateLimiter::clear($throttleKey);

        // regenerate session — guard against test environments without session driver
        try {
            request()->session()->regenerate();
        } catch (\RuntimeException) {
            // No session in CLI/test context — continue.
        }

        $user = Auth::user();

        AuditLogger::log('login', null, 'Login berhasil', $user);

        return match ($user->role) {
            Role::Admin         => redirect()->intended(route('dashboard.admin')),
            Role::Bendahara     => redirect()->intended(route('dashboard.bendahara')),
            Role::Wali          => redirect()->intended(route('wali.dashboard')),
            Role::KepalaSekolah => redirect()->intended(route('dashboard.kepala')),
        };
    }

    public function render()
    {
        return view('livewire.auth.login');
    }
}

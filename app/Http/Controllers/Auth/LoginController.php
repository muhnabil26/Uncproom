<?php

namespace App\Http\Controllers\Auth;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController
{
    private const LOGIN_RATE_LIMIT = 5;

    private const LOGIN_RATE_WINDOW = 60; // seconds

    /** Unique per-test-token for rate limiter key isolation during tests */
    private static string $rateLimiterToken = '';

    public static function setTestToken(string $token): void
    {
        static::$rateLimiterToken = $token;
    }

    public static function getTestToken(): string
    {
        return static::$rateLimiterToken;
    }

    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        // Student login: detected by presence of a non-empty 'nim' field
        if ($request->has('nim') && $request->input('nim') !== '') {
            return $this->handleStudentLogin($request);
        }

        // Staff login
        return $this->handleStaffLogin($request);
    }

    private function handleStudentLogin(Request $request): RedirectResponse
    {
        try {
            $validated = $request->validate([
                'nim' => ['required', 'string', 'regex:/^\d{10}$/', 'max:10'],
                'password' => ['required', 'string', 'min:6'],
            ]);
        } catch (ValidationException $e) {
            throw $e;
        }

        $nim = $validated['nim'];
        $password = $validated['password'];
        $ip = $request->ip() ?? '0.0.0.0';

        // Dual rate limiter keys: combined (NIM+IP) + isolated (NIM only)
        $token = static::getTestToken();
        $keyCombined = 'uncp-login-nim-ip:' . sha1($token . $nim . '|' . $ip);
        $keyIsolated = 'uncp-login-nim:' . sha1($token . $nim);

        // Check both rate limiters
        if (RateLimiter::tooManyAttempts($keyCombined, self::LOGIN_RATE_LIMIT)
            || RateLimiter::tooManyAttempts($keyIsolated, self::LOGIN_RATE_LIMIT)) {
            return back()
                ->withErrors(['nim' => 'Terlalu banyak percobaan login. Silakan coba lagi nanti.'])
                ->onlyInput('nim');
        }

        // Find user by NIM
        $user = User::where('nim', $nim)->first();

        // Pre-auth status checks (before any credential check)
        if (!$user) {
            // Generic error — do not reveal whether NIM exists
            RateLimiter::hit($keyCombined, self::LOGIN_RATE_LIMIT * self::LOGIN_RATE_WINDOW);
            RateLimiter::hit($keyIsolated, self::LOGIN_RATE_LIMIT * self::LOGIN_RATE_WINDOW);

            return back()
                ->withErrors(['nim' => 'Kredensial tidak cocok dengan data kami.'])
                ->onlyInput('nim');
        }

        // Check account active status BEFORE authentication attempt
        if (!$user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->withErrors(['nim' => 'Akun Anda telah dinonaktifkan.']);
        }

        // Check verification status
        if ($user->is_verified === null) {
            return redirect()->route('auth.registration.pending')
                ->with('status', 'pending_approval');
        }

        if ($user->is_verified === false) {
            return redirect()->route('auth.registration.rejected')
                ->with('rejection_reason', $user->rejection_reason ?? 'Pendaftaran Anda tidak disetujui.');
        }

        // Attempt authentication with credentials
        if (!Auth::attempt(['nim' => $nim, 'password' => $password], $request->boolean('remember'))) {
            // Authentication failed — increment counter and rate limits
            $user->increment('failed_login_attempts');
            RateLimiter::hit($keyCombined, self::LOGIN_RATE_LIMIT * self::LOGIN_RATE_WINDOW);
            RateLimiter::hit($keyIsolated, self::LOGIN_RATE_LIMIT * self::LOGIN_RATE_WINDOW);

            return back()
                ->withErrors(['nim' => 'Kredensial tidak cocok dengan data kami.'])
                ->onlyInput('nim');
        }

        // Authentication successful
        $request->session()->regenerate();
        RateLimiter::clear($keyCombined);
        RateLimiter::clear($keyIsolated);

        // Reset failed login attempts on success
        $user->update(['failed_login_attempts' => 0]);

        return redirect()->intended(route('dashboard'));
    }

    private function handleStaffLogin(Request $request): RedirectResponse
    {
        try {
            $credentials = $request->validate([
                'email' => ['required', 'email'],
                'password' => ['required'],
            ]);
        } catch (ValidationException $e) {
            throw $e;
        }

        $ip = $request->ip() ?? '0.0.0.0';
        $identifier = strtolower(trim($request->input('email')));
        $token = static::getTestToken();
        $key = 'uncp-login-email:' . sha1($token . $identifier . '|' . $ip);

        try {
            // Pre-check rate limit
            if (RateLimiter::tooManyAttempts($key, self::LOGIN_RATE_LIMIT)) {
                return back()
                    ->withErrors(['email' => 'Terlalu banyak percobaan login. Silakan coba lagi nanti.'])
                    ->onlyInput('email');
            }

            if (!Auth::attempt($credentials, $request->boolean('remember'))) {
                // Increment counter on failed auth
                RateLimiter::hit($key, self::LOGIN_RATE_LIMIT * self::LOGIN_RATE_WINDOW);

                return back()
                    ->withErrors(['email' => 'Kredensial tidak cocok dengan data kami.'])
                    ->onlyInput('email');
            }

            $request->session()->regenerate();
            RateLimiter::clear($key);

            $user = Auth::user();

            if (!$user->is_active) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')
                    ->withErrors(['email' => 'Akun Anda telah dinonaktifkan.'])
                    ->onlyInput('email');
            }

            return redirect()->intended(route('dashboard'));
        } catch (\Throwable) {
            RateLimiter::hit($key, self::LOGIN_RATE_LIMIT * self::LOGIN_RATE_WINDOW);

            return back()
                ->withErrors(['email' => 'Terjadi kesalahan sistem. Silakan coba lagi.'])
                ->onlyInput('email');
        }
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}

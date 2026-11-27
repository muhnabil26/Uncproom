<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureStudentVerified
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            return $next($request);
        }

        $user = Auth::user();

        // Only apply to students
        if (! $user->isMahasiswa) {
            return $next($request);
        }

        // Check if account is suspended
        if (! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->withErrors(['nim' => 'Akun Anda telah dinonaktifkan.']);
        }

        // Check if not yet verified (pending approval)
        if ($user->is_verified === null) {
            return redirect()->route('auth.registration.pending')
                ->with('status', 'pending_approval');
        }

        // Check if rejected
        if ($user->is_verified === false) {
            return redirect()->route('auth.registration.rejected')
                ->with('rejection_reason', $user->rejection_reason ?? 'Pendaftaran Anda tidak disetujui.');
        }

        // Check if password is set
        if (! $user->has_password) {
            return redirect()->route('login')
                ->withErrors(['nim' => 'Akun Anda belum memiliki password. Silakan hubungi admin.']);
        }

        return $next($request);
    }
}

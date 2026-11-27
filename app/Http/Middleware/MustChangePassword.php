<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class MustChangePassword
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

        // Allow access to change-password routes themselves
        if ($request->route()->named('auth.change-password.*')) {
            return $next($request);
        }

        if ($user->must_change_password) {
            return redirect()->route('auth.change-password.edit')
                ->with('status', 'need_change_password');
        }

        return $next($request);
    }
}

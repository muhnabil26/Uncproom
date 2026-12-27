<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureGlobalAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        if (! Auth::user()->isGlobalAdmin()) {
            abort(403, 'Hanya admin tanpa penugasan lab yang dapat mengakses halaman ini.');
        }

        return $next($request);
    }
}

<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AdminRedirectIfAuthenticated
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$guards): Response
    {
        if (Auth::guard('admin')->check()) {
            if ((int) Auth::guard('admin')->user()->role_id === 1 && Auth::guard('admin')->user()->is_active) {
                return redirect()->route('admin.access-home');
            }
            Auth::guard('admin')->logout();
        }

        return $next($request);
    }
}

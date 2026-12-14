<?php

namespace App\Http\Middleware;

use Illuminate\Auth\Middleware\Authenticate as Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminAuthenticate extends Middleware
{
    protected function redirectTo(Request $request): ?string
    {
        return $request->expectsJson() ? null : route('admin.login');
    }

    protected function authenticate($request, array $guards)
    {
        if (Auth::guard('admin')->check()) {
            $user = Auth::guard('admin')->user();
            abort_unless((int) $user->role_id === 1 && $user->is_active, 403, 'Tài khoản không được phép truy cập quản trị.');
            \App\Services\AdminAccess::authorizeRequest($request, $user);

            return $this->auth->shouldUse('admin');
        }
        $this->unauthenticated($request, ['admin']);
    }
}

<?php

namespace App\Http\Controllers\Admin\Auth;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Hash;
use App\Http\Requests\Auth\LoginUserRequest;

class AuthController extends Controller
{

    public function login()
    {
        return view('auth.login');
    }

    public function authenticate(LoginUserRequest $request)
    {

        $credentials = $request->only(['email', 'password']);

        $remember = $request->boolean('remember');

        if (auth()->guard('admin')->attempt($credentials, $remember)) {

            $account = auth()->guard('admin')->user();

            if ($account->role_id != 1 || !$account->is_active) {
                auth()->guard('admin')->logout();
                toastr()->error('Bạn không có quyền truy cập vào trang quản lý!');
                return back();
            }

            $request->session()->regenerate();
            toastr()->success('Đăng nhập thành công.');

            return redirect()->route('admin.access-home');
        } else {
            toastr()->error('Tài khoản hoặc mật khẩu không chính xác!');
            return back();
        }
    }

    public function logout(Request $request)
    {

        auth()->guard('admin')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        toastr()->success('Đăng xuất thành công.');

        return redirect()->route('admin.login');
    }
}

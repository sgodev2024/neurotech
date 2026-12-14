<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\SgoOrder;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class AccountController extends Controller
{
    private function customer(User $u): array
    {
        abort_unless((int) $u->role_id === 2 && $u->is_active, 403, 'Tài khoản không khả dụng.');

        return ['id' => (string) $u->id, 'name' => $u->name, 'email' => $u->email, 'phone' => $u->phone ?? '', 'company' => '', 'tax' => '', 'approval' => 'none', 'addresses' => []];
    }

    public function session(Request $r)
    {
        $user=Auth::guard('web')->user();
        return response()->json(['data'=>$user && (int)$user->role_id===2 && $user->is_active ? $this->customer($user):null])->header('Cache-Control','private, no-store');
    }

    public function me(Request $r)
    {
        return response()->json(['data' => $this->customer($r->user())]);
    }

    public function login(Request $r)
    {
        $v = $r->validate(['email' => 'required|email', 'password' => 'required|string']);
        abort_unless(Auth::guard('web')->attempt(['email' => mb_strtolower(trim($v['email'])), 'password' => $v['password'], 'role_id' => 2, 'is_active' => 1]), 422, 'Email hoặc mật khẩu không đúng.');
        $r->session()->regenerate();

        return $this->me($r);
    }

    public function register(Request $r)
    {
        $v = $r->validate(['name' => 'required|string|max:120', 'email' => 'required|email|max:255', 'phone' => ['nullable', 'regex:/^[0-9]{5,10}$/D'], 'password' => 'required|string|min:8|max:128']);
        $email = mb_strtolower(trim($v['email']));
        abort_if(User::where('email', $email)->exists(), 422, 'Email đã được sử dụng.');
        $u = new User;
        $u->name = $v['name'];
        $u->email = $email;
        $u->phone = $v['phone'] ?? null;
        $u->password = Hash::make($v['password']);
        $u->role_id = 2;
        $u->is_active = 1;
        $u->save();
        Auth::guard('web')->login($u);
        $r->session()->regenerate();

        return response()->json(['data' => $this->customer($u)], 201);
    }

    public function update(Request $r)
    {
        $this->customer($r->user());
        $v = $r->validate(['name' => 'sometimes|required|string|max:120', 'phone' => ['sometimes', 'required', 'regex:/^[0-9]{5,10}$/D']]);
        $r->user()->update($v);

        return $this->me($r);
    }

    public function logout(Request $r)
    {
        Auth::guard('web')->logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return response()->json(['data' => null]);
    }

    public function forgot(Request $r)
    {
        $v = $r->validate(['email' => 'required|email|max:255']);
        Password::sendResetLink(['email' => mb_strtolower(trim($v['email']))]);

        return response()->json(['data' => ['message' => 'Nếu email tồn tại, hướng dẫn đặt lại mật khẩu sẽ được gửi.']]);
    }

    public function reset(Request $r)
    {
        $v = $r->validate(['email' => 'required|email', 'token' => 'required|string', 'password' => 'required|string|min:8|max:128']);
        $v['password_confirmation'] = $v['password'];
        $status = Password::reset($v, function (User $u, string $password) {
            $u->forceFill(['password' => Hash::make($password), 'remember_token' => Str::random(60)])->save();
            $u->tokens()->delete();
        });
        abort_unless($status === Password::PASSWORD_RESET, 422, 'Liên kết không hợp lệ hoặc đã hết hạn.');

        return response()->json(['data' => ['message' => 'Đã đặt lại mật khẩu.']]);
    }

    public function orders(Request $r)
    {
        $this->customer($r->user());
        $orders = SgoOrder::with('products')->where('user_id', $r->user()->id)->latest()->limit(100)->get();

        return response()->json(['data' => $orders->map(fn ($o) => app(CheckoutController::class)->orderData($o))]);
    }

    public function rfqs(Request $r)
    {
        $this->customer($r->user());

        return response()->json(['data' => DB::table('anvinh_rfqs')->where('user_id', $r->user()->id)->latest()->limit(100)->get()->map(fn ($q) => ['id' => $q->id, 'customerId' => (string) $q->user_id, 'createdAt' => $q->created_at, 'status' => $q->status, 'contact' => json_decode($q->contact, true), 'items' => json_decode($q->items, true), 'notes' => $q->notes, 'quotes' => [], 'owner' => '', 'history' => [], 'mock' => false])]);
    }
}

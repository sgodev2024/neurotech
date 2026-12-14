<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAccessRole;
use App\Models\User;
use App\Services\AdminAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminUserController extends Controller
{
    public function index(Request $r)
    {
        $q = User::with('accessRole')->orderByDesc('id');
        if ($term = trim((string) $r->query('q'))) {
            $q->where(function ($q) use ($term) {
                $q->where('name', 'like', '%'.$term.'%')->orWhere('email', 'like', '%'.$term.'%')->orWhere('phone', 'like', '%'.$term.'%');
            });
        }
        if (in_array($r->query('type'), ['admin', 'customer'], true)) {
            $q->where('role_id', $r->query('type') === 'admin' ? 1 : 2);
        }

        return view('backend.access.users', ['users' => $q->paginate(20)->withQueryString(), 'title' => 'Người dùng']);
    }

    public function create()
    {
        return $this->form(new User);
    }

    public function edit(User $user)
    {
        return $this->form($user);
    }

    private function form($user)
    {
        return view('backend.access.user-form', ['user' => $user, 'roles' => AdminAccessRole::orderBy('name')->get(), 'title' => $user->exists ? 'Sửa người dùng' : 'Thêm người dùng']);
    }

    private function values(Request $r, ?User $user = null): array
    {
        $r->merge(['email' => mb_strtolower(trim((string) $r->input('email')))]);

        return $r->validate(['name' => 'required|string|max:100', 'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user?->id)], 'phone' => ['nullable', 'regex:/^[0-9+(). -]{5,20}$/'], 'password' => [$user ? 'nullable' : 'required', 'string', 'min:10', 'max:128', 'confirmed'], 'account_type' => ['required', Rule::in(['customer', 'staff', 'owner'])], 'access_role_id' => ['nullable', 'required_if:account_type,staff', Rule::exists('admin_access_roles', 'id')], 'is_active' => 'required|boolean']);
    }

    public function store(Request $r)
    {
        $v = $this->values($r);
        DB::transaction(fn () => $this->save($r, new User, $v));

        return redirect()->route('admin.access-users.index')->with('success', 'Đã tạo người dùng.');
    }

    public function update(Request $r, User $user)
    {
        $v = $this->values($r, $user);
        DB::transaction(function () use ($r, $user, $v) {
            $locked = User::where('role_id', 1)->orderBy('id')->lockForUpdate()->get();
            $target = $locked->firstWhere('id', $user->id) ?? User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $this->save($r, $target, $v);
        });

        return redirect()->route('admin.access-users.index')->with('success', 'Đã cập nhật người dùng.');
    }

    private function save(Request $r, User $user, array $v): void
    {
        $actor = $r->user('admin');
        $owner = AdminAccess::isOwner($actor);
        abort_if(($v['account_type'] === 'owner' || ($user->exists && (int) $user->role_id === 1 && $user->access_role_id === null)) && ! $owner, 403);
        // Users who can manage accounts cannot grant themselves or others higher privileges.
        if (! $owner) {
            if ($actor->id === $user->id) {
                throw ValidationException::withMessages(['access' => 'Không thể thay đổi quyền của chính bạn.']);
            }
            $role = isset($v['access_role_id']) ? AdminAccessRole::find($v['access_role_id']) : null;
            foreach ($role?->permissions ?? [] as $p) {
                [$m,$a] = explode('.', $p);
                abort_unless(AdminAccess::allows($actor, $m, $a === 'manage'), 403, 'Không thể cấp quyền cao hơn quyền của bạn.');
            }
        }
        if ($actor->id === $user->id) {
            if (! $v['is_active'] || $v['account_type'] !== 'owner') {
                throw ValidationException::withMessages(['access' => 'Không thể tự khóa hoặc hạ quyền tài khoản đang đăng nhập.']);
            }
        }
        $user->fill(['name' => $v['name'], 'email' => mb_strtolower($v['email']), 'phone' => $v['phone'] ?? null]);
        if (! empty($v['password'])) {
            $user->password = Hash::make($v['password']);
            $user->remember_token = null;
        }
        $user->role_id = $v['account_type'] === 'customer' ? 2 : 1;
        $user->is_active = $v['is_active'];
        $user->access_role_id = $v['account_type'] === 'staff' ? $v['access_role_id'] : null;
        $user->save();
    }

    public function destroy(Request $r, User $user)
    {
        if ($r->user('admin')->id === $user->id) {
            throw ValidationException::withMessages(['access' => 'Không thể xóa tài khoản đang đăng nhập.']);
        }
        DB::transaction(function () use ($r, $user) {
            $admins = User::where('role_id', 1)->orderBy('id')->lockForUpdate()->get();
            $target = $admins->firstWhere('id', $user->id) ?? User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            if ((int) $target->role_id === 1 && $target->access_role_id === null) {
                abort_unless(AdminAccess::isOwner($r->user('admin')), 403);
                if ($admins->whereNull('access_role_id')->where('is_active', true)->count() <= 1 && $target->is_active) {
                    throw ValidationException::withMessages(['access' => 'Phải giữ lại ít nhất một quản trị viên toàn quyền.']);
                }
            }
            if ($target->orders()->exists()) {
                throw ValidationException::withMessages(['access' => 'Người dùng đã có đơn hàng. Hãy khóa tài khoản để giữ lịch sử giao dịch.']);
            }
            $target->tokens()->delete();
            $target->delete();
        });

        return back()->with('success', 'Đã xóa người dùng.');
    }
}

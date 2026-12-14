<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAccessRole;
use App\Services\AdminAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminRoleController extends Controller
{
    public function index()
    {
        return view('backend.access.roles', ['roles' => AdminAccessRole::withCount('users')->orderBy('name')->get(), 'modules' => AdminAccess::MODULES, 'title' => 'Phân quyền']);
    }

    public function create()
    {
        return $this->form(new AdminAccessRole);
    }

    public function edit(AdminAccessRole $role)
    {
        return $this->form($role);
    }

    private function form($role)
    {
        return view('backend.access.role-form', ['role' => $role, 'modules' => AdminAccess::MODULES, 'title' => $role->exists ? 'Sửa nhóm quyền' : 'Thêm nhóm quyền']);
    }

    private function values(Request $r, $role = null): array
    {
        $allowed = [];
        foreach (array_keys(AdminAccess::MODULES) as $m) {
            $allowed[] = $m.'.view';
            $allowed[] = $m.'.manage';
        }
        $values = $r->validate(['name' => ['required', 'string', 'max:100', Rule::unique('admin_access_roles')->ignore($role?->id)], 'description' => 'nullable|string|max:1000', 'permissions' => 'nullable|array', 'permissions.*' => ['string', Rule::in($allowed)]]);
        if (! AdminAccess::isOwner($r->user('admin'))) {
            foreach ($values['permissions'] ?? [] as $permission) {
                [$module,$action] = explode('.', $permission);
                abort_unless(AdminAccess::allows($r->user('admin'), $module, $action === 'manage'), 403, 'Không thể cấp quyền cao hơn quyền của bạn.');
            }
        }

        return $values;
    }

    public function store(Request $r)
    {
        $v = $this->values($r);
        $v['permissions'] = array_values(array_unique($v['permissions'] ?? []));
        AdminAccessRole::create($v);

        return redirect()->route('admin.access-roles.index')->with('success', 'Đã tạo nhóm quyền.');
    }

    public function update(Request $r, AdminAccessRole $role)
    {
        $v = $this->values($r, $role);
        if ($r->user('admin')->access_role_id === $role->id) {
            throw ValidationException::withMessages(['access' => 'Không thể sửa nhóm quyền đang áp dụng cho chính bạn.']);
        }
        $v['permissions'] = array_values(array_unique($v['permissions'] ?? []));
        $role->update($v);

        return redirect()->route('admin.access-roles.index')->with('success', 'Đã cập nhật nhóm quyền.');
    }

    public function destroy(AdminAccessRole $role)
    {
        DB::transaction(function () use ($role) {
            $role = AdminAccessRole::whereKey($role->id)->lockForUpdate()->firstOrFail();
            if ($role->users()->exists()) {
                throw ValidationException::withMessages(['access' => 'Nhóm quyền đang được sử dụng. Hãy chuyển người dùng sang nhóm khác trước.']);
            }$role->delete();
        });

        return back()->with('success','Đã xóa nhóm quyền.');
    }
}

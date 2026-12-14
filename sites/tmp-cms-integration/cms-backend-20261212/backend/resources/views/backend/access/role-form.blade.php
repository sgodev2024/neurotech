@extends('backend.layouts.master')
@section('title',$title)
@section('content')
<h2 class="mb-4">{{ $title }}</h2>@include('backend.access.messages')
<form method="post" action="{{ $role->exists?route('admin.access-roles.update',$role):route('admin.access-roles.store') }}" class="card">@csrf @if($role->exists) @method('PUT') @endif
<div class="card-body"><div class="row g-3 mb-4"><div class="col-md-5"><label for="role-name" class="form-label">Tên nhóm quyền <span class="text-danger">*</span></label><input id="role-name" class="form-control" name="name" required maxlength="100" value="{{ old('name',$role->name) }}"></div><div class="col-md-7"><label for="role-description" class="form-label">Mô tả</label><input id="role-description" class="form-control" name="description" maxlength="1000" value="{{ old('description',$role->description) }}"></div></div>
<p class="text-muted">Quyền thao tác bao gồm xem, thêm, sửa, xóa và các hành động của module. Không chọn quyền nào đồng nghĩa không được truy cập.</p>
<div class="table-responsive"><table class="table"><thead><tr><th>Module</th><th>Chỉ xem</th><th>Thao tác</th></tr></thead><tbody>@foreach($modules as $key=>$label)<tr><th scope="row">{{ $label }}</th>@foreach(['view'=>'Chỉ xem','manage'=>'Thao tác'] as $action=>$text)<td><input type="checkbox" class="form-check-input" name="permissions[]" value="{{ $key.'.'.$action }}" aria-label="{{ $label.' · '.$text }}" @checked(in_array($key.'.'.$action,old('permissions',session()->hasOldInput()?[]:($role->permissions??[]))))></td>@endforeach</tr>@endforeach</tbody></table></div>
</div><div class="card-footer d-flex gap-2"><button class="btn btn-primary">Lưu nhóm quyền</button><a class="btn btn-outline-secondary" href="{{ route('admin.access-roles.index') }}">Quay lại</a></div></form>
@endsection

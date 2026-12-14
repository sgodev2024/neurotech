@extends('backend.layouts.master')
@section('title',$title)
@section('content')
<h2 class="mb-4">{{ $title }}</h2>@include('backend.access.messages')
<form method="post" action="{{ $user->exists?route('admin.access-users.update',$user):route('admin.access-users.store') }}" class="card">@csrf @if($user->exists) @method('PUT') @endif
<div class="card-body"><div class="row g-4"><div class="col-lg-7">
<label class="form-label" for="access-name">Họ tên <span class="text-danger">*</span></label><input id="access-name" name="name" class="form-control mb-3" required maxlength="100" value="{{ old('name',$user->name) }}">
<label class="form-label" for="access-email">Email <span class="text-danger">*</span></label><input id="access-email" name="email" type="email" class="form-control mb-3" required maxlength="255" value="{{ old('email',$user->email) }}">
<label class="form-label" for="access-phone">Điện thoại</label><input id="access-phone" name="phone" class="form-control mb-3" maxlength="20" value="{{ old('phone',$user->phone) }}">
<label class="form-label" for="access-password">{{ $user->exists?'Mật khẩu mới':'Mật khẩu' }} @unless($user->exists)<span class="text-danger">*</span>@endunless</label><input id="access-password" name="password" type="password" autocomplete="new-password" class="form-control" minlength="10" maxlength="128" @required(!$user->exists)><small class="text-muted d-block mb-3">Tối thiểu 10 ký tự. @if($user->exists)Để trống để giữ mật khẩu hiện tại.@endif</small>
<label class="form-label" for="access-confirm">Nhập lại mật khẩu</label><input id="access-confirm" name="password_confirmation" type="password" autocomplete="new-password" class="form-control" maxlength="128">
</div><div class="col-lg-5"><div class="p-4 bg-light rounded"><h4>Quyền truy cập</h4>
@php($type=old('account_type',$user->exists&&((int)$user->role_id===1)?($user->access_role_id?'staff':'owner'):'customer'))
<label class="form-label" for="access-type">Loại tài khoản</label><select id="access-type" name="account_type" class="form-select mb-3"><option value="customer" @selected($type==='customer')>Khách hàng</option><option value="staff" @selected($type==='staff')>Nhân sự quản trị theo nhóm quyền</option>@if(\App\Services\AdminAccess::isOwner(auth('admin')->user()))<option value="owner" @selected($type==='owner')>Quản trị toàn quyền</option>@endif</select>
<label class="form-label" for="access-role">Nhóm quyền dành cho nhân sự quản trị</label><select id="access-role" name="access_role_id" class="form-select mb-3"><option value="">Chọn nhóm quyền</option>@foreach($roles as $role)<option value="{{ $role->id }}" @selected((string)old('access_role_id',$user->access_role_id)===(string)$role->id)>{{ $role->name }}</option>@endforeach</select><p class="text-muted small">Nhóm quyền áp dụng khi chọn loại tài khoản nhân sự quản trị. Khách hàng không truy cập CMS.</p>
<label class="form-label" for="access-active">Trạng thái</label><select id="access-active" name="is_active" class="form-select"><option value="1" @selected((int)old('is_active',$user->is_active??1)===1)>Đang hoạt động</option><option value="0" @selected((int)old('is_active',$user->is_active??1)===0)>Khóa tài khoản</option></select>
</div></div></div></div><div class="card-footer d-flex gap-2"><button class="btn btn-primary">Lưu người dùng</button><a class="btn btn-outline-secondary" href="{{ route('admin.access-users.index') }}">Quay lại</a></div></form>
@endsection

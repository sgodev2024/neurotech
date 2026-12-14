@extends('backend.layouts.master')
@section('title','Bảo trì & Google Bot')
@section('content')
@include('backend.config.partials.tabs')
<h2>Bảo trì & Google Bot</h2>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<form method="post" action="{{ route('admin.config.website-status.update') }}">@csrf
<div class="card"><div class="card-body"><h4>Bảo trì website</h4><input type="hidden" name="maintenance_mode" value="0"><label class="form-check form-switch"><input class="form-check-input" type="checkbox" name="maintenance_mode" value="1" @checked(old('maintenance_mode',$config?->maintenance_mode))><span class="form-check-label">Bật chế độ bảo trì</span></label><p class="text-muted mt-3">Khách truy cập sẽ thấy trang thông báo bảo trì (HTTP 503). Tạm dừng các API bán hàng. Quản trị và trang đăng nhập admin vẫn hoạt động để mở lại website.</p></div></div>
<div class="card"><div class="card-body"><h4>Cho phép Google và công cụ tìm kiếm</h4><input type="hidden" name="search_indexing_enabled" value="0"><label class="form-check form-switch"><input class="form-check-input" type="checkbox" name="search_indexing_enabled" value="1" @checked(old('search_indexing_enabled',$config?->search_indexing_enabled))><span class="form-check-label">Cho phép bot thu thập và lập chỉ mục website</span></label><p class="text-muted mt-3">Tắt: robots.txt yêu cầu không thu thập; trang bán hàng có noindex, nofollow. Bật: cho phép các trang công khai được lập chỉ mục; admin, tài khoản, giỏ hàng, đặt hàng và tìm kiếm vẫn bị loại trừ. Thay đổi này không xóa ngay kết quả đã có trên Google và không bảo đảm thứ hạng.</p><p class="small text-muted">Khi đang bảo trì, website luôn trả 503 và noindex, dù công tắc Google đang bật.</p></div></div>
<button class="btn btn-primary">Lưu cấu hình</button> <a class="btn btn-outline-primary" href="{{ url('/robots.txt') }}" target="_blank" rel="noopener">Xem robots.txt</a>
</form>
@endsection

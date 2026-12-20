@extends('backend.layouts.master')
@section('title','Cấu hình video')
@section('content')
<div class="card"><div class="card-header"><h4>{{ $video?'Chỉnh sửa video':'Thêm video' }}</h4></div><div class="card-body">@if($errors->any())<div class="alert alert-danger">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif<form method="post" enctype="multipart/form-data" action="{{ $video?route('admin.marketing.videos.update',$video->id):route('admin.marketing.videos.store') }}">@csrf
<label>Tiêu đề *</label><input class="form-control mb-3" name="title" required maxlength="200" value="{{ old('title',$video?->title) }}">
<label>Liên kết YouTube *</label><input class="form-control mb-3" name="video_url" type="url" required value="{{ old('video_url',$video?->video_url) }}" placeholder="https://www.youtube.com/watch?v=...">
<label>Ảnh đại diện (JPG, PNG, WebP; tối đa 2MB)</label><input class="form-control mb-2" name="image" type="file" accept="image/jpeg,image/png,image/webp"><p>Để trống để dùng ảnh YouTube tự động hoặc giữ ảnh hiện tại.</p>
<label>Mô tả</label><textarea class="form-control mb-3" name="summary" maxlength="2000" rows="3">{{ old('summary',$video?->summary) }}</textarea>
<label>Trạng thái</label><select class="form-select mb-4" name="status"><option value="draft" @selected(old('status',$video?->status)==='draft')>Bản nháp</option><option value="published" @selected(old('status',$video?->status)==='published')>Xuất bản</option></select><button class="btn btn-primary">Lưu video</button> <a class="btn btn-light" href="{{ route('admin.marketing.videos.index') }}">Quay lại</a></form></div></div>
@endsection

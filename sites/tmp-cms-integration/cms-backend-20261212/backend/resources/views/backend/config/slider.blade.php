@extends('backend.layouts.master')
@section('title', 'Cấu hình trình chiếu')

@section('content')
    @include('backend.config.partials.tabs')
    <h4>Slider chính trang chủ</h4>
    <div class="card">


        <div class="card-body">
            <form action="{{ route('admin.config.handle-submit-slider') }}" method="post" id="handleSubmit"
                enctype="multipart/form-data">
                @csrf
                <div class="form-group">
                    <div class="input-images pb-3"></div>
                </div>

                <div class="form-group">
                    <button type="submit" class="btn btn-primary btn-sm">Lưu</button>
                </div>
            </form>
        </div>
    </div>
<div class="card mt-4"><div class="card-header"><h4>Danh mục sức khỏe</h4><p>Quản lý banner, liên kết danh mục và thứ tự hiển thị. Ảnh JPG/PNG/WebP tối đa 2MB.</p></div><div class="card-body">
@if($errors->any())<div class="alert alert-danger">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
@foreach($healthBanners->push(null) as $banner)
<div class="border rounded p-3 mb-3"><h5>{{ $banner?'Chỉnh sửa banner':'Thêm banner danh mục sức khỏe' }}</h5>
<form method="post" enctype="multipart/form-data" action="{{ route('admin.config.health-banners.save') }}">@csrf
@if($banner)<input type="hidden" name="id" value="{{ $banner->id }}"><img src="{{ $banner->image }}" alt="" style="max-width:450px;width:100%;height:auto" class="mb-3">@endif
<div class="row"><div class="col-md-4"><label>Tên danh mục</label><input class="form-control mb-3" name="title" required maxlength="150" value="{{ $banner?->title }}"></div><div class="col-md-4"><label>Đường dẫn danh mục</label><input class="form-control mb-3" name="link" required value="{{ $banner?->body }}" placeholder="/danh-muc/tieu-hoa/"></div><div class="col-md-2"><label>Thứ tự</label><input class="form-control mb-3" type="number" name="position" min="0" max="999" value="{{ $banner?->category_index??0 }}" required></div><div class="col-md-2"><label>Trạng thái</label><select name="status" class="form-select mb-3"><option value="published" @selected($banner?->status==='published')>Hiển thị</option><option value="draft" @selected($banner?->status==='draft')>Ẩn</option></select></div></div>
<label>Ảnh banner</label><input type="file" name="image" class="form-control mb-3" accept="image/jpeg,image/png,image/webp" @required(!$banner)><button class="btn btn-primary">Lưu banner</button></form>
@if($banner)<form method="post" action="{{ route('admin.config.health-banners.delete',$banner->id) }}" class="mt-2" onsubmit="return confirm('Xóa banner này?')">@csrf @method('DELETE')<button class="btn btn-outline-danger btn-sm">Xóa banner</button></form>@endif</div>
@endforeach</div></div>
@endsection

@push('scripts')
    <script src="{{ asset('backend/assets/js/image-uploader.min.js') }}"></script>
    <script>
        const preloaded = @json($images);


        $('.input-images').imageUploader({
            preloaded: preloaded,
            imagesInputName: 'images',
            preloadedInputName: 'old',
            extensions: ['.jpg', '.jpeg', '.png', '.webp'],
            mimes: ['image/jpeg', 'image/png', 'image/webp'],
            maxSize: 2 * 1024 * 1024,
            maxFiles: 15,
        });
    </script>
@endpush

@push('styles')
    <link rel="stylesheet" href="{{ asset('backend/assets/css/image-uploader.min.css') }}">
@endpush

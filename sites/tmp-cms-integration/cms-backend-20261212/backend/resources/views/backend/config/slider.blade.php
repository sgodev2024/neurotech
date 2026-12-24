@extends('backend.layouts.master')
@section('title', 'Cấu hình trình chiếu')

@section('content')
    @include('backend.config.partials.tabs')
    @php
        $sections = ['main'=>'Slider chính', 'health'=>'Danh mục sức khỏe', 'partner'=>'Đối tác'];
        $active = request('section', 'main');
        if (!is_string($active) || !array_key_exists($active, $sections)) $active = 'main';
    @endphp
    <div class="slider-settings">
        <header class="slider-heading"><h3>Cấu hình slider</h3><p>Quản lý ảnh trình chiếu và logo trên trang chủ.</p></header>
        <nav class="slider-navigation" aria-label="Khu vực cấu hình slider">
            @foreach($sections as $key => $name)
                <a href="{{ route('admin.config.config-slider', ['section'=>$key]) }}" @if($key===$active) aria-current="page" @endif>{{ $name }}</a>
            @endforeach
        </nav>
        @if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
        @if($active === 'main')
    <div class="card">


        <div class="card-body">
            <form action="{{ route('admin.config.handle-submit-slider') }}" method="post" id="handleSubmit"
                enctype="multipart/form-data">
                @csrf
                <div class="form-group">
                    <div class="input-images pb-3"></div>
                </div>

                <div class="form-group">
                    <button type="submit" class="btn btn-primary btn-sm">Lưu slider chính</button>
                </div>
            </form>
        </div>
    </div>
        @else
            @php
                $topic = $active;
                $label = $sections[$topic];
                $routePrefix = 'admin.config.'.($topic === 'partner' ? 'partner-banners' : 'health-banners');
            @endphp
<div class="card slider-panel"><div class="card-header"><h4>{{ $label }}</h4><p>Quản lý ảnh, liên kết và thứ tự hiển thị. Ảnh JPG/PNG/WebP tối đa 2MB.</p></div><div class="card-body">
@if($errors->any())<div class="alert alert-danger">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
@foreach($healthBanners->get($topic, collect())->concat([null]) as $banner)
<div class="border rounded p-3 mb-3"><h5>{{ $banner?$banner->title:'Thêm mục mới' }}</h5>
<form method="post" enctype="multipart/form-data" action="{{ route($routePrefix.'.save') }}">@csrf
@if($banner)<input type="hidden" name="id" value="{{ $banner->id }}"><img src="{{ $banner->image }}" alt="" class="slider-preview mb-3">@endif
<div class="row"><div class="col-md-4"><label>Tên hiển thị</label><input class="form-control mb-3" name="title" required maxlength="150" value="{{ $banner?->title }}"></div><div class="col-md-4"><label>Liên kết đích</label><input class="form-control mb-3" name="link" required value="{{ $banner?->body }}" placeholder="/danh-muc/tieu-hoa/ hoặc https://..."></div><div class="col-md-2"><label>Thứ tự</label><input class="form-control mb-3" type="number" name="position" min="0" max="999" value="{{ $banner?->category_index??0 }}" required></div><div class="col-md-2"><label>Trạng thái</label><select name="status" class="form-select mb-3"><option value="published" @selected($banner?->status==='published')>Hiển thị</option><option value="draft" @selected($banner?->status==='draft')>Ẩn</option></select></div></div>
<label>{{ $topic==='partner' ? 'Logo đối tác' : 'Ảnh banner' }}</label><input type="file" name="image" class="form-control mb-3" accept="image/jpeg,image/png,image/webp" @required(!$banner)><button class="btn btn-primary">Lưu thay đổi</button></form>
@if($banner)<form method="post" action="{{ route($routePrefix.'.delete',$banner->id) }}" class="mt-2" onsubmit="return confirm('Xóa mục này?')">@csrf @method('DELETE')<button class="btn btn-outline-danger btn-sm">Xóa mục</button></form>@endif</div>
@endforeach</div></div>
        @endif
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('backend/assets/js/image-uploader.min.js') }}"></script>
    <script>
        const preloaded = @json($images);


        if (document.querySelector('.input-images')) $('.input-images').imageUploader({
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
    <style>
        .slider-settings{max-width:1200px;margin:20px auto}
        .slider-heading{padding:24px 28px;background:#102d43;color:#fff;border-radius:14px}
        .slider-heading h3{color:inherit;margin:0 0 8px}
        .slider-heading p{margin:0;color:#dce7ef}
        .slider-navigation{display:flex;flex-wrap:wrap;gap:8px;margin:18px 0}
        .slider-navigation a{padding:10px 16px;border:1px solid #dbe5ed;border-radius:8px;background:#fff;color:#17394f;font-weight:600}
        .slider-navigation a[aria-current]{background:#17394f;border-color:#17394f;color:#fff}
        .slider-panel{border:1px solid #dbe5ed;border-radius:14px}
        .slider-panel .card-header p{margin:0;color:#53677a}
        .slider-preview{display:block;width:min(100%,420px);height:120px;object-fit:contain;object-position:left;background:#f4f7fa;border-radius:8px;padding:8px}
    </style>
    <link rel="stylesheet" href="{{ asset('backend/assets/css/image-uploader.min.css') }}">
@endpush

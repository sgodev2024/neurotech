@extends('backend.layouts.master')

@section('title', 'Chỉnh sửa trang')

@section('content')
<div class="alert alert-info">Các trang ở footer được quản lý tại đây. <a href="{{ route('admin.page.index') }}">Mở danh sách trang</a> và sửa trang có sẵn để giữ đúng liên kết. Nội dung và trạng thái Hiển thị / Ẩn sẽ được đồng bộ ra frontend.</div>

<div class="page-header">
    <h3 class="fw-bold mb-3">Chỉnh sửa trang</h3>
</div>

<form action="{{ route('admin.page.update', $page) }}" method="POST">
    @csrf
    @method('PUT')

    <div class="row">

        <div class="col-lg-9">

            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">Thông tin trang</h4>
                </div>

                <div class="card-body">

                    {{-- Tiêu đề --}}
                    <div class="mb-3">
                        <label class="form-label">
                            Tiêu đề <span class="text-danger">*</span>
                        </label>

                        <input
                            type="text"
                            name="title"
                            id="title"
                            class="form-control @error('title') is-invalid @enderror"
                            value="{{ old('title', $page->title) }}"
                            placeholder="Nhập tiêu đề">

                        @error('title')
                            <div class="invalid-feedback">
                                {{ $message }}
                            </div>
                        @enderror
                    </div>

                    {{-- Slug --}}
                    <div class="mb-3">
                        <label class="form-label">
                            Slug <span class="text-danger">*</span>
                        </label>

                        <input
                            type="text"
                            name="slug"
                            id="slug"
                            class="form-control @error('slug') is-invalid @enderror"
                            value="{{ old('slug', $page->slug) }}"
                            placeholder="vi-du-trang-gioi-thieu">

                        @error('slug')
                            <div class="invalid-feedback">
                                {{ $message }}
                            </div>
                        @enderror
                    </div>

                    {{-- Nội dung --}}
                    <div class="mb-3">
                        <label class="form-label">
                            Nội dung
                        </label>

                        <textarea
                            name="content"
                            id="content"
                            rows="15"
                            class="form-control @error('content') is-invalid @enderror">{{ old('content', $page->content) }}</textarea>

                        @error('content')
                            <div class="invalid-feedback">
                                {{ $message }}
                            </div>
                        @enderror
                    </div>

                </div>

            </div>

        </div>

        <div class="col-lg-3">

            <div class="card">

                <div class="card-header">
                    <h4 class="card-title">
                        Trạng thái
                    </h4>
                </div>

                <div class="card-body">

                    <div class="form-check mb-2">
                        <input
                            class="form-check-input"
                            type="radio"
                            name="status"
                            id="status1"
                            value="1"
                            {{ old('status', $page->status) == 1 ? 'checked' : '' }}>

                        <label class="form-check-label" for="status1">
                            Hiển thị
                        </label>
                    </div>

                    <div class="form-check">
                        <input
                            class="form-check-input"
                            type="radio"
                            name="status"
                            id="status0"
                            value="0"
                            {{ old('status', $page->status) == 0 ? 'checked' : '' }}>

                        <label class="form-check-label" for="status0">
                            Ẩn
                        </label>
                    </div>

                </div>

            </div>

            <button class="btn btn-success w-100">
                <i class="fas fa-save"></i>
                Cập nhật trang
            </button>

        </div>

    </div>

</form>

@endsection

@push('scripts')

<script>
const BASE_URL = "{{ url('/') }}";
</script>

<script src="{{ asset('ckeditor/ckeditor.js') }}"></script>

<script>

CKEDITOR.replace('content', {
    height: 500
});

document.addEventListener("DOMContentLoaded", function () {

    const title = document.getElementById("title");
    const slug = document.getElementById("slug");

    // Nếu slug khác slug sinh từ title thì coi như người dùng đã sửa
    let manualEdit = slug.value !== createSlug(title.value);

    slug.addEventListener("input", function () {
        manualEdit = true;
    });

    title.addEventListener("input", function () {

        if (manualEdit) return;

        slug.value = createSlug(title.value);

    });

    function createSlug(str) {

        str = str.toLowerCase();

        str = str.normalize("NFD")
                 .replace(/[\u0300-\u036f]/g, "");

        str = str.replace(/đ/g, "d");

        str = str.replace(/[^a-z0-9\s-]/g, "");

        str = str.replace(/\s+/g, "-");

        str = str.replace(/-+/g, "-");

        str = str.replace(/^-|-$/g, "");

        return str;
    }

});

</script>
<script>
document.addEventListener("DOMContentLoaded", function () {
    if (window.DataTable) {
        const table = document.querySelector('#myTable');
        if (table) {
            new DataTable(table);
        }
    }
});
</script>
@endpush
@extends('backend.layouts.master')

@section('title', 'Cập nhật sản phẩm')

@section('content')
    @if ($errors->any())
        <div class="alert alert-danger">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif


    <div class="card">
        <div class="card-header  d-flex justify-content-between align-items-center">
            <h3 class="card-title m-0">Cập nhật sản phẩm <code>{{ $product->name }}</code></h3>
            <div class="card-tools">
                <a href="{{ route('admin.product.index') }}" class="btn btn-primary">Danh sách sản phẩm</a>
            </div>
        </div>
    </div>

    @if(session('publication_success'))<div class="alert alert-success">{{ session('publication_success') }}</div>@endif
    <div class="card"><div class="card-body d-flex gap-3 flex-wrap align-items-center"><div class="flex-grow-1"><b>{{ $product->published ? 'Đã xuất bản trên website' : 'Chưa xuất bản trên website' }}</b><p class="small text-muted mb-0">{{ $product->published ? 'Khách hàng có thể mở trang bán hàng.' : 'Sản phẩm đã có trong quản trị nhưng URL công khai chưa hoạt động. Lưu các chỉnh sửa, kiểm tra bản xem trước rồi xuất bản.' }}</p></div><a class="btn btn-outline-primary" target="_blank" rel="noopener" href="{{ route('admin.product.preview',$product) }}">Xem trước sản phẩm</a><form action="{{ route('admin.product.publication',$product) }}" method="post">@csrf<input type="hidden" name="published" value="{{ $product->published ? 0 : 1 }}"><button class="btn {{ $product->published ? 'btn-outline-secondary' : 'btn-success' }}">{{ $product->published ? 'Ẩn khỏi website' : 'Xuất bản sản phẩm' }}</button></form></div></div>

    <form action="{{ route('admin.product.update', $product->id) }}" method="POST" enctype="multipart/form-data">
        @csrf

        <ul class="nav nav-tabs" id="productTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="info-tab" data-bs-toggle="tab" data-bs-target="#info" type="button"
                    role="tab" aria-controls="info" aria-selected="true">
                    Thông tin sản phẩm
                </button>
            </li>

            <li class="nav-item" role="presentation">
                <button class="nav-link" id="parameters-tab" data-bs-toggle="tab" data-bs-target="#parameters"
                    type="button" role="tab" aria-controls="parameters" aria-selected="false">
                    Thông số kỹ thuật
                </button>
            </li>

        </ul>

        <div class="row">
            <div class="col-lg-9">
                <div class="tab-content" id="productTabsContent">
                    <div class="tab-pane fade show active" id="info" role="tabpanel" aria-labelledby="info-tab">
                        <div class="card">
                            <div class="card-body">
                                <div class="row">
                                    <!-- Cột bên trái -->
                                    <div class="col-lg-6 add_product mb-3">
                                        <!-- Tên sản phẩm -->
                                        <label for="name" class="form-label">Tên sản phẩm</label>
                                        <input type="text" class="form-control" name="name" id="name"
                                            placeholder="Nhập tên sản phẩm" value="{{ old('name', $product->name) }}">
@if($product->published)
                                        <a target="_blank"
                                            href="{{ env('APP_URL') }}{{ $product->category ? '/' . $product->category->slug : '' }}/{{ $product->slug }}"
                                            id="slug-link">{{ env('APP_URL') }}{{ $product->category ? '/' . $product->category->slug : '' }}/{{ $product->slug }}</a>
@else
<span class="d-block small text-muted mt-2">URL sau khi xuất bản: {{ env('APP_URL') }}{{ $product->category ? '/' . $product->category->slug : '' }}/{{ $product->slug }}</span>
@endif
                                    </div>

                                    <div class="col-lg-3 mb-3">
                                        <label for="quantity" class="form-label">Số lượng</label>
                                        <input type="number" class="form-control" name="quantity" id="quantity"
                                            placeholder="Nhập giá sản phẩm"
                                            value="{{ old('quantity', $product->quantity) }}">
                                    </div>

                                    <div class="col-lg-3 mb-3">
                                        <label for="import_price" class="form-label">Giá nhập</label>
                                        <input type="text" class="form-control" id="fake_import_price"
                                            placeholder="Nhập giá nhập sản phẩm"
                                            value="{{ old('import_price', number_format($product->import_price, 0, ',', '')) }}">

                                        <input type="hidden" name="import_price"
                                            value="{{ old('import_price', number_format($product->import_price, 0, ',', '')) }}">
                                    </div>

                                    <div class="col-lg-3 mb-3">
                                        <label for="unit" class="form-label">Quy cách sản phẩm</label>
                                        <input type="text" name="unit" id="unit" class="form-control @error('unit') is-invalid @enderror"
                                            required maxlength="30" placeholder="Ví dụ: Lọ 30 viên, Hộp 60 viên" value="{{ old('unit', $product->unit) }}">
                                        @error('unit')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>

                                    <div class="col-lg-3 mb-3">
                                        <label for="module" class="form-label">Module</label>
                                        <input type="text" class="form-control" name="module" id="module"
                                            placeholder="Nhập module" value="{{ old('module', $product->module) }}">
                                    </div>

                                    <div class="col-lg-3 mb-3">
                                        <label for="price" class="form-label">Giá bán niêm yết</label>
                                        <input type="text" class="form-control" id="fake_price"
                                            placeholder="Nhập giá bán niêm yết"
                                            value="{{ old('price', number_format($product->price, 0, ',', '')) }}">
                                        <input type="hidden" name="price"
                                            value="{{ old('price', number_format($product->price, 0, ',', '')) }}">
                                    </div>

                                    <div class="col-lg-3">
                                        <label for="discount-type" class="form-label">Chọn loại giảm giá:</label>
                                        <select id="discount-type" class="form-select" name="discount_type">
                                            <option value="amount" @selected(old('discount_type', $product->discount_type) == 'amount')>Giá khuyến mãi cố định</option>
                                            <option value="percentage" @selected(old('discount_type', $product->discount_type) == 'percentage')>Giảm theo %
                                            </option>
                                        </select>
                                    </div>

                                    <div class="col-lg-3 mb-3">
                                        @php
                                            $initDiscType = old('discount_type', $product->discount_type);
                                            $initDiscVal = old('discount_value', $product->discount_value);
                                            $formattedDiscVal = '';
                                            if ($initDiscVal !== null && (float)$initDiscVal > 0) {
                                                $formattedDiscVal = ($initDiscType == 'percentage' && (float)$initDiscVal == (int)$initDiscVal)
                                                    ? (int)$initDiscVal
                                                    : number_format((float)$initDiscVal, 0, ',', '');
                                            }
                                        @endphp
                                        <label for="fake_discount_value" class="form-label" id="discount-value-label">
                                            {{ $initDiscType == 'percentage' ? 'Phần trăm giảm (%) :' : 'Giá bán khuyến mãi:' }}
                                        </label>
                                        <input value="{{ $formattedDiscVal }}"
                                            type="text" id="fake_discount_value" class="form-control @error('discount_value') is-invalid @enderror"
                                            placeholder="{{ $initDiscType == 'percentage' ? 'Nhập 1 - 100 (ví dụ: 25)' : 'Nhập giá bán khuyến mãi' }}">

                                        <input value="{{ $formattedDiscVal }}"
                                            type="hidden" name="discount_value">
                                        @error('discount_value')
                                            <div class="text-danger small mt-1">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <div class="col-lg-4">
                                        <label for="start-date" class="form-label">Ngày bắt đầu:</label>
                                        <input type="datetime-local" id="start-date"
                                            value="{{ $product->discount_start_date }}" class="form-control"
                                            name="discount_start_date">
                                    </div>

                                    <div class="col-lg-4">
                                        <label for="end-date" class="form-label">Ngày kết thúc:</label>
                                        <input type="datetime-local" value="{{ $product->discount_end_date }}"
                                            id="end-date" class="form-control" name="discount_end_date">
                                    </div>

                                    <div class="col-lg-4 mb-3">
                                        <label for="mySelectBrand" class="form-label">Thương hiệu</label>
                                        <select id="mySelectBrand" class="form-select" style="width: 100%;"
                                            name="brand_id">
                                            <option value="" @selected(!old('brand_id', $product->brand_id))>
                                                Chọn thương hiệu</option>
                                            @foreach ($brands as $id => $brand)
                                                <option value="{{ $id }}" @selected($id == old('brand_id', $product->brand_id))>
                                                    {{ $brand }}</option>
                                            @endforeach
                                        </select>
                                        <small class="text-muted">Chọn thương hiệu để có thể gán sản phẩm vào ưu đãi thương hiệu.</small>
                                        @error('brand_id')<div class="text-danger small">{{ $message }}</div>@enderror
                                    </div>

                                    <div class="col-lg-12">
                                        <label for="">Thuộc tính</label>
                                        @php
                                            $selectedAttributes = collect($attributes)
                                                ->pluck('attribute_id')
                                                ->toArray();
                                        @endphp

                                        <select name="attribute_id[]" id="mySelect" multiple="multiple"
                                            class="form-select" style="width: 100%">
                                            @foreach ($selectedAttributes as $id)
                                                @if (isset($allAttributes[$id]))
                                                    <option value="{{ $id }}" selected>
                                                        {{ $allAttributes[$id] }}</option>
                                                @endif
                                            @endforeach
                                            @foreach ($allAttributes as $id => $name)
                                                @if (!in_array($id, $selectedAttributes))
                                                    <option value="{{ $id }}">{{ $name }}</option>
                                                @endif
                                            @endforeach
                                        </select>

                                        <div id="additional-selects" class="mt-3 row">
                                            @foreach ($attributes as $attribute)
                                                <div class="col-lg-4 mb-3"
                                                    id="select-wrapper-{{ $attribute['attribute_id'] }}">
                                                    <label
                                                        for="value-{{ $attribute['attribute_id'] }}">{{ $attribute['attribute_name'] }}</label>
                                                    <select name="attribute_value_id[{{ $attribute['attribute_id'] }}]"
                                                        id="value-{{ $attribute['attribute_id'] }}" class="form-control">
                                                        <option value="">Chọn giá trị</option>
                                                        @foreach ($allAttributeValues[$attribute['attribute_id']] ?? [] as $id => $value)
                                                            <option value="{{ $id }}"
                                                                @if ($id == $attribute['attribute_value_id']) selected @endif>
                                                                {{ $value }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>

                                    <div class="col-lg-12">
                                        <label for="description" class="form-label">Mô tả chi tiết</label>
                                        <code data-bs-toggle="modal" data-bs-target="#gemniAi">Chat bot AI</code>
                                        <textarea id="description" class="form-control" name="description" rows="10">{!! old('description', $product->description) !!}</textarea>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h4 class="card-title">Tối ưu hóa công cụ tìm kiếm</h4>
                                <p id="toggle-seo-fields" class="text-primary mb-0">Ẩn/Hiện SEO Fields</p>
                            </div>

                            <div class="card-body">
                                <div class="seo-preview">
                                    {{-- <p class="default-seo-description"
                                        style="{{ old('title_seo') ? 'display: none;' : '' }}">
                                        Thiết lập tiêu đề và mô tả meta để trang web của bạn dễ dàng được phát hiện trên
                                        các công cụ tìm kiếm như Google
                                    </p> --}}
                                    <div class="existed-seo-meta"
                                        style="{{ old('title_seo') ? 'display: block;' : '' }}">

                                        <h4 class="page-title-seo text-truncate">
                                            {{ $product->name }}
                                        </h4>

                                        <div class="page-url-seo">
                                            <p>
                                                {{ config('app.url') . '/' . $product->category->slug . '/' . $product->slug }}
                                            </p>
                                        </div>

                                        <div>
                                            <span style="color: #70757a;">{{ $product->created_at->format('M d, Y') }}
                                                - </span>
                                            <span class="page-description-seo">
                                                {{ Str::words($product->description_seo, 20, '...') }}
                                            </span>
                                        </div>
                                    </div>
                                </div>

                                <hr class="my-4">
                                <div class="seo-edit-section">
                                    <div class="row">
                                        <div class="mb-3 position-relative col-lg-12">
                                            <label for="title_seo" class="form-label">Tiêu đề SEO</label>
                                            <input type="text" placeholder="Tiêu đề SEO" class="form-control"
                                                name="title_seo" id="title_seo"
                                                value="{{ old('title_seo', $product->title_seo) }}">
                                        </div>
                                        <div class="mb-3 position-relative col-lg-12">
                                            <label for="description_seo" class="form-label">Mô tả SEO</label>
                                            <textarea placeholder="Mô tả SEO" class="form-control" name="description_seo" id="description_seo" rows="3">{{ old('description_seo', $product->description_seo) }}</textarea>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>


                    <div class="tab-pane fade" id="parameters" role="tabpanel" aria-labelledby="parameters-tab">
                        <div class="card">
                            <div class="form-group">
                                <textarea id="description_short" class="form-control" name="description_short" rows="10">{!! $product->description_short !!}</textarea>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-3">

                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Danh mục</h3>
                    </div>

                    <div class="form-group">
                        <select class="form-select" name="category_id" id="category_id">
                            <option value="">--- Chọn danh mục ---</option>
                            @if ($categories->isNotEmpty())
                                @foreach ($categories as $category)
                                    <option @selected($category->id == old('category_id', $product->category_id ?? '')) value="{{ $category->id }}">
                                        {{ $category->name }}</option>
                                    @if ($category->childrens->isNotEmpty())
                                        @foreach ($category->childrens as $children)
                                            <option @selected($children->id == old('category_id', $product->category_id ?? '')) value="{{ $children->id }}">-
                                                {{ $children->name }}</option>
                                            @if ($children->childrens->isNotEmpty())
                                                @foreach ($children->childrens as $item)
                                                    <option @selected($item->id == old('category_id', $product->category_id ?? '')) value="{{ $item->id }}">
                                                        -- {{ $item->name }}
                                                    </option>
                                                @endforeach
                                            @endif
                                        @endforeach
                                    @endif
                                @endforeach
                            @endif
                        </select>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Khuyến mãi</h3>
                    </div>
                    <div class="form-group mb-3">
                        <select class="form-select" name="promotions_id" id="promotions_id">
                            <option value="">Chọn chương trình</option>
                            @foreach ($promotions as $id => $name)
                                <option value="{{ $id }}" @selected($id == old('promotions_id', $product->promotions_id))>
                                    {{ $name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Chương trình ưu đãi (Sự kiện)</h3>
                    </div>
                    <div class="card-body">
                        <input type="hidden" name="has_promotion_programs" value="1">
                        @if (isset($promotionPrograms) && $promotionPrograms->isNotEmpty())
                            <div class="form-group p-0">
                                @foreach ($promotionPrograms as $program)
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="promotion_program_ids[]" value="{{ $program->id }}" id="prog_edit_{{ $program->id }}"
                                            @checked(in_array($program->id, old('promotion_program_ids', $productProgramIds ?? [])))>
                                        <label class="form-check-label" for="prog_edit_{{ $program->id }}">
                                            {{ $program->name }}
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <p class="text-muted mb-0 small">Chưa có chương trình ưu đãi nào đang hoạt động.</p>
                        @endif
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Ảnh đại diện</h3>
                    </div>

                    <div class="form-group mb-0">
                        <img src="{{ showImage($product->image) }}" alt="" id="image_main"
                            class="img-fluid w-100 mb-3">
                        <a href="#" id="select_main_image" style="text-decoration: underline">Chọn ảnh
                            tiêu biểu</a>

                        <input type="file" name="image" id="image" class="form-control" style="display: none">
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Album ảnh &amp; video</h3>
                    </div>

                    <div class="form-group">
                        <div class="product-media-uploader" data-product-media-uploader data-max-media="15"
                            data-max-videos="5">
                            <input type="hidden" name="media_management_present" value="1">
                            <input type="file" name="media[]" class="product-media-input"
                                accept=".jpg,.jpeg,.png,.webp,.gif,.mp4,.webm,image/jpeg,image/png,image/webp,image/gif,video/mp4,video/webm"
                                multiple>
                            <div class="product-media-tokens"></div>
                            <div class="product-media-dropzone" tabindex="0" role="button">
                                <i class="fas fa-cloud-upload-alt"></i>
                                <strong>Thêm ảnh / video</strong>
                                <small>Kéo thả hoặc bấm để chọn file</small>
                                <small>(Ảnh tối đa 10MB, Video tối đa 60MB)</small>
                            </div>
                            <div class="product-media-error" role="alert"></div>
                            <div class="product-media-previews" data-media-container>
                                @foreach ($images as $media)
                                    <div class="product-media-card" data-existing-media
                                        data-media-id="{{ $media->id }}"
                                        data-media-type="{{ $media->isVideo() ? 'video' : 'image' }}">
                                        <div class="product-media-drag-handle" title="Kéo để sắp xếp thứ tự"
                                            aria-label="Kéo để sắp xếp thứ tự">
                                            <i class="fas fa-grip-vertical"></i>
                                        </div>
                                        <div class="product-media-preview">
                                            @if ($media->url)
                                                @if ($media->isVideo())
                                                    <video src="{{ $media->url }}" muted playsinline
                                                        preload="metadata"></video>
                                                    <span class="product-media-play" aria-hidden="true">▶</span>
                                                @else
                                                    <img src="{{ $media->url }}" alt="Media sản phẩm">
                                                @endif
                                            @else
                                                <span class="product-media-missing">File không tồn tại</span>
                                            @endif
                                        </div>
                                        <button type="button" class="product-media-remove" data-remove-existing
                                            aria-label="Xóa media">×</button>
                                        <input type="hidden" name="retained_media_ids[]" value="{{ $media->id }}">
                                        <input type="hidden" name="media_order[]" value="existing:{{ $media->id }}">
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Tags</h3>
                    </div>

                    <div class="form-group">
                        <input type="text" class="form-control" name="tags" id="tags"
                            placeholder="tags sản phẩm" value="{{ old('tags', $product->tags) }}">
                    </div>
                </div>


                <div class="">
                    <div class="form-group">
                        <button type="submit" class="btn btn-primary">Xác nhận</button>
                    </div>
                </div>
            </div>
        </div>

    </form>
    <x-gemini />
@endsection

@push('scripts')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>

    <script src="{{ asset('backend/assets/js/plugin/sortable/sortable.min.js') }}"></script>
    <script src="{{ asset('backend/assets/js/product-media-uploader.js') }}"></script>

    <script src="https://cdn.jsdelivr.net/npm/@yaireo/tagify"></script>

    <script src="{{ asset('ckeditor/ckeditor.js') }}"></script>

    <script src="{{ asset('ckfinder_php_3.7.0/ckfinder/ckfinder.js') }}"></script>

    <script>
        const BASE_URL = "{{ url('/') }}";
    </script>

    <script>
        $(document).ready(function() {

            $(".seo-edit-section").hide();
            // Toggle khi bấm vào Edit SEO meta
            $("#toggle-seo-fields").click(function(e) {
                e.preventDefault();
                $(".seo-edit-section").slideToggle();
            });

            $("#name").on("input", function() {
                let name = $(this).val();
                let categorySlug =
                    "{{ $product->category ? $product->category->slug : '' }}"; // Giữ nguyên slug của category
                let baseUrl = "{{ env('APP_URL') }}"; // Lấy URL gốc

                let slug = name
                    .toLowerCase()
                    .trim()
                    .normalize("NFD").replace(/[\u0300-\u036f]/g, "") // Loại bỏ dấu tiếng Việt
                    .replace(/đ/g, "d").replace(/Đ/g, "D") // Chuyển đ -> d
                    .replace(/[^a-z0-9 -]/g, "") // Xóa ký tự đặc biệt
                    .replace(/\s+/g, "-") // Thay khoảng trắng bằng dấu -
                    .replace(/-+/g, "-"); // Xóa dấu - dư thừa

                let updatedUrl = baseUrl + (categorySlug ? '/' + categorySlug : '') + '/' + slug;

                // Cập nhật nội dung & href của thẻ <a>
                $("#slug-link").text(updatedUrl);
                $("#slug-link").attr("href", updatedUrl);
            });

            $('#price').on('change', function() {

                if ($(this).val() == '') {
                    $('#promotions_id').prop('disabled', true);
                } else {
                    $('#promotions_id').prop('disabled', false);
                }
            })

            $('#category_id').select2({
                placeholder: "Chọn một mục",
                allowClear: true
            });

            $('#mySelectBrand').select2({
                placeholder: 'Chọn một tùy chọn',
                allowClear: true
            });

            $('#mySelect').select2({
                placeholder: 'Chọn một tùy chọn',
                allowClear: true
            }).on("select2:select", function(evt) {
                let element = evt.params.data.element;
                let $element = $(element);
                $element.detach();
                $(this).append($element).trigger("change");

                const selectedId = evt.params.data.id;
                const selectedText = evt.params.data.text;

                $.ajax({
                    url: "{{ route('admin.product.changeSelect') }}",
                    method: "POST",
                    data: {
                        selectedId
                    },
                    success: function(response) {
                        let optionsHtml = '<option value="">Chọn giá trị</option>';
                        $.each(response, function(id, value) {
                            optionsHtml += `<option value="${id}">${value}</option>`;
                        });

                        const newSelectHtml = `
                        <div class="col-lg-4 mb-3" id="select-wrapper-${selectedId}">
                            <label for="select-${selectedId}">${selectedText}</label>
                            <select name="attribute_value_id[${selectedId}]" id="select-${selectedId}" class="form-select" style="width: 100%;">
                                ${optionsHtml}
                            </select>
                        </div>
                    `;

                        $('#additional-selects').append(newSelectHtml);
                    }
                })
            });

            $('#mySelect').on('select2:unselect', function(e) {
                const unselectedId = e.params.data.id;

                $(`#select-wrapper-${unselectedId}`).remove();
            });

            ProductMediaUploader.init(document.querySelector('[data-product-media-uploader]'));

            let editor = CKEDITOR.replace('description', {
                filebrowserImageUploadUrl: "{{ route('ckeditor.upload', ['_token' => csrf_token()]) }}",
                filebrowserUploadMethod: 'form',
                enterMode: CKEDITOR.ENTER_BR, // Xuống dòng chỉ dùng <br>, không tạo <p>
                shiftEnterMode: CKEDITOR.ENTER_P // Shift + Enter sẽ tạo <p>
            });

            $('#applyButton').click(function() {
                let responseDiv = $('#response');
                let content = responseDiv.html();

                // Kiểm tra nếu CKEditor đã được khởi tạo
                if (editor) {
                    editor.setData(content);
                } else {
                    alert("CKEditor chưa được khởi tạo!");
                }

                $(this).addClass('d-none');
            });

            CKEDITOR.replace('description_short', {
                filebrowserImageUploadUrl: "{{ route('ckeditor.upload', ['_token' => csrf_token()]) }}",
                filebrowserUploadMethod: 'form',
            });

            $('#select_main_image').click(function(e) {
                e.preventDefault();
                $('#image').click();
            });

            $('#image').change(function() {
                const file = $(this)[0].files[0];
                const reader = new FileReader();
                reader.onload = function(e) {
                    $('#image_main').attr('src', e.target.result);
                };
                reader.readAsDataURL(file);
            });

            const input = document.querySelector('#keyword_seo');
            const tagify = new Tagify(input, {
                dropdown: {
                    maxItems: 10,
                    classname: "tags-look",
                    enabled: 0,
                    closeOnSelect: false
                }
            });

            tagify.on('add', () => {
                adjustTagifyHeight(tagify.DOM.scope);
            });

            const tags = document.querySelector('#tags');
            const tagsTagify = new Tagify(tags, {
                dropdown: {
                    maxItems: 10,
                    classname: "tags-look",
                    enabled: 0,
                    closeOnSelect: false
                }
            });

            tagsTagify.on('add', () => {
                adjustTagifyHeight(tagsTagify.DOM.scope);
            });

            function adjustTagifyHeight(scopeElement) {
                if (scopeElement) {
                    scopeElement.style.height = "auto"; // Reset chiều cao
                    scopeElement.style.height = scopeElement.scrollHeight + "px"; // Điều chỉnh theo nội dung
                }
            }

            formatDataInput('fake_price');
            formatDataInput('fake_import_price');
            formatDataInput('fake_discount_value');

            function updateDiscountUI() {
                var type = $('#discount-type').val();
                var $label = $('#discount-value-label');
                var $fake = $('#fake_discount_value');
                if (type === 'percentage') {
                    $label.text('Phần trăm giảm (%) :');
                    $fake.attr('placeholder', 'Nhập 1 - 100 (ví dụ: 25)');
                } else {
                    $label.text('Giá bán khuyến mãi:');
                    $fake.attr('placeholder', 'Nhập giá bán khuyến mãi');
                }
            }
            $('#discount-type').on('change', updateDiscountUI);
            updateDiscountUI();
        });
    </script>
@endpush

@push('styles')
    <link href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css" rel="stylesheet" />
    <link rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/tempusdominus-bootstrap-4/build/css/tempusdominus-bootstrap-4.min.css" />
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-fileinput/css/fileinput.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/@yaireo/tagify/dist/tagify.css" rel="stylesheet" />

    <link rel="stylesheet" href="{{ asset('backend/assets/css/product-media-uploader.css') }}">

    <style>
        code:hover {
            cursor: pointer;
        }

        .tagify {
            height: auto !important;
        }

        .upload-text:hover {
            cursor: pointer;
        }

        .card-title {
            margin-bottom: 0;
        }

        #toggle-seo-fields {
            font-size: 1rem !important;
            cursor: pointer;
            font-weight: 500;
        }

        .seo-preview * {
            word-break: break-all;
        }

        .seo-preview .page-title-seo {
            color: #1a0dab;
            font-size: 18px;
            font-weight: 400;
            margin-bottom: 2px;
        }

        .seo-preview .page-url-seo p {
            word-wrap: break-word;
            color: #006621;
            display: block;
            font-size: 13px;
            line-height: 16px;
            margin-bottom: 2px;
        }
    </style>
@endpush

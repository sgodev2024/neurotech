@extends('backend.layouts.master')

@section('title', $title ?? 'Quản lý sản phẩm chương trình')

@section('content')
@php
    $isBrandPromotion = ($type ?? 'regular') === 'brand';
    $sectionRoutePrefix = $routePrefix ?? 'admin.promotion-programs.';
    $publicUrl = $isBrandPromotion
        ? route('brand-promotions.show', ['promotionSlug' => $program->slug])
        : route('promotion-programs.detail', $program->slug);
    $availableFilters = $isBrandPromotion ? array_filter([
        'available_brand_id' => $availableBrandId ?? null,
        'available_category_id' => $availableCategoryId ?? null,
    ]) : [];
@endphp
<div class="row">
    <div class="col-12">
        <div class="card mb-4">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div>
                    <h4 class="card-title mb-1">
                        {{ $isBrandPromotion ? 'Nhãn hàng:' : 'Chương trình:' }} <strong>{{ $program->name }}</strong>
                        @if ($program->is_monthly_sale)
                            <span class="badge bg-primary ms-2"><i class="fas fa-calendar-alt"></i> Sale Tháng {{ $program->month }}/{{ $program->year }}</span>
                        @endif
                        @if ($program->is_active)
                            <span class="badge bg-success ms-1">{{ $isBrandPromotion ? 'Đang kích hoạt' : 'Đang hiển thị' }}</span>
                        @else
                            <span class="badge bg-secondary ms-1">Đang ẩn</span>
                        @endif
                    </h4>
                    <div class="small text-muted">
                        @if ($isBrandPromotion)
                            <span class="d-block mb-1">Tự chọn sản phẩm từ toàn bộ cửa hàng cho nhãn hàng này. Cấu hình giảm giá tại trang chi tiết từng sản phẩm.</span>
                        @endif
                        Đường dẫn công khai:
                        @if ($publicUrl)
                        <a href="{{ $publicUrl }}" target="_blank" class="text-decoration-none">
                            <code>{{ $publicUrl }}</code>
                            <i class="fas fa-external-link-alt ms-1"></i>
                        </a>
                        @else
                            <span>Chưa có đường dẫn công khai.</span>
                        @endif
                        @if (!$isBrandPromotion && $program->discount_percent > 0)
                            <span class="ms-2">| Mức giảm mặc định: <strong class="text-danger">-{{ $program->discount_percent }}%</strong></span>
                        @endif
                    </div>
                </div>

                <div class="d-flex align-items-center gap-2">
                    <a href="{{ route($sectionRoutePrefix . 'edit', $program->id) }}" class="btn btn-sm btn-warning">
                        <i class="fas fa-edit"></i> Sửa thông tin
                    </a>
                    <a href="{{ route($indexRoute ?? ($program->is_monthly_sale ? 'admin.monthly-sales.index' : 'admin.promotion-programs.index')) }}" class="btn btn-sm btn-secondary">
                        <i class="fas fa-arrow-left"></i> {{ $program->is_monthly_sale ? 'Danh sách Sale theo tháng' : 'Danh sách chương trình' }}
                    </a>
                </div>
            </div>
        </div>

        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0 ps-3">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        @if ($isBrandPromotion)
            <div class="alert alert-info">
                <strong>Để hiển thị ưu đãi thương hiệu:</strong>
                <ol class="mb-0 mt-2 ps-3">
                    <li>Chọn sản phẩm ở danh sách bên phải rồi nhấn <strong>Lưu</strong>. Có thể chọn sản phẩm thuộc bất kỳ thương hiệu nào.</li>
                    <li>Bật <strong>Hiển thị nhãn hàng trên menu sau khi lưu</strong>; nhãn hàng cần đang kích hoạt, còn hiệu lực và có sản phẩm giá lớn hơn 0.</li>
                </ol>
            </div>
        @endif
    </div>

    {{-- KHỐI 1: DANH SÁCH SẢN PHẨM ĐÃ GÁN --}}
    <div class="col-xl-6 col-12 mb-4">
        <div class="card h-100">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2 bg-light">
                <h5 class="mb-0 fw-bold text-primary">
                    <i class="fas fa-check-square me-1"></i> Sản phẩm trong chương trình
                    <span class="badge bg-primary ms-1">{{ $assignedProducts->total() }}</span>
                </h5>

                <form action="{{ route($sectionRoutePrefix . 'products', $program->id) }}" method="GET" class="d-flex align-items-center gap-1">
                    <input type="hidden" name="search_available" value="{{ $searchAvailable }}">
                    @foreach ($availableFilters as $filterName => $filterValue)
                        <input type="hidden" name="{{ $filterName }}" value="{{ $filterValue }}">
                    @endforeach
                    <input type="text" name="search_assigned" value="{{ $searchAssigned }}" class="form-control form-control-sm" placeholder="Tìm sản phẩm đã gán..." style="width: 170px;">
                    <button type="submit" class="btn btn-sm btn-secondary"><i class="fas fa-search"></i></button>
                    @if(!empty($searchAssigned))
                        <a href="{{ route($sectionRoutePrefix . 'products', array_merge(['id' => $program->id, 'search_available' => $searchAvailable], $availableFilters)) }}" class="btn btn-sm btn-outline-secondary"><i class="fas fa-times"></i></a>
                    @endif
                </form>
            </div>

            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th width="50">Ảnh</th>
                                <th>Tên sản phẩm</th>
                                <th width="120" class="text-center">{{ $isBrandPromotion ? 'Giảm giá sản phẩm' : '% Giảm' }}</th>
                                <th width="65" class="text-center">Gỡ</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($assignedProducts as $prod)
                                <tr>
                                    <td>
                                        <img src="{{ showImage($prod->image) }}" alt="{{ $prod->name }}"
                                             style="width: 44px; height: 44px; object-fit: cover; border-radius: 4px; border: 1px solid #eee;">
                                    </td>
                                    <td>
                                        <div class="fw-bold text-dark text-truncate" style="max-width: 200px;" title="{{ $prod->name }}">
                                            {{ $prod->name }}
                                        </div>
                                        <div class="small text-muted">{{ formatAmount($prod->price) }}₫</div>
                                        @if ($isBrandPromotion)
                                            <div class="small text-muted">{{ $prod->brand->name ?? 'Chưa có thương hiệu' }}</div>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        @if ($isBrandPromotion)
                                            <a href="{{ route('admin.product.detail', $prod->id) }}#discount-type" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary">Cấu hình giảm giá</a>
                                        @else
                                        {{-- Form cập nhật mức % giảm giá riêng cho sản phẩm --}}
                                        <form action="{{ route($sectionRoutePrefix . 'products.update-discount', [$program->id, $prod->id]) }}"
                                              method="POST" class="d-inline-flex align-items-center justify-content-center gap-1">
                                            @csrf
                                            <div class="input-group input-group-sm" style="width: 85px;">
                                                <input type="number" step="0.01" min="0" max="100" name="discount_percent"
                                                       value="{{ $prod->pivot->discount_percent }}"
                                                       class="form-control text-center p-1"
                                                       placeholder="{{ $program->discount_percent ? $program->discount_percent : '0' }}">
                                                <span class="input-group-text px-1">%</span>
                                            </div>
                                            <button type="submit" class="btn btn-sm btn-outline-primary p-1" title="Cập nhật % giảm">
                                                <i class="fas fa-check"></i>
                                            </button>
                                        </form>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <form action="{{ route($sectionRoutePrefix . 'products.remove', ['id' => $program->id, 'productId' => $prod->id]) }}" method="POST"
                                              onsubmit="return confirm('Gỡ sản phẩm này khỏi chương trình? (Không xóa sản phẩm gốc)');">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-danger p-1" title="Gỡ khỏi chương trình">
                                                <i class="fas fa-trash-alt"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center py-4 text-muted">
                                        <i class="fas fa-box-open fa-2x mb-2 d-block"></i>
                                        Chưa có sản phẩm nào trong chương trình này.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            @if ($assignedProducts->hasPages())
                <div class="card-footer py-2">
                    {{ $assignedProducts->links('backend.layouts.partials.pagination') }}
                </div>
            @endif
        </div>
    </div>

    {{-- KHỐI 2: THÊM SẢN PHẨM KHẢ DỤNG VÀO CHƯƠNG TRÌNH --}}
    <div class="col-xl-6 col-12 mb-4">
        <div class="card h-100">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2 bg-light">
                <h5 class="mb-0 fw-bold text-success">
                    <i class="fas fa-plus-circle me-1"></i> Thêm sản phẩm vào chương trình
                </h5>

                <form action="{{ route($sectionRoutePrefix . 'products', $program->id) }}" method="GET" class="d-flex flex-wrap align-items-center gap-1">
                    <input type="hidden" name="search_assigned" value="{{ $searchAssigned }}">
                    <input type="text" name="search_available" value="{{ $searchAvailable }}" class="form-control form-control-sm" placeholder="{{ $isBrandPromotion ? 'Tìm tên hoặc mã ID...' : 'Tìm kiếm sản phẩm...' }}" style="width: 170px;" aria-label="Tìm sản phẩm khả dụng">
                    @if ($isBrandPromotion)
                        <select name="available_category_id" class="form-select form-select-sm" style="width: 170px;" aria-label="Danh mục sản phẩm">
                            <option value="">Tất cả danh mục</option>
                            @foreach ($availableCategories as $category)
                                <option value="{{ $category->id }}" @selected($availableCategoryId == $category->id)>{{ $category->name }}</option>
                            @endforeach
                        </select>
                        <select name="available_brand_id" class="form-select form-select-sm" style="width: 170px;" aria-label="Thương hiệu gốc của sản phẩm">
                            <option value="">Tất cả thương hiệu gốc</option>
                            @foreach ($availableBrands as $brand)
                                <option value="{{ $brand->id }}" @selected($availableBrandId == $brand->id)>{{ $brand->name }}</option>
                            @endforeach
                        </select>
                    @endif
                    <button type="submit" class="btn btn-sm btn-secondary"><i class="fas fa-search"></i></button>
                    @if(!empty($searchAvailable) || $availableFilters)
                        <a href="{{ route($sectionRoutePrefix . 'products', ['id' => $program->id, 'search_assigned' => $searchAssigned]) }}" class="btn btn-sm btn-outline-secondary"><i class="fas fa-times"></i></a>
                    @endif
                </form>
            </div>

            <form action="{{ route($sectionRoutePrefix . 'products.add', $program->id) }}" method="POST"
                @if ($isBrandPromotion)
                    data-brand-product-picker
                    data-storage-key="brand-promotion-products:{{ auth('admin')->id() ?? auth()->id() }}:{{ $program->id }}"
                    data-assigned-ids="{{ json_encode($assignedProductIds) }}"
                    data-initial-selection="{{ json_encode(old('product_ids', [])) }}"
                    data-clear-selection="{{ (int) session('brand_product_selection_saved') === (int) $program->id ? '1' : '0' }}"
                @endif>
                @csrf
                <div class="card-body p-0">
                    <div class="p-2 bg-light border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div class="form-check m-0 ms-2">
                            <input class="form-check-input" type="checkbox" id="checkAllAvailable">
                            <label class="form-check-label small fw-bold" for="checkAllAvailable">
                                {{ $isBrandPromotion ? 'Chọn tất cả trang này' : 'Chọn tất cả' }}
                            </label>
                        </div>

                        <div class="d-flex align-items-center gap-2">
                            @unless ($isBrandPromotion)
                            <div class="input-group input-group-sm" style="width: 140px;">
                                <input type="number" step="0.01" min="0" max="100" name="batch_discount_percent"
                                       class="form-control" placeholder="% giảm">
                                <span class="input-group-text">%</span>
                            </div>
                            @endunless
                            <button type="submit" class="btn btn-sm btn-success text-nowrap">
                                <i class="fas fa-save"></i> Lưu
                            </button>
                        </div>
                    </div>

                    @if ($isBrandPromotion)
                        <div class="p-2 bg-light border-bottom">
                            <input type="hidden" name="show_in_menu" value="0">
                            <div class="form-check form-switch mb-2">
                                <input class="form-check-input" type="checkbox" name="show_in_menu" id="show_in_menu_after_assign" value="1" @checked(old('show_in_menu', $program->show_in_menu))>
                                <label class="form-check-label small fw-bold" for="show_in_menu_after_assign">Hiển thị nhãn hàng trên menu sau khi lưu</label>
                            </div>
                            <details data-selection-details>
                                <summary class="small">Đã chọn <strong data-selection-count>0</strong> sản phẩm chưa lưu — xem danh sách</summary>
                                <ul class="small mb-0 mt-2 ps-3" data-selection-list></ul>
                            </details>
                            <div data-selection-inputs></div>
                        </div>
                    @endif

                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th width="40" class="text-center">#</th>
                                    <th width="50">Ảnh</th>
                                    <th>Tên sản phẩm</th>
                                    <th width="110" class="text-end">Giá bán</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($availableProducts as $prod)
                                    <tr>
                                        <td class="text-center">
                                            <input class="form-check-input available-prod-check" type="checkbox" name="product_ids[]" value="{{ $prod->id }}" @if ($isBrandPromotion) data-product-name="{{ $prod->name }}" @endif aria-label="Chọn {{ $prod->name }}">
                                        </td>
                                        <td>
                                            <img src="{{ showImage($prod->image) }}" alt="{{ $prod->name }}"
                                                 style="width: 44px; height: 44px; object-fit: cover; border-radius: 4px; border: 1px solid #eee;">
                                        </td>
                                        <td>
                                            <div class="fw-bold text-dark text-truncate" style="max-width: 240px;" title="{{ $prod->name }}">
                                                {{ $prod->name }}
                                            </div>
                                            <small class="text-muted">{{ $prod->category->name ?? 'Chưa phân loại' }}</small>
                                            @if ($isBrandPromotion)
                                                <small class="text-muted d-block">Mã: #{{ $prod->id }}</small>
                                                <small class="text-muted d-block">{{ $prod->brand->name ?? 'Chưa có thương hiệu' }}</small>
                                            @endif
                                        </td>
                                        <td class="text-end">
                                            <span class="fw-bold">{{ formatAmount($prod->price) }}₫</span>
                                            @if ($isBrandPromotion)
                                                @if ($prod->price > 0 && $prod->effective_price < $prod->price)
                                                    <small class="d-block text-danger">Ưu đãi: {{ formatAmount($prod->effective_price) }}₫</small>
                                                @endif
                                                <small class="d-block {{ $prod->price > 0 ? 'text-success' : 'text-muted' }}">{{ $prod->price > 0 ? 'Có giá bán' : 'Giá liên hệ' }}</small>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center py-4 text-muted">
                                            Không có sản phẩm nào khả dụng{{ !empty($searchAvailable) ? ' khớp với tìm kiếm.' : '.' }}
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                @if ($availableProducts->hasPages())
                    <div class="card-footer py-2">
                        {{ $availableProducts->links('backend.layouts.partials.pagination') }}
                    </div>
                @endif
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
@if ($isBrandPromotion)
<script src="{{ asset('backend/js/brand-promotion-products.js') }}" defer></script>
@else
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const checkAll = document.getElementById('checkAllAvailable');
        const checkboxes = document.querySelectorAll('.available-prod-check');

        if (checkAll) {
            checkAll.addEventListener('change', function () {
                checkboxes.forEach(cb => cb.checked = checkAll.checked);
            });
        }
    });
</script>
@endif
@endpush

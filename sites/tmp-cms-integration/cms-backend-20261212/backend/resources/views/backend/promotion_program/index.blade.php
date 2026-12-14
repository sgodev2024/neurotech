@extends('backend.layouts.master')

@section('title', $title ?? 'Quản lý chương trình ưu đãi')

@section('content')
@php
    $isMonthlySale = ($type ?? 'regular') === 'monthly';
    $isBrandPromotion = ($type ?? 'regular') === 'brand';
    $sectionRoutePrefix = $routePrefix ?? 'admin.promotion-programs.';
    $sectionIndexRoute = $indexRoute ?? ($isMonthlySale ? 'admin.monthly-sales.index' : 'admin.promotion-programs.index');
    $detailRoute = $isBrandPromotion ? 'brand-promotions.show' : 'promotion-programs.detail';
    $displayNow = $isBrandPromotion ? \App\Services\MonthlySaleService::now() : null;
@endphp
<div class="card">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div>
            <h4 class="card-title mb-0">{{ $title ?? ($isMonthlySale ? 'Sale theo tháng' : 'Ưu đãi theo chương trình') }}</h4>
            <div class="small text-muted mt-1">{{ $isBrandPromotion ? 'Quản lý ưu đãi theo thương hiệu, sản phẩm được chọn thủ công và hiển thị trên menu.' : ($isMonthlySale ? 'Quản lý các chiến dịch Sale theo tháng và năm, cùng sản phẩm đã được gán.' : 'Quản lý các sự kiện ưu đãi và cấu hình hiển thị chương trình trên trang chủ.') }}</div>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="{{ route($sectionRoutePrefix . 'create', $isBrandPromotion ? [] : ['type' => $isMonthlySale ? 'monthly' : 'regular']) }}" class="btn btn-primary btn-sm">
                <i class="fas fa-plus"></i> {{ $isBrandPromotion ? 'Thêm nhãn hàng' : ($isMonthlySale ? 'Thêm Sale theo tháng' : 'Thêm chương trình mới') }}
            </a>
        </div>
    </div>

    {{-- BỘ LỌC THEO KHU VỰC QUẢN LÝ --}}
    <div class="card-body border-bottom bg-light py-2">
        <form action="{{ route($sectionIndexRoute) }}" method="GET" class="row g-2 align-items-center">
            <div class="{{ $isMonthlySale ? 'col-md-3' : ($isBrandPromotion ? 'col-md-4' : 'col-md-6') }} col-sm-6">
                <div class="input-group input-group-sm">
                    <span class="input-group-text"><i class="fas fa-search"></i></span>
                    <input type="text" name="s" value="{{ $search ?? '' }}" class="form-control" placeholder="{{ $isBrandPromotion ? 'Tìm tên nhãn hàng hoặc slug...' : 'Tìm tên hoặc slug...' }}">
                </div>
            </div>

            <div class="{{ $isMonthlySale || $isBrandPromotion ? 'col-md-3' : 'col-md-4' }} col-sm-6">
                <select name="status" class="form-select form-select-sm" onchange="this.form.submit()" aria-label="Trạng thái chương trình">
                    <option value="">-- Tất cả trạng thái --</option>
                    <option value="1" @selected((string) ($status ?? '') === '1')>Bật</option>
                    <option value="0" @selected((string) ($status ?? '') === '0')>Tắt</option>
                </select>
            </div>

            @if ($isBrandPromotion)
            <div class="col-md-3 col-sm-6">
                <select name="menu" class="form-select form-select-sm" onchange="this.form.submit()" aria-label="Hiển thị trên menu">
                    <option value="">-- Tất cả hiển thị menu --</option>
                    <option value="1" @selected((string) ($menu ?? '') === '1')>Hiển thị trên menu</option>
                    <option value="0" @selected((string) ($menu ?? '') === '0')>Ẩn khỏi menu</option>
                </select>
            </div>
            @endif

            @if ($isMonthlySale)
            <div class="col-md-2 col-sm-4">
                <select name="month" class="form-select form-select-sm" onchange="this.form.submit()" aria-label="Tháng áp dụng">
                    <option value="">-- Tất cả tháng --</option>
                    @for ($m = 1; $m <= 12; $m++)
                        <option value="{{ $m }}" @selected(($month ?? '') == $m)>Tháng {{ $m }}</option>
                    @endfor
                </select>
            </div>

            <div class="col-md-2 col-sm-4">
                <input type="number" name="year" value="{{ $year ?? '' }}" min="2020" max="2099" class="form-control form-control-sm" placeholder="Tất cả năm" aria-label="Năm áp dụng">
            </div>
            @endif

            <div class="col-md-2 col-sm-4 d-flex gap-1">
                <button type="submit" class="btn btn-sm btn-secondary flex-grow-1"><i class="fas fa-filter"></i> Lọc</button>
                @if(!empty($search) || (string) ($status ?? '') !== '' || ($isBrandPromotion && (string) ($menu ?? '') !== '') || ($isMonthlySale && (!empty($month) || !empty($year))))
                    <a href="{{ route($sectionIndexRoute) }}" class="btn btn-sm btn-outline-secondary" title="Đặt lại bộ lọc"><i class="fas fa-redo"></i></a>
                @endif
            </div>
        </form>
    </div>

    <div class="card-body">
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

        {{-- TẠM ẨN: Hướng dẫn tạo hãng và cấu hình hiển thị ưu đãi thương hiệu.
        @if ($isBrandPromotion)
            <div class="alert alert-info small">
                Tạo tên hãng tại <a href="{{ route('admin.brands.index') }}">Quản lý thương hiệu</a>, chọn thương hiệu cho sản phẩm trong
                <a href="{{ route('admin.product.index') }}">Danh sách sản phẩm</a>, sau đó tạo ưu đãi và <strong>Gán SP</strong>.
                Để xuất hiện trong menu và trang tổng hợp thương hiệu, ưu đãi cần bật hiển thị menu, đang kích hoạt, còn hiệu lực và có sản phẩm đúng thương hiệu với giá lớn hơn 0.
            </div>
        @endif
        --}}

        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th width="45" class="text-center">#</th>
                        <th>{{ $isBrandPromotion ? 'Nhãn hàng / Banner' : 'Chương trình / Banner' }}</th>
                        <th width="150" class="text-center">{{ $isMonthlySale ? 'Tháng / Năm & Thời gian' : 'Thời gian' }}</th>
                        @unless ($isBrandPromotion)
                            <th width="100" class="text-center">Mức giảm</th>
                        @endunless
                        <th width="110" class="text-center">Số sản phẩm</th>
                        <th width="70" class="text-center">Thứ tự</th>
                        <th width="90" class="text-center">Trạng thái</th>
                        @if ($isBrandPromotion)
                            <th width="100" class="text-center">Menu</th>
                        @endif
                        <th width="200" class="text-center">Hành động</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($programs as $prog)
                        @php
                            $publicUrl = $isBrandPromotion
                                ? route($detailRoute, ['promotionSlug' => $prog->slug])
                                : route($detailRoute, $prog->slug);
                            $menuBlockers = [];
                            if ($isBrandPromotion) {
                                if (!$prog->is_active) $menuBlockers[] = 'Chưa kích hoạt';
                                if ($prog->start_date && $prog->start_date->gt($displayNow)) $menuBlockers[] = 'Chưa đến ngày bắt đầu';
                                if ($prog->end_date && $prog->end_date->lt($displayNow)) $menuBlockers[] = 'Đã hết hạn';
                                if (!$prog->eligible_products_count) $menuBlockers[] = $prog->products_count
                                    ? 'Chưa có sản phẩm giá lớn hơn 0'
                                    : 'Chưa gán sản phẩm';
                                if (!$prog->show_in_menu) $menuBlockers[] = 'Chưa bật hiển thị menu';
                            }
                        @endphp
                        <tr>
                            <td class="text-center text-muted">{{ $prog->id }}</td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    @if ($prog->banner)
                                        <img src="{{ showImage($prog->banner) }}" alt="Banner" style="width: 50px; height: 35px; object-fit: cover; border-radius: 4px; border: 1px solid #ddd;">
                                    @endif
                                    <div>
                                        <strong>{{ $prog->name }}</strong>
                                        @if (!$isMonthlySale && !$isBrandPromotion && $prog->show_on_home)
                                            <span class="badge bg-info text-dark ms-1"><i class="fas fa-home"></i> Trang chủ</span>
                                        @endif
                                        <div class="small">
                                            @if ($publicUrl)
                                                <a href="{{ $publicUrl }}" target="_blank" class="text-primary text-decoration-none">
                                                    <code>{{ $isBrandPromotion ? '/uu-dai-thuong-hieu/' : '/uu-dai/' }}{{ $prog->slug }}</code>
                                                    <i class="fas fa-external-link-alt ms-1 small"></i>
                                                </a>
                                            @else
                                                <span class="text-muted">Chưa có đường dẫn công khai</span>
                                            @endif
                                        </div>
                                        @if ($isBrandPromotion)
                                            @if ($menuBlockers)
                                                <ul class="small text-warning mb-0 mt-1 ps-3">
                                                    @foreach ($menuBlockers as $reason)
                                                        <li>{{ $reason }}</li>
                                                    @endforeach
                                                </ul>
                                            @else
                                                <div class="small text-success mt-1">Đủ điều kiện hiển thị menu</div>
                                            @endif
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="text-center">
                                @if ($prog->is_monthly_sale)
                                    <span class="badge bg-primary mb-1">
                                        <i class="fas fa-calendar-alt"></i> Sale T{{ $prog->month }}/{{ $prog->year }}
                                    </span>
                                @endif
                                @if ($prog->start_date && $prog->end_date)
                                    <div class="small text-muted font-monospace" style="font-size: 11px;">
                                        {{ $prog->start_date->format('d/m') }} - {{ $prog->end_date->format('d/m/Y') }}
                                    </div>
                                @endif
                            </td>
                            @unless ($isBrandPromotion)
                            <td class="text-center">
                                @if ($prog->discount_percent > 0)
                                    <span class="badge bg-danger fs-6 font-monospace">-{{ $prog->discount_percent }}%</span>
                                @else
                                    <span class="text-muted small">Theo SP</span>
                                @endif
                            </td>
                            @endunless
                            <td class="text-center">
                                <span class="badge bg-info text-dark font-monospace fs-6">
                                    {{ $prog->products_count }} SP
                                </span>
                                @if ($isBrandPromotion && $prog->products_count > 0)
                                    <div class="small text-muted mt-1">{{ $prog->eligible_products_count }} SP hợp lệ</div>
                                @endif
                            </td>
                            <td class="text-center">{{ $prog->sort_order }}</td>
                            <td class="text-center">
                                @if ($prog->is_active)
                                    <span class="badge bg-success">Bật</span>
                                @else
                                    <span class="badge bg-secondary">Tắt</span>
                                @endif
                            </td>
                            @if ($isBrandPromotion)
                                <td class="text-center"><span class="badge {{ $prog->show_in_menu ? 'bg-info text-dark' : 'bg-secondary' }}">{{ $prog->show_in_menu ? 'Hiển thị' : 'Ẩn' }}</span></td>
                            @endif
                            <td class="text-center text-nowrap">
                                <div class="d-inline-flex align-items-center justify-content-center gap-2">
                                    {{-- Nút quản lý sản phẩm để ở ngoài --}}
                                    <a href="{{ route($sectionRoutePrefix . 'products', $prog->id) }}" class="btn btn-sm btn-info text-white text-nowrap" title="Quản lý sản phẩm">
                                        <i class="fas fa-boxes"></i> Gán SP ({{ $prog->products_count }})
                                    </a>

                                    {{-- Ô thao tác menu thả xuống --}}
                                    <div class="dropdown d-inline-block">
                                        <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="Thao tác khác">
                                            <i class="fas fa-cog"></i> Thao tác
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end shadow border-0 py-1" style="font-size: 13px; min-width: 175px;">
                                            <li>
                                                <a class="dropdown-item py-2 d-flex align-items-center gap-2" href="{{ route($sectionRoutePrefix . 'edit', $prog->id) }}">
                                                    <i class="fas fa-edit text-warning" style="width: 16px;"></i> Sửa thông tin
                                                </a>
                                            </li>
                                            @if ($publicUrl)
                                            <li>
                                                <a class="dropdown-item py-2 d-flex align-items-center gap-2" href="{{ $publicUrl }}" target="_blank">
                                                    <i class="fas fa-external-link-alt text-primary" style="width: 16px;"></i> Xem chi tiết
                                                </a>
                                            </li>
                                            @endif
                                            <li>
                                                <form action="{{ route($sectionRoutePrefix . 'toggle-status', $prog->id) }}" method="POST" class="m-0">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="dropdown-item py-2 d-flex align-items-center gap-2">
                                                        <i class="fas {{ $prog->is_active ? 'fa-eye-slash text-secondary' : 'fa-eye text-success' }}" style="width: 16px;"></i>
                                                        {{ $prog->is_active ? 'Ẩn chương trình' : 'Bật hiển thị' }}
                                                    </button>
                                                </form>
                                            </li>
                                            <li><hr class="dropdown-divider my-1"></li>
                                            <li>
                                                <form action="{{ route($sectionRoutePrefix . 'destroy', $prog->id) }}" method="POST" class="m-0" onsubmit="return confirm('Bạn có chắc chắn muốn xóa chương trình này? (Lưu ý: Không xóa sản phẩm gốc)');">
                                                    @csrf
                                                    @method('POST')
                                                    <button type="submit" class="dropdown-item py-2 text-danger d-flex align-items-center gap-2">
                                                        <i class="fas fa-trash-alt text-danger" style="width: 16px;"></i> Xóa chương trình
                                                    </button>
                                                </form>
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">
                                <i class="fas fa-inbox fa-2x mb-2 d-block"></i>
                                Chưa có chương trình ưu đãi nào phù hợp với bộ lọc.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($programs->hasPages())
            <div class="mt-3">
                {{ $programs->links('backend.layouts.partials.pagination') }}
            </div>
        @endif
    </div>
</div>
@endsection

@push('styles')
<style>
    .table-responsive {
        overflow: visible !important;
    }
    @media (max-width: 991px) {
        .table-responsive {
            overflow-x: auto !important;
        }
    }
    .dropdown-menu {
        z-index: 1050 !important;
    }
</style>
@endpush

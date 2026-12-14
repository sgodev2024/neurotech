@extends('backend.layouts.master')

@section('title', $title ?? 'Chương trình ưu đãi')

@section('content')
@php
    $isMonthlySale = ($type ?? ($program->is_monthly_sale ? 'monthly' : 'regular')) === 'monthly';
    $isBrandPromotion = ($type ?? 'regular') === 'brand';
    $sectionRoutePrefix = $routePrefix ?? 'admin.promotion-programs.';
    $sectionIndexRoute = $indexRoute ?? ($isMonthlySale ? 'admin.monthly-sales.index' : 'admin.promotion-programs.index');
@endphp
<div class="row justify-content-center">
    <div class="col-lg-9 col-md-11">
        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h4 class="card-title mb-0">{{ $program->exists ? ($isBrandPromotion ? 'Chỉnh sửa nhãn hàng: ' : 'Chỉnh sửa chương trình: ') . $program->name : ($isBrandPromotion ? 'Thêm nhãn hàng ưu đãi' : ($isMonthlySale ? 'Thêm Sale theo tháng' : 'Thêm mới chương trình ưu đãi')) }}</h4>
                <a href="{{ route($sectionIndexRoute) }}" class="btn btn-sm btn-secondary">
                    <i class="fas fa-arrow-left"></i> Quay lại danh sách
                </a>
            </div>

            <form action="{{ $program->exists ? route($sectionRoutePrefix . 'update', $program->id) : route($sectionRoutePrefix . 'store') }}"
                  method="POST" enctype="multipart/form-data" id="programForm">
                @csrf
                <input type="hidden" name="is_monthly_sale" value="{{ $isMonthlySale ? 1 : 0 }}">
                <div class="card-body">
                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0 ps-3">
                                @foreach ($errors->all() as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    {{-- THÁNG VÀ NĂM CHỈ ÁP DỤNG CHO SALE THEO THÁNG --}}
                    @if ($isMonthlySale)
                    <div class="card mb-4 border border-primary bg-light">
                        <div class="card-body py-3">
                            <div class="fw-bold text-primary mb-2">
                                <i class="fas fa-calendar-alt me-1"></i> Sale theo tháng
                            </div>
                            <small class="text-muted d-block">
                                Chương trình được áp dụng cho tháng và năm được cấu hình. Trang chủ hiển thị sản phẩm đã gán khi chương trình tháng hiện tại đang hoạt động và còn hiệu lực.
                            </small>

                            {{-- Khung chọn Tháng & Năm --}}
                            <div id="monthlyConfigBox" class="row mt-3 pt-3 border-top g-2">
                                <div class="col-md-4 col-sm-6">
                                    <label class="form-label fw-bold">Tháng áp dụng <span class="text-danger">*</span></label>
                                    <select name="month" id="selectMonth" class="form-select" required>
                                        @for ($m = 1; $m <= 12; $m++)
                                            <option value="{{ $m }}" @selected(old('month', $program->month ?? $currentMonth) == $m)>
                                                Tháng {{ $m }}
                                            </option>
                                        @endfor
                                    </select>
                                </div>

                                <div class="col-md-4 col-sm-6">
                                    <label class="form-label fw-bold">Năm áp dụng <span class="text-danger">*</span></label>
                                    <input type="number" name="year" id="inputYear" class="form-control"
                                           value="{{ old('year', $program->year ?? $currentYear) }}" min="2020" max="2099" required>
                                </div>

                                <div class="col-md-4 col-12 d-flex align-items-end">
                                    <button type="button" class="btn btn-outline-primary btn-sm w-100" id="btnAutoSuggest" style="height: 38px;">
                                        <i class="fas fa-magic"></i> Tự động điền ngày & tên
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    @endif

                    {{-- TÊN CHƯƠNG TRÌNH & SLUG --}}
                    <div class="mb-3">
                        <label for="name" class="form-label fw-bold">{{ $isBrandPromotion ? 'Tên nhãn hàng' : 'Tên chương trình ưu đãi' }} <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror"
                               value="{{ old('name', $program->name) }}" placeholder="{{ $isBrandPromotion ? 'Ví dụ: L’Oréal Paris, Mỹ phẩm cao cấp...' : ($isMonthlySale ? 'Ví dụ: Siêu ưu đãi Sale tháng 10' : 'Ví dụ: Ưu đãi 20/10, Black Friday, Đại tiệc Sale 11.11...') }}" required>
                        @if ($isBrandPromotion)
                            <small class="text-muted">Tên này hiển thị trong menu Ưu đãi theo thương hiệu. Sau khi lưu, nhấn Gán SP để tự chọn sản phẩm trong cửa hàng.</small>
                        @endif
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="slug" class="form-label fw-bold">Đường dẫn thân thiện (Slug)</label>
                        <div class="input-group">
                            <span class="input-group-text">{{ $isBrandPromotion ? '/uu-dai-thuong-hieu/' : '/uu-dai/' }}</span>
                            <input type="text" name="slug" id="slug" class="form-control @error('slug') is-invalid @enderror"
                                   value="{{ old('slug', $program->slug) }}" placeholder="de-trong-de-tu-dong-tao">
                        </div>
                        <small class="text-muted">Để trống nếu muốn hệ thống tự động sinh slug từ tên chương trình.</small>
                        @error('slug')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- THỜI GIAN BẮT ĐẦU & KẾT THÚC --}}
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="start_date" class="form-label fw-bold">Ngày & giờ bắt đầu</label>
                            <input type="datetime-local" name="start_date" id="start_date" class="form-control @error('start_date') is-invalid @enderror"
                                   value="{{ old('start_date', $program->start_date ? $program->start_date->format('Y-m-d\TH:i') : '') }}">
                            <small class="text-muted">Để trống nếu muốn áp dụng ngay khi kích hoạt.</small>
                            @error('start_date')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="end_date" class="form-label fw-bold">Ngày & giờ kết thúc</label>
                            <input type="datetime-local" name="end_date" id="end_date" class="form-control @error('end_date') is-invalid @enderror"
                                   value="{{ old('end_date', $program->end_date ? $program->end_date->format('Y-m-d\TH:i') : '') }}">
                            <small class="text-muted">Hết thời gian này, chương trình sẽ tự động ẩn.</small>
                            @error('end_date')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    {{-- MỨC GIẢM GIÁ & THỨ TỰ --}}
                    <div class="row">
                        @unless ($isBrandPromotion)
                        <div class="col-md-6 mb-3">
                            <label for="discount_percent" class="form-label fw-bold">Mức % giảm giá mặc định của chương trình</label>
                            <div class="input-group">
                                <input type="number" step="0.01" min="0" max="100" name="discount_percent" id="discount_percent"
                                       class="form-control" value="{{ old('discount_percent', $program->discount_percent) }}" placeholder="Ví dụ: 15 hoặc 20">
                                <span class="input-group-text">%</span>
                            </div>
                            <small class="text-muted">Tùy chọn: áp dụng mức giảm này cho các sản phẩm chưa có mức giảm riêng.</small>
                        </div>
                        @endunless

                        <div class="col-md-6 mb-3">
                            <label for="sort_order" class="form-label fw-bold">Thứ tự hiển thị</label>
                            <input type="number" name="sort_order" id="sort_order" class="form-control"
                                   value="{{ old('sort_order', $program->sort_order ?? 0) }}" min="0">
                            <small class="text-muted">Số nhỏ hơn sẽ được ưu tiên hiển thị trước.</small>
                        </div>
                    </div>

                    {{-- BANNER QUẢNG BÁ CHƯƠNG TRÌNH --}}
                    <div class="card mb-3 p-3 bg-light border">
                        <label class="form-label fw-bold"><i class="fas fa-image me-1"></i> Banner quảng bá chương trình (Hiển thị đầu trang)</label>
                        <div class="row align-items-center">
                            @if (!empty($program->banner))
                                <div class="col-md-3 text-center mb-2">
                                    <img src="{{ showImage($program->banner) }}" alt="Banner" class="img-thumbnail" style="max-height: 90px;">
                                    <div class="form-check mt-1">
                                        <input class="form-check-input" type="checkbox" name="remove_banner" value="1" id="remove_banner">
                                        <label class="form-check-label small text-danger" for="remove_banner">Xóa banner này</label>
                                    </div>
                                </div>
                            @endif
                            <div class="{{ !empty($program->banner) ? 'col-md-9' : 'col-12' }}">
                                <input type="file" name="banner" id="banner" class="form-control" accept="image/*">
                                <small class="text-muted d-block mt-1">Định dạng JPG, PNG, WEBP, tối đa 4MB. Tỷ lệ khuyên dùng 1920x400 hoặc 1200x350.</small>

                                <div class="mt-2">
                                    <input type="text" name="banner_url" id="banner_url" class="form-control form-control-sm"
                                           value="{{ old('banner_url', $program->banner_url) }}" placeholder="Link điều hướng khi bấm vào banner (tùy chọn, ví dụ: /danh-muc/nuoc-hoa)">
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- MÔ TẢ --}}
                    <div class="mb-3">
                        <label for="description" class="form-label fw-bold">Mô tả chương trình</label>
                        <textarea name="description" id="description" rows="3" class="form-control"
                                  placeholder="Mô tả ngắn gọn về chương trình ưu đãi...">{{ old('description', $program->description) }}</textarea>
                    </div>

                    {{-- HIỂN THỊ TẠI TRANG CHỦ --}}
                    @if (!$isMonthlySale && !$isBrandPromotion)
                    <div class="mb-3 p-3 bg-light border rounded">
                        <label class="form-label fw-bold d-block mb-2">
                            <i class="fas fa-home text-primary me-1"></i> Hiển thị chương trình trên trang chủ
                        </label>
                        <input type="hidden" name="show_on_home" value="0">
                        <input type="hidden" name="show_on_homepage" value="0">
                        <div class="form-check form-switch fs-6 mb-1">
                            <input class="form-check-input" type="checkbox" role="switch" name="show_on_home" id="show_on_home" value="1"
                                @checked(old('show_on_home', old('show_on_homepage', $program->exists ? ($program->show_on_home ?? $program->show_on_homepage ?? false) : false)))>
                            <label class="form-check-label fw-semibold" for="show_on_home" id="label_show_on_home">
                                {{ old('show_on_home', old('show_on_homepage', $program->exists ? ($program->show_on_home ?? $program->show_on_homepage ?? false) : false)) ? 'BẬT (Hiển thị)' : 'TẮT (Không hiển thị)' }}
                            </label>
                        </div>
                        <ul class="text-muted small mb-0 ps-3 mt-1">
                            <li><strong>BẬT:</strong> Cho phép chương trình xuất hiện trong phần "Ưu đãi theo chương trình" trên trang chủ khi đủ điều kiện (đang hoạt động, trong thời gian hiệu lực, có sản phẩm hợp lệ).</li>
                            <li><strong>TẮT:</strong> Không hiển thị chương trình trên trang chủ (vẫn hiển thị tại trang tổng hợp chương trình ưu đãi nếu đang hoạt động).</li>
                        </ul>
                    </div>
                    @endif

                    @if ($isBrandPromotion)
                    <div class="mb-3 p-3 bg-light border rounded">
                        <input type="hidden" name="show_in_menu" value="0">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" name="show_in_menu" id="show_in_menu" value="1" @checked(old('show_in_menu', $program->exists ? $program->show_in_menu : true))>
                            <label class="form-check-label fw-bold" for="show_in_menu">Hiển thị trên menu Ưu đãi thương hiệu</label>
                        </div>
                        <small class="text-muted">Menu chỉ hiển thị khi ưu đãi còn hiệu lực, đang kích hoạt và có sản phẩm hợp lệ đã gán.</small>
                    </div>
                    @endif

                    {{-- TRẠNG THÁI HIỂN THỊ --}}
                    <div class="mb-3">
                        <label class="form-label fw-bold d-block">Trạng thái kích hoạt</label>
                        <div class="form-check form-check-inline mt-1">
                            <input class="form-check-input" type="radio" name="is_active" id="active_1" value="1"
                                @checked(old('is_active', $program->exists ? $program->is_active : 1) == 1)>
                            <label class="form-check-label text-success fw-bold" for="active_1">
                                <i class="fas fa-check-circle"></i> Kích hoạt (Hiển thị)
                            </label>
                        </div>
                        <div class="form-check form-check-inline mt-1">
                            <input class="form-check-input" type="radio" name="is_active" id="active_0" value="0"
                                @checked(old('is_active', $program->exists ? $program->is_active : 1) == 0)>
                            <label class="form-check-label text-secondary fw-bold" for="active_0">
                                <i class="fas fa-eye-slash"></i> Tắt (Ẩn)
                            </label>
                        </div>
                    </div>
                </div>

                <div class="card-footer d-flex justify-content-end gap-2">
                    <a href="{{ route($sectionIndexRoute) }}" class="btn btn-secondary">Hủy bỏ</a>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> {{ $isBrandPromotion ? ($program->exists ? 'Cập nhật nhãn hàng' : 'Lưu nhãn hàng') : ($program->exists ? 'Cập nhật chương trình' : 'Lưu chương trình') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const selectMonth = document.getElementById('selectMonth');
        const inputYear = document.getElementById('inputYear');
        const inputName = document.getElementById('name');
        const inputStart = document.getElementById('start_date');
        const inputEnd = document.getElementById('end_date');
        const btnAuto = document.getElementById('btnAutoSuggest');

        const switchHome = document.getElementById('show_on_home');
        const labelHome = document.getElementById('label_show_on_home');
        if (switchHome && labelHome) {
            switchHome.addEventListener('change', function () {
                labelHome.textContent = this.checked ? 'BẬT (Hiển thị)' : 'TẮT (Không hiển thị)';
            });
        }

        function autoSuggestData() {
            if (!selectMonth || !inputYear || !inputName || !inputStart || !inputEnd) return;
            const m = parseInt(selectMonth.value, 10);
            const y = parseInt(inputYear.value, 10);
            if (!m || m < 1 || m > 12 || !y || y < 2020 || y > 2099) return;

            // Gợi ý tên nếu ô tên đang trống hoặc đang có định dạng Sale tháng
            if (!inputName.value || inputName.value.startsWith('Siêu ưu đãi Sale tháng')) {
                inputName.value = `Siêu ưu đãi Sale tháng ${m}`;
            }

            // Tự động tính ngày đầu tháng và ngày cuối tháng
            const padMonth = String(m).padStart(2, '0');
            const lastDay = new Date(y, m, 0).getDate();
            const padLastDay = String(lastDay).padStart(2, '0');

            inputStart.value = `${y}-${padMonth}-01T00:00`;
            inputEnd.value = `${y}-${padMonth}-${padLastDay}T23:59`;
        }

        if (btnAuto) {
            btnAuto.addEventListener('click', autoSuggestData);
        }

        if (selectMonth && inputName) {
            selectMonth.addEventListener('change', function () {
                if (!inputName.value || inputName.value.startsWith('Siêu ưu đãi Sale tháng')) {
                    inputName.value = `Siêu ưu đãi Sale tháng ${selectMonth.value}`;
                }
            });
        }
    });
</script>
@endpush

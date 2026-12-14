@extends('backend.layouts.master')

@section('title', 'Cấu hình footer')

@php
    $footerColumn1Links = collect(old('footer_column_1_links', $config->footer_column_1_links ?? []))
        ->filter(fn($link) => is_array($link))
        ->values();
    $footerColumn2Links = collect(old('footer_column_2_links', $config->footer_column_2_links ?? []))
        ->filter(fn($link) => is_array($link))
        ->values();

    if ($footerColumn1Links->isEmpty()) {
        $footerColumn1Links = collect([['label' => '', 'url' => '']]);
    }

    if ($footerColumn2Links->isEmpty()) {
        $footerColumn2Links = collect([['label' => '', 'url' => '']]);
    }

    $defaultServiceSections = collect([
        [
            'name' => 'Olala Home',
            'background_color' => '#f3d3d7',
            'text_color' => '#3a2a2c',
            'image' => null,
            'image_url' => null,
            'link' => null,
        ],
        [
            'name' => 'Sassi',
            'background_color' => '#cf969c',
            'text_color' => '#ffffff',
            'image' => null,
            'image_url' => null,
            'link' => null,
        ],
        [
            'name' => 'DIYOU',
            'background_color' => '#f7e3e5',
            'text_color' => '#2a2a2a',
            'image' => null,
            'image_url' => null,
            'link' => null,
        ],
        [
            'name' => 'Dịch vụ 4',
            'background_color' => '#eeeeee',
            'text_color' => '#222222',
            'image' => null,
            'image_url' => null,
            'link' => null,
        ],
        [
            'name' => 'Dịch vụ 5',
            'background_color' => '#eeeeee',
            'text_color' => '#222222',
            'image' => null,
            'image_url' => null,
            'link' => null,
        ],
        [
            'name' => 'Dịch vụ 6',
            'background_color' => '#eeeeee',
            'text_color' => '#222222',
            'image' => null,
            'image_url' => null,
            'link' => null,
        ],
    ]);

    $serviceSections = collect(old('service_sections', $config->service_sections ?? []))
        ->filter(fn($service) => is_array($service))
        ->values();

    $serviceSections = $defaultServiceSections->map(function ($default, $index) use ($serviceSections) {
        return array_merge($default, $serviceSections[$index] ?? []);
    });

    $serviceImageSrc = function (array $service) {
        if (!empty($service['image_url'])) {
            return $service['image_url'];
        }

        $localImage = $service['image'] ?? ($service['old_image'] ?? null);

        if (!empty($localImage)) {
            return showImage($localImage);
        }

        return null;
    };

    $errorBag = $errors->getBag('default');
    $errorKeys = collect($errorBag->keys());
    $hasExactErrors = fn(array $keys) => collect($keys)->contains(fn($key) => $errorBag->has($key));
    $hasErrorPrefix = fn(string $prefix) => $errorKeys->contains(fn($key) => str_starts_with($key, $prefix));

    $hasColumnOneErrors = $hasErrorPrefix('footer_column_1_');
    $hasColumnTwoErrors = $hasErrorPrefix('footer_column_2_');
    $serviceErrorStates = $defaultServiceSections
        ->keys()
        ->mapWithKeys(fn($index) => [$index => $hasErrorPrefix("service_sections.$index.")])
        ->all();
    $hasServiceErrors = collect($serviceErrorStates)->contains(fn($hasErrors) => $hasErrors);

    $openColumnOne = $hasColumnOneErrors;
    $openColumnTwo = $hasColumnTwoErrors;
    $openServices = $hasServiceErrors;
@endphp

@section('content')
    @include('backend.config.partials.tabs')

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('admin.config.update-footer') }}" method="POST" enctype="multipart/form-data"
        class="footer-config-form">
        @csrf

        <div id="footer-main-accordion">
            <div class="card footer-accordion-card">
                <div class="card-header p-0">
                    <button type="button" class="footer-accordion-toggle" data-bs-toggle="collapse"
                        data-bs-target="#footer-column-one-collapse" aria-expanded="{{ $openColumnOne ? 'true' : 'false' }}"
                        aria-controls="footer-column-one-collapse">
                        <span class="footer-accordion-title">Cột liên kết thứ nhất</span>
                        <span class="footer-accordion-icon" aria-hidden="true">
                            <i class="fas fa-chevron-down"></i>
                            <i class="fas fa-chevron-up"></i>
                        </span>
                    </button>
                </div>
                <div id="footer-column-one-collapse" class="collapse{{ $openColumnOne ? ' show' : '' }}"
                    data-bs-parent="#footer-main-accordion">
                    <div class="card-body">
                        <div class="mb-3">
                            <label for="footer_column_1_title" class="form-label">Tiêu đề cột</label>
                            <input type="text" id="footer_column_1_title" name="footer_column_1_title"
                                class="form-control @error('footer_column_1_title') is-invalid @enderror"
                                value="{{ old('footer_column_1_title', $config->footer_column_1_title ?? '') }}">
                            @error('footer_column_1_title')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div data-footer-links="footer_column_1_links">
                            @foreach ($footerColumn1Links as $index => $link)
                                <div class="row footer-link-row" data-footer-link-row>
                                    <div class="col-md-5 mb-3">
                                        <input type="text" name="footer_column_1_links[{{ $index }}][label]"
                                            class="form-control" value="{{ $link['label'] ?? '' }}"
                                            placeholder="Tên liên kết" data-footer-label>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <input type="text" name="footer_column_1_links[{{ $index }}][url]"
                                            class="form-control" value="{{ $link['url'] ?? '' }}" placeholder="Đường dẫn"
                                            data-footer-url>
                                    </div>
                                    <div class="col-md-1 mb-3">
                                        <button type="button" class="btn btn-danger btn-sm w-100"
                                            data-remove-footer-link>-</button>
                                    </div>
                                </div>
                            @endforeach
                            <button type="button" class="btn btn-success btn-sm" data-add-footer-link>Thêm dòng</button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card footer-accordion-card">
                <div class="card-header p-0">
                    <button type="button" class="footer-accordion-toggle" data-bs-toggle="collapse"
                        data-bs-target="#footer-column-two-collapse"
                        aria-expanded="{{ $openColumnTwo ? 'true' : 'false' }}" aria-controls="footer-column-two-collapse">
                        <span class="footer-accordion-title">Cột liên kết thứ hai</span>
                        <span class="footer-accordion-icon" aria-hidden="true">
                            <i class="fas fa-chevron-down"></i>
                            <i class="fas fa-chevron-up"></i>
                        </span>
                    </button>
                </div>
                <div id="footer-column-two-collapse" class="collapse{{ $openColumnTwo ? ' show' : '' }}"
                    data-bs-parent="#footer-main-accordion">
                    <div class="card-body">
                        <div class="mb-3">
                            <label for="footer_column_2_title" class="form-label">Tiêu đề cột</label>
                            <input type="text" id="footer_column_2_title" name="footer_column_2_title"
                                class="form-control @error('footer_column_2_title') is-invalid @enderror"
                                value="{{ old('footer_column_2_title', $config->footer_column_2_title ?? '') }}">
                            @error('footer_column_2_title')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div data-footer-links="footer_column_2_links">
                            @foreach ($footerColumn2Links as $index => $link)
                                <div class="row footer-link-row" data-footer-link-row>
                                    <div class="col-md-5 mb-3">
                                        <input type="text" name="footer_column_2_links[{{ $index }}][label]"
                                            class="form-control" value="{{ $link['label'] ?? '' }}"
                                            placeholder="Tên liên kết" data-footer-label>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <input type="text" name="footer_column_2_links[{{ $index }}][url]"
                                            class="form-control" value="{{ $link['url'] ?? '' }}" placeholder="Đường dẫn"
                                            data-footer-url>
                                    </div>
                                    <div class="col-md-1 mb-3">
                                        <button type="button" class="btn btn-danger btn-sm w-100"
                                            data-remove-footer-link>-</button>
                                    </div>
                                </div>
                            @endforeach
                            <button type="button" class="btn btn-success btn-sm" data-add-footer-link>Thêm dòng</button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card footer-accordion-card">
                <div class="card-header p-0">
                    <button type="button" class="footer-accordion-toggle" data-bs-toggle="collapse"
                        data-bs-target="#footer-services-collapse" aria-expanded="{{ $openServices ? 'true' : 'false' }}"
                        aria-controls="footer-services-collapse">
                        <span class="footer-accordion-title">Cấu hình Dịch vụ khác</span>
                        <span class="footer-accordion-icon" aria-hidden="true">
                            <i class="fas fa-chevron-down"></i>
                            <i class="fas fa-chevron-up"></i>
                        </span>
                    </button>
                </div>
                <div id="footer-services-collapse" class="collapse{{ $openServices ? ' show' : '' }}"
                    data-bs-parent="#footer-main-accordion">
                    <div class="card-body">
                        <div id="footer-services-accordion" class="footer-services-accordion">
                            @foreach ($serviceSections as $index => $service)
                                @php
                                    $previewSrc = $serviceImageSrc($service);
                                    $serviceName = trim(
                                        (string) old("service_sections.$index.name", $service['name'] ?? ''),
                                    );
                                    $serviceLocalImage = old(
                                        "service_sections.$index.old_image",
                                        $service['image'] ?? ($service['old_image'] ?? ''),
                                    );
                                    $serviceImageUrl = old(
                                        "service_sections.$index.image_url",
                                        $service['image_url'] ?? '',
                                    );
                                    $serviceRemoveImage =
                                        old("service_sections.$index.remove_image", $service['remove_image'] ?? '0') ==
                                        '1';
                                    $serviceHasLocalImage = !empty($serviceLocalImage);
                                    $serviceHasImage =
                                        !empty($serviceImageUrl) || ($serviceHasLocalImage && !$serviceRemoveImage);
                                    $serviceHeading =
                                        'Dịch vụ ' . ($index + 1) . ($serviceName !== '' ? ' — ' . $serviceName : '');
                                    $openService = $serviceErrorStates[$index] ?? false;
                                @endphp
                                <div class="service-config-item" data-service-config-item
                                    data-service-index="{{ $index }}">
                                    <div class="service-accordion-header">
                                        <button type="button" class="footer-accordion-toggle service-accordion-toggle"
                                            data-bs-toggle="collapse"
                                            data-bs-target="#service-collapse-{{ $index }}"
                                            aria-expanded="{{ $openService ? 'true' : 'false' }}"
                                            aria-controls="service-collapse-{{ $index }}">
                                            <span class="service-heading-group">
                                                <span class="footer-accordion-title"
                                                    data-service-title-index="{{ $index }}">
                                                    {{ $serviceHeading }}
                                                </span>
                                                <span class="service-summary"
                                                    data-service-summary-index="{{ $index }}"
                                                    data-has-image="{{ $serviceHasImage ? '1' : '0' }}"
                                                    data-has-local-image="{{ $serviceHasLocalImage ? '1' : '0' }}">
                                                    {{ $serviceHasImage ? 'Có ảnh' : 'Chưa có ảnh' }}
                                                </span>
                                            </span>
                                            <span class="footer-accordion-icon" aria-hidden="true">
                                                <i class="fas fa-chevron-down"></i>
                                                <i class="fas fa-chevron-up"></i>
                                            </span>
                                        </button>
                                    </div>

                                    <div id="service-collapse-{{ $index }}"
                                        class="collapse{{ $openService ? ' show' : '' }}"
                                        data-bs-parent="#footer-services-accordion">
                                        <div class="service-config-body">
                                            <div class="row">
                                                <div class="col-lg-8">
                                                    <div class="row">
                                                        <div class="col-md-6 mb-3">
                                                            <label class="form-label"
                                                                for="service_{{ $index }}_name">Tên dịch vụ</label>
                                                            <input type="text" id="service_{{ $index }}_name"
                                                                name="service_sections[{{ $index }}][name]"
                                                                class="form-control @error("service_sections.$index.name") is-invalid @enderror"
                                                                value="{{ old("service_sections.$index.name", $service['name'] ?? '') }}"
                                                                data-service-name-input>
                                                            @error("service_sections.$index.name")
                                                                <div class="invalid-feedback">{{ $message }}</div>
                                                            @enderror
                                                        </div>

                                                        {{-- <div class="col-md-6 mb-3">
                                                            <label class="form-label"
                                                                for="service_{{ $index }}_background_color">Màu nền
                                                                ô chữ</label>
                                                            <input type="color"
                                                                id="service_{{ $index }}_background_color"
                                                                name="service_sections[{{ $index }}][background_color]"
                                                                class="form-control form-control-color @error("service_sections.$index.background_color") is-invalid @enderror"
                                                                value="{{ old("service_sections.$index.background_color", $service['background_color'] ?? '#ffffff') }}">
                                                            @error("service_sections.$index.background_color")
                                                                <div class="invalid-feedback d-block">{{ $message }}
                                                                </div>
                                                            @enderror
                                                        </div> --}}

                                                        {{-- <div class="col-md-6 mb-3">
                                                            <label class="form-label"
                                                                for="service_{{ $index }}_text_color">Màu
                                                                chữ</label>
                                                            <input type="color"
                                                                id="service_{{ $index }}_text_color"
                                                                name="service_sections[{{ $index }}][text_color]"
                                                                class="form-control form-control-color @error("service_sections.$index.text_color") is-invalid @enderror"
                                                                value="{{ old("service_sections.$index.text_color", $service['text_color'] ?? '#000000') }}">
                                                            @error("service_sections.$index.text_color")
                                                                <div class="invalid-feedback d-block">{{ $message }}
                                                                </div>
                                                            @enderror
                                                        </div> --}}

                                                        <div class="col-md-6 mb-3">
                                                            <label class="form-label"
                                                                for="service_{{ $index }}_link">Link khi bấm vào
                                                                dịch vụ</label>
                                                            <input type="text" id="service_{{ $index }}_link"
                                                                name="service_sections[{{ $index }}][link]"
                                                                class="form-control @error("service_sections.$index.link") is-invalid @enderror"
                                                                value="{{ old("service_sections.$index.link", $service['link'] ?? '') }}"
                                                                placeholder="/duong-dan hoặc https://...">
                                                            @error("service_sections.$index.link")
                                                                <div class="invalid-feedback">{{ $message }}</div>
                                                            @enderror
                                                        </div>

                                                        {{-- <div class="col-md-6 mb-3">
                                                            <label class="form-label"
                                                                for="service_{{ $index }}_image_url">Đường dẫn ảnh bên ngoài</label>
                                                            <input type="url"
                                                                id="service_{{ $index }}_image_url"
                                                                name="service_sections[{{ $index }}][image_url]"
                                                                class="form-control @error("service_sections.$index.image_url") is-invalid @enderror"
                                                                value="{{ old("service_sections.$index.image_url", $service['image_url'] ?? '') }}"
                                                                placeholder="https://example.com/image.jpg"
                                                                data-service-image-url>
                                                            @error("service_sections.$index.image_url")
                                                                <div class="invalid-feedback">{{ $message }}</div>
                                                            @enderror
                                                        </div> --}}

                                                        <div class="col-md-6 mb-3">
                                                            <label class="form-label"
                                                                for="service_{{ $index }}_image_file">Upload ảnh
                                                                mới</label>
                                                            <input type="file"
                                                                id="service_{{ $index }}_image_file"
                                                                name="service_sections[{{ $index }}][image_file]"
                                                                class="form-control @error("service_sections.$index.image_file") is-invalid @enderror"
                                                                accept="image/jpeg,image/png,image/webp"
                                                                data-service-image-file>
                                                            @error("service_sections.$index.image_file")
                                                                <div class="invalid-feedback">{{ $message }}</div>
                                                            @enderror
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="col-lg-4">
                                                    <label class="form-label">Ảnh hiện tại</label>
                                                    <div class="service-config-preview service-image-thumbnail-placeholder"
                                                        data-service-image-preview
                                                        data-initial-image="{{ $previewSrc ?? '' }}">
                                                        <img src="{{ $previewSrc ?? '' }}"
                                                            alt="{{ $serviceName ?: 'Dịch vụ' }}"
                                                            class="service-image-thumbnail js-service-image-preview{{ $previewSrc ? '' : ' d-none' }}"
                                                            data-full-image="{{ $previewSrc ?? '' }}"
                                                            data-service-name="{{ $serviceName ?: 'Dịch vụ ' . ($index + 1) }}"
                                                            data-service-preview-img>
                                                        <span class="{{ $previewSrc ? 'd-none' : '' }}"
                                                            data-service-preview-placeholder>Hình ảnh</span>
                                                    </div>

                                                    <input type="hidden"
                                                        name="service_sections[{{ $index }}][old_image]"
                                                        value="{{ $serviceLocalImage }}">
                                                    <input type="hidden"
                                                        name="service_sections[{{ $index }}][remove_image]"
                                                        value="0">

                                                    <label class="form-check mt-3">
                                                        <input type="checkbox" class="form-check-input"
                                                            name="service_sections[{{ $index }}][remove_image]"
                                                            value="1" @checked($serviceRemoveImage)
                                                            data-service-remove-image>
                                                        <span class="form-check-label">Xóa ảnh hiện tại</span>
                                                    </label>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="footer-action-bar">
            <button type="submit" class="btn btn-primary footer-action-submit">Lưu thay đổi</button>
        </div>
    </form>

    <div class="modal fade" id="serviceImageModal" tabindex="-1" aria-labelledby="serviceImageModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="serviceImageModalLabel">Xem ảnh dịch vụ</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
                </div>
                <div class="modal-body text-center">
                    <img id="serviceImageModalPreview" class="service-image-modal-preview" src=""
                        alt="">
                </div>
            </div>
        </div>
    </div>
@endsection

@push('styles')
    <style>
        .footer-config-form {
            padding-bottom: 18px;
        }

        .footer-accordion-card {
            border: 1px solid #ebedf2;
            border-radius: 6px;
            margin-bottom: 14px;
            overflow: hidden;
        }

        .footer-accordion-toggle {
            align-items: center;
            background: #fff;
            border: 0;
            color: #2a2f35;
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            min-height: 58px;
            padding: 16px 20px;
            text-align: left;
            width: 100%;
        }

        .footer-accordion-toggle:hover,
        .footer-accordion-toggle:focus {
            background: #f8f9fa;
            outline: 0;
        }

        .footer-accordion-title {
            display: block;
            font-size: 16px;
            font-weight: 600;
            line-height: 1.35;
            min-width: 0;
            overflow-wrap: anywhere;
        }

        .footer-accordion-icon {
            color: #6c757d;
            flex: 0 0 auto;
            margin-left: 16px;
        }

        .footer-accordion-toggle .fa-chevron-up {
            display: none;
        }

        .footer-accordion-toggle[aria-expanded="true"] .fa-chevron-down {
            display: none;
        }

        .footer-accordion-toggle[aria-expanded="true"] .fa-chevron-up {
            display: inline-block;
        }

        .collapse {
            transition: height .2s ease;
        }

        .footer-link-row .btn {
            min-height: 38px;
            padding-left: 0;
            padding-right: 0;
        }

        .service-config-item {
            border: 1px solid #ebedf2;
            border-radius: 6px;
            margin-bottom: 14px;
            overflow: hidden;
        }

        .service-config-item:last-child {
            margin-bottom: 0;
        }

        .service-accordion-header {
            background: #fff;
        }

        .service-accordion-toggle {
            min-height: 64px;
            padding: 14px 16px;
        }

        .service-heading-group {
            display: block;
            min-width: 0;
        }

        .service-summary {
            color: #6c757d;
            display: block;
            font-size: 13px;
            line-height: 1.35;
            margin-top: 3px;
            overflow-wrap: anywhere;
        }

        .service-accordion-toggle[aria-expanded="true"] .service-summary {
            display: none;
        }

        .service-config-body {
            border-top: 1px solid #ebedf2;
            padding: 18px;
        }

        .service-config-preview {
            align-items: center;
            background: #f4f4f4;
            border: 1px dashed #d8d8d8;
            border-radius: 6px;
            color: #999;
            display: flex;
            justify-content: center;
            max-width: 100%;
            overflow: hidden;
            width: 210px;
            height: 140px;
        }

        .service-image-thumbnail {
            border: 1px solid #e5e7eb;
            border-radius: 6px;
            cursor: zoom-in;
            display: block;
            height: 140px;
            max-width: 100%;
            object-fit: cover;
            width: 210px;
        }

        .service-config-preview .service-image-thumbnail {
            border: 0;
        }

        .service-image-modal-preview {
            display: block;
            margin: 0 auto;
            max-height: 80vh;
            max-width: 100%;
            object-fit: contain;
        }

        .footer-action-bar {
            align-items: center;
            background: transparent;
            border-top: 0;
            bottom: 12px;
            box-shadow: none;
            display: flex;
            justify-content: flex-end;
            margin-top: 18px;
            padding: 0;
            pointer-events: none;
            position: sticky;
            z-index: 20;
        }

        .footer-action-submit {
            pointer-events: auto;
        }

        @media (max-width: 767px) {
            .footer-accordion-toggle {
                align-items: flex-start;
                padding: 14px 15px;
            }

            .footer-link-row .btn {
                min-width: 44px;
                width: auto !important;
            }

            .service-config-body {
                padding: 15px;
            }

            .service-config-preview,
            .service-image-thumbnail {
                height: 150px;
                max-width: 240px;
                width: 100%;
            }

            .footer-action-bar {
                align-items: stretch;
                bottom: 10px;
            }

            .footer-action-submit {
                width: 100%;
            }
        }
    </style>
@endpush

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            function reindex(container) {
                var field = container.dataset.footerLinks;

                Array.prototype.slice.call(container.querySelectorAll('[data-footer-link-row]')).forEach(function(
                    row, index) {
                    row.querySelector('[data-footer-label]').name = field + '[' + index + '][label]';
                    row.querySelector('[data-footer-url]').name = field + '[' + index + '][url]';
                });
            }

            function createRow(container) {
                var row = document.createElement('div');
                row.className = 'row footer-link-row';
                row.setAttribute('data-footer-link-row', '');
                row.innerHTML =
                    '<div class="col-md-5 mb-3">' +
                    '<input type="text" class="form-control" placeholder="Tên liên kết" data-footer-label>' +
                    '</div>' +
                    '<div class="col-md-6 mb-3">' +
                    '<input type="text" class="form-control" placeholder="Đường dẫn" data-footer-url>' +
                    '</div>' +
                    '<div class="col-md-1 mb-3">' +
                    '<button type="button" class="btn btn-danger btn-sm w-100" data-remove-footer-link>-</button>' +
                    '</div>';

                container.insertBefore(row, container.querySelector('[data-add-footer-link]'));
                reindex(container);
            }

            document.querySelectorAll('[data-footer-links]').forEach(function(container) {
                container.addEventListener('click', function(event) {
                    if (event.target.matches('[data-add-footer-link]')) {
                        createRow(container);
                    }

                    if (event.target.matches('[data-remove-footer-link]')) {
                        var rows = container.querySelectorAll('[data-footer-link-row]');

                        if (rows.length <= 1) {
                            rows[0].querySelector('[data-footer-label]').value = '';
                            rows[0].querySelector('[data-footer-url]').value = '';
                        } else {
                            event.target.closest('[data-footer-link-row]').remove();
                        }

                        reindex(container);
                    }
                });

                reindex(container);
            });

            function syncCollapseToggle(collapseEl, expanded) {
                if (!collapseEl.id) return;

                document.querySelectorAll('[data-bs-target="#' + collapseEl.id + '"]').forEach(function(toggle) {
                    toggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');
                });
            }

            document.querySelectorAll('.collapse').forEach(function(collapseEl) {
                collapseEl.addEventListener('shown.bs.collapse', function() {
                    syncCollapseToggle(collapseEl, true);
                });

                collapseEl.addEventListener('hidden.bs.collapse', function() {
                    syncCollapseToggle(collapseEl, false);
                });
            });

            function getServiceTitle(index, name) {
                var baseTitle = 'Dịch vụ ' + (Number(index) + 1);
                var cleanedName = name ? name.trim() : '';

                return cleanedName ? baseTitle + ' — ' + cleanedName : baseTitle;
            }

            function hasServiceImage(item) {
                var summary = item.querySelector('[data-service-summary-index]');
                var urlInput = item.querySelector('[data-service-image-url]');
                var fileInput = item.querySelector('[data-service-image-file]');
                var removeInput = item.querySelector('[data-service-remove-image]');
                var hasLocalImage = summary && summary.dataset.hasLocalImage === '1';
                var hasUrl = urlInput && urlInput.value.trim().length > 0;
                var hasFile = fileInput && fileInput.files && fileInput.files.length > 0;
                var removesLocalImage = removeInput && removeInput.checked;

                return hasFile || hasUrl || (hasLocalImage && !removesLocalImage);
            }

            function updateServiceHeader(item) {
                var nameInput = item.querySelector('[data-service-name-input]');
                var title = item.querySelector('[data-service-title-index]');
                var summary = item.querySelector('[data-service-summary-index]');
                var previewImg = item.querySelector('[data-service-preview-img]');

                if (title && nameInput) {
                    title.textContent = getServiceTitle(title.dataset.serviceTitleIndex, nameInput.value);
                }

                if (previewImg && title && nameInput) {
                    previewImg.dataset.serviceName = nameInput.value.trim() || ('Dịch vụ ' + (Number(title.dataset
                        .serviceTitleIndex) + 1));
                    previewImg.alt = previewImg.dataset.serviceName;
                }

                if (summary) {
                    var imageText = hasServiceImage(item) ? 'Có ảnh' : 'Chưa có ảnh';

                    summary.textContent = imageText;
                    summary.dataset.hasImage = hasServiceImage(item) ? '1' : '0';
                }
            }

            function syncServicePreview(preview, src) {
                var img = preview.querySelector('[data-service-preview-img]');
                var placeholder = preview.querySelector('[data-service-preview-placeholder]');

                if (!img || !placeholder) return;

                if (!src) {
                    img.classList.add('d-none');
                    placeholder.classList.remove('d-none');
                    img.removeAttribute('src');
                    img.removeAttribute('data-full-image');
                    return;
                }

                img.onload = function() {
                    img.classList.remove('d-none');
                    placeholder.classList.add('d-none');
                    img.dataset.fullImage = src;
                };
                img.onerror = function() {
                    img.classList.add('d-none');
                    placeholder.classList.remove('d-none');
                    img.removeAttribute('data-full-image');
                };
                img.src = src;
            }

            var serviceImageModal = document.getElementById('serviceImageModal');
            var serviceImageModalPreview = document.getElementById('serviceImageModalPreview');
            var serviceImageModalLabel = document.getElementById('serviceImageModalLabel');

            function openServiceImageModal(trigger) {
                if (!serviceImageModal || !serviceImageModalPreview || trigger.classList.contains('d-none')) return;

                var fullImage = trigger.dataset.fullImage || trigger.getAttribute('src');
                var serviceName = trigger.dataset.serviceName || trigger.getAttribute('alt') || 'Dịch vụ';

                if (!fullImage) return;

                serviceImageModalPreview.src = fullImage;
                serviceImageModalPreview.alt = serviceName;

                if (serviceImageModalLabel) {
                    serviceImageModalLabel.textContent = serviceName;
                }

                if (window.bootstrap && bootstrap.Modal) {
                    bootstrap.Modal.getOrCreateInstance(serviceImageModal).show();
                } else if (window.jQuery) {
                    $('#serviceImageModal').modal('show');
                }
            }

            document.addEventListener('click', function(event) {
                var trigger = event.target.closest('.js-service-image-preview');

                if (!trigger) return;

                openServiceImageModal(trigger);
            });

            document.querySelectorAll('[data-service-config-item]').forEach(function(item) {
                var preview = item.querySelector('[data-service-image-preview]');
                var fileInput = item.querySelector('[data-service-image-file]');
                var urlInput = item.querySelector('[data-service-image-url]');
                var nameInput = item.querySelector('[data-service-name-input]');
                var removeInput = item.querySelector('[data-service-remove-image]');

                [nameInput].forEach(function(input) {
                    if (!input) return;

                    input.addEventListener('input', function() {
                        updateServiceHeader(item);
                    });
                });

                if (removeInput) {
                    removeInput.addEventListener('change', function() {
                        updateServiceHeader(item);

                        if (!preview || (fileInput && fileInput.files && fileInput.files.length >
                                0) || (urlInput && urlInput.value.trim())) {
                            return;
                        }

                        syncServicePreview(preview, removeInput.checked ? '' : (preview.dataset
                            .initialImage || ''));
                    });
                }

                if (fileInput && preview) {
                    fileInput.addEventListener('change', function() {
                        var file = fileInput.files && fileInput.files[0] ? fileInput.files[0] :
                            null;

                        updateServiceHeader(item);

                        if (!file) {
                            if (urlInput && urlInput.value.trim()) {
                                syncServicePreview(preview, urlInput.value.trim());
                            } else if (preview.dataset.initialImage && (!removeInput || !removeInput
                                    .checked)) {
                                syncServicePreview(preview, preview.dataset.initialImage);
                            } else {
                                syncServicePreview(preview, '');
                            }

                            return;
                        }

                        var reader = new FileReader();
                        reader.onload = function(event) {
                            syncServicePreview(preview, event.target.result);
                        };
                        reader.readAsDataURL(file);
                    });
                }

                if (urlInput && preview) {
                    urlInput.addEventListener('input', function() {
                        updateServiceHeader(item);

                        if (!fileInput || !fileInput.files || fileInput.files.length === 0) {
                            syncServicePreview(preview, urlInput.value.trim());
                        }
                    });
                }

                updateServiceHeader(item);
            });
        });
    </script>
@endpush

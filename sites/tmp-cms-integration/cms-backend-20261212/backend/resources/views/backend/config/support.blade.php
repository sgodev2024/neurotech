@extends('backend.layouts.master')

@section('title', 'Thông tin hỗ trợ')

@section('content')
    @include('backend.config.partials.tabs')

    <form action="{{ route('admin.config.update-support') }}" method="POST">
        @csrf
        <div class="card">
            <div class="card-body">
                <div id="icon-container">
                    @forelse ($config->support['icon'] ?? [] as $key => $icon)
                        <div class="row form-group">
                            <div class="col-4">
                                <input type="text" value="{{ $icon }}" class="form-control icon-picker"
                                    name="support[icon][]" placeholder="Chọn icon" />
                            </div>
                            <div class="col-7">
                                <input type="text" class="form-control" name="support[content][]"
                                    value="{{ $config->support['content'][$key] ?? '' }}" placeholder="Nội dung" />
                            </div>
                            @if ($loop->first)
                                <button id="add-btn" type="button" class="btn btn-success btn-sm col-1">+</button>
                            @else
                                <button type="button" class="remove-btn btn btn-danger btn-sm col-1">-</button>
                            @endif
                        </div>
                    @empty
                        <div class="row form-group">
                            <div class="col-4">
                                <input type="text" class="form-control icon-picker" name="support[icon][]"
                                    placeholder="Chọn icon" />
                            </div>
                            <div class="col-7">
                                <input type="text" class="form-control" name="support[content][]"
                                    placeholder="Nội dung" />
                            </div>

                            <button id="add-btn" type="button" class="btn btn-success btn-sm col-1">+</button>

                        </div>
                    @endforelse

                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <div class="mb-3">
                    <label for="">Tiêu đề</label>
                    <input type="text" name="introduct_title" class="form-control"
                        value="{{ $config->introduct_title }}">
                </div>

                <!-- Phần Điện thoại -->
                <label for="">Điện thoại</label>
                <div class="phone-container">
                    @forelse ($config->introduction['phone'] ?? [] as $key => $phone)
                        <div class="row">
                            <div class="col-lg-6 mb-3">
                                <input type="text" name="introduction[phone][]" class="form-control"
                                    value="{{ $phone }}" placeholder="Số điện thoại">
                            </div>

                            <div class="col-lg-5 mb-3">
                                <input type="text" name="introduction[facility][]" class="form-control"
                                    value="{{ $config->introduction['facility'][$key] ?? '' }}" placeholder="Cơ sở">
                            </div>

                            <div class="col-lg-1 mb-3">
                                @if ($key > 0)
                                    <button type="button" class="btn btn-danger btn-sm remove-row">-</button>
                                @else
                                    <button type="button" class="btn btn-success btn-sm add-phone">+</button>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="row">
                            <div class="col-lg-6 mb-3">
                                <input type="text" name="introduction[phone][]" class="form-control" value=""
                                    placeholder="Số điện thoại">
                            </div>

                            <div class="col-lg-5 mb-3">
                                <input type="text" name="introduction[facility][]" class="form-control" value=""
                                    placeholder="Cơ sở">
                            </div>

                            <div class="col-lg-1 mb-3">
                                <button type="button" class="btn btn-success btn-sm add-phone">+</button>
                            </div>
                        </div>
                    @endforelse
                </div>

                <!-- Phần Địa chỉ -->
                <label for="">Địa chỉ</label>
                <div class="address-container">
                    @forelse ($config->introduction['address'] ?? [] as $keyS => $address)
                        <div class="row">
                            <div class="col-lg-11 mb-3">
                                <input type="text" name="introduction[address][]" class="form-control"
                                    value="{{ $address }}" placeholder="Địa chỉ">
                            </div>

                            <div class="col-lg-1 mb-3">
                                @if ($keyS > 0)
                                    <button type="button" class="btn btn-danger btn-sm remove-row">-</button>
                                @else
                                    <button type="button" class="btn btn-success btn-sm add-address">+</button>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="row">
                            <div class="col-lg-11 mb-3">
                                <input type="text" name="introduction[address][]" class="form-control" value=""
                                    placeholder="Địa chỉ">
                            </div>

                            <div class="col-lg-1 mb-3">
                                <button type="button" class="btn btn-success btn-sm add-address">+</button>
                            </div>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>



        <button class="btn btn-primary">Lưu thay đổi</button>
    </form>
@endsection


@push('scripts')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/fontawesome-iconpicker/3.2.0/js/fontawesome-iconpicker.min.js">
    </script>
    <script>
        $(document).ready(function() {
            // Thêm dòng mới cho Điện thoại
            $(document).on('click', '.add-phone', function() {
                var newRow = `
            <div class="row">
                <div class="col-lg-6 mb-3">
                    <input type="text" name="introduction[phone][]" class="form-control" value="" placeholder="Số điện thoại">
                </div>
                <div class="col-lg-5 mb-3">
                    <input type="text" name="introduction[facility][]" class="form-control" value="" placeholder="Cơ sở">
                </div>
                <div class="col-lg-1 mb-3">
                    <button type="button" class="btn btn-sm btn-danger remove-row">-</button>
                </div>
            </div>
        `;
                $(this).closest('.phone-container').append(newRow);
            });

            // Thêm dòng mới cho Địa chỉ
            $(document).on('click', '.add-address', function() {
                var newRow = `
            <div class="row">
                <div class="col-lg-11 mb-3">
                    <input type="text" name="introduction[address][]" class="form-control" value="" placeholder="Địa chỉ">
                </div>
                <div class="col-lg-1 mb-3">
                    <button type="button" class="btn btn-sm btn-danger remove-row">-</button>
                </div>
            </div>
        `;
                $(this).closest('.address-container').append(newRow);
            });

            // Xóa dòng input (Điện thoại & Địa chỉ)
            $(document).on('click', '.remove-row', function() {
                $(this).closest('.row').remove();
            });
        });


        $(".icon-picker").iconpicker();

        // Khi bấm "Thêm"
        $("#add-btn").click(function() {
            let newRow = `
        <div class="row form-group">
            <div class="col-4">
                <input name="support[icon][]" type="text" class="form-control icon-picker" placeholder="Chọn icon" />
            </div>
            <div class="col-7">
                <input type="text" name="support[content][]" class="form-control" placeholder="Nội dung" />
            </div>
            <button class="remove-btn btn btn-danger btn-sm col-1">-</button>
        </div>
    `;

            $("#icon-container").append(newRow);

            // Khởi tạo Icon Picker cho input mới
            $(".icon-picker").iconpicker();
        });

        // Khi bấm "-" để xóa
        $(document).on("click", ".remove-btn", function() {
            $(this).closest(".form-group").remove();
        });
    </script>
@endpush

@push('styles')
    <link href="https://cdnjs.cloudflare.com/ajax/libs/fontawesome-iconpicker/3.2.0/css/fontawesome-iconpicker.min.css"
        rel="stylesheet" />

    <style>
        .iconpicker-popover.popover {
            z-index: 1000;
            width: 333px !important;
        }

        .fade:not(.show) {
            opacity: 1 !important;
        }
    </style>
@endpush

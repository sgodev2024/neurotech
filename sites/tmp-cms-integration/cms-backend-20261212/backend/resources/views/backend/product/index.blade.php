@extends('backend.layouts.master')

@section('title', 'Danh sách sản phẩm')

@section('content')
    <div class="card">
        <div class="card-header d-flex justify-content-between">
            <h4 class="card-title">Danh sách sản phẩm</h4>
            <div class="card-tools">
                {{-- <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#exampleModal">
                    Import
                </button> --}}
                <a href="{{ route('admin.product.add') }}" class="btn btn-primary btn-sm">Thêm mới sản phẩm (+)</a>
            </div>
        </div>
        <div class="card-body">
            @include('backend.product.filters')
            {{-- <div class="table-responsive"> --}}
                <table id="myTable" class="display" style="width:100%">
                    <thead>
                        <th></th>
                        <th><input type="checkbox" id="selectAll" /></th>
                        <th>TÊN</th>
                        <th>XUẤT BẢN</th><th>NỔI BẬT</th>
                        <th>SỐ LƯỢNG</th>
                        <th>GIÁ NHẬP (VND)</th>
                        <th>GIÁ NIÊM YẾT (VND)</th>
                        <th>GIÁ SAU KHUYẾN MÃI (VND)</th>
                        <th>DANH MỤC</th>
                        <th>LƯỢT XEM</th>
                    </thead>
                </table>
            {{-- </div> --}}
        </div>
    </div>

    <div class="modal fade" id="exampleModal" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <form action="{{ route('admin.product.import-data') }}" method="post" enctype="multipart/form-data">
                @csrf
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="exampleModalLabel">Import sản phẩm</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <input type="file" name="file" id="file" class="form-control" required>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Đóng</button>
                        <button type="submit" class="btn btn-primary btn-sm">Lưu thay đổi</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection


@push('scripts')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>
    <script src="https://cdn.datatables.net/2.1.8/js/dataTables.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.14.5/dist/sweetalert2.all.min.js"></script>
    @include('backend.product.columns')

    <script>
        function extractPrice(priceString) {
            return priceString.split(' ')[0];
        }

        $(document).on('input', '#price, #discount_value', function() {
            let value = $(this).val().replace(/\D/g, ''); // Chỉ lấy số
            if (value === '') {
                $(this).val('');
                return;
            }
            value = value.replace(/\B(?=(\d{3})+(?!\d))/g, "."); // Thêm dấu .
            $(this).val(value);
        });

        function format(d) {
            // Tạo một thẻ div tạm để xử lý chuỗi HTML
            // var tempDiv = $('<div>').html(d.name);
            // var nameText = tempDiv.find('strong').text();
            let price = extractPrice(d.price);
            let imgae = "{{ env('APP_URL') }}" + '/storage/' + d.image


            return `
                <form id="editProductForm" enctype="multipart/form-data">
                    <div class="row">

                        <div class="mb-3 col-2">
                            <label for="image" class="form-label">Ảnh danh mục</label>
                            <img class="img-fluid img-thumbnail w-100" id="show_image" style="cursor: pointer"
                            src="${imgae}" alt=""
                            onclick="document.getElementById('logo').click();">
                            <input type="file" name="image" id="logo" class="form-control d-none"
                                accept="image/*" onchange="previewImage(event, 'show_image')">
                        </div>

                        <div class="col-10">
                            <div class="row">
                                <div class="mb-3 col-12">
                                    <label for="name" class="form-label">Tên sản phẩm</label>
                                    <input type="text" name="name" class="form-control" id="name" value="${d.name}">
                                </div>
                                <div class="mb-3 col-3">
                                    <label for="price" class="form-label">Giá niêm yết</label>
                                    <input type="text" name="price" class="form-control" id="price" value="${price}">
                                </div>
                                <div class="mb-3 col-3">
                                    <label for="quantity" class="form-label">Số lượng</label>
                                    <input type="number" name="quantity" class="form-control" id="quantity" value="${d.quantity}">
                                </div>
                                <div class="mb-3 col-3">
                                    <label for="discount_value" class="form-label">Giá khuyến mãi / %</label>
                                    <input type="text" class="form-control" name="discount_value" id="discount_value" value="${d.discount_value && parseFloat(d.discount_value) > 0 ? (d.discount_type === 'percentage' && parseFloat(d.discount_value) === parseInt(d.discount_value, 10) ? parseInt(d.discount_value, 10) : parseFloat(d.discount_value).toLocaleString('vi-VN')) : ''}">
                                </div>
                                <div class="mb-3 col-3">
                                    <label for="discount_type" class="form-label">Loại giảm giá</label>
                                    <select class="form-select" id="discount_type" name="discount_type">
                                        <option value="percentage" ${d.discount_type === 'percentage' ? 'selected' : ''}>Giảm %</option>
                                        <option value="amount" ${d.discount_type === 'amount' ? 'selected' : ''}>Giá khuyến mãi cố định</option>
                                    </select>

                                </div>
                                <div class="mb-3">
                                    <button type="submit" class="btn btn-primary btn-sm">Cập nhật</button>
                                    <button type="button" class="btn btn-secondary btn-sm" id="cancelEditBtn">Hủy</button>
                                </div>
                            </div>
                        </div>


                    </div>

                </form>
            `;
        }


        $(document).ready(function() {
            const api = '{{ route('admin.product.index') }}'

            dataTables(api, columns, 'SgoProduct', false, true)

            handleDestroy()

            // $(document).on('click', '.fas.fa-pen-alt', function() {
            //     // Đặt lại các ô khác về trạng thái ban đầu
            //     $('.price-input').each(function() {
            //         const originalPrice = $(this).val() + ' VND';
            //         const penIcon = '<i class="fas fa-pen-alt ms-2 pointer"></i>';
            //         $(this).closest('td').html(originalPrice + penIcon);
            //     });

            //     let id = $(this).data('id');

            //     // Lấy giá trị của giá sản phẩm
            //     const currentPrice = $(this).closest('td').text().trim().replace(' VND', '');

            //     // Tạo ô input cho giá sản phẩm
            //     const inputField =
            //         `<input type="text" class="form-control price-input" data-id="${id}" inputmode="numeric" value="${currentPrice}" />`;

            //     // Thay thế giá trị hiện tại bằng ô input
            //     $(this).closest('td').html(inputField);

            //     // Đặt focus vào ô input
            //     $(this).closest('td').find('.price-input').focus();
            // });

            function formattedNumber(number) {
                return parseInt(number.replaceAll('.', ''), 10);
            }


            $(document).on({
                input: function() {
                    let input = $(this);
                    let value = input.val().replace(/\D/g, ''); // Loại bỏ tất cả ký tự không phải số
                    value = value.replace(/\B(?=(\d{3})+(?!\d))/g, '.'); // Thêm dấu chấm định dạng
                    input.val(value); // Gán lại giá trị đã định dạng
                },
                keydown: function(e) {
                    if (e.key === 'Enter') {
                        const input = $(this);
                        const newPrice = input.val().trim(); // Lấy giá trị mới từ ô input
                        const productId = input.data('id'); // Giả sử `tr` có data-id là id của sản phẩm

                        // Gọi API để cập nhật giá
                        $.ajax({
                            url: "{{ route('admin.product.handle-change-price', ':id') }}"
                                .replace(
                                    ':id',
                                    productId), // Thay bằng URL API của bạn
                            type: 'POST',
                            data: {
                                price: formattedNumber(newPrice)
                            },
                            success: function(response) {
                                if (response.status) {
                                    // Cập nhật lại giá trị trong ô
                                    const penIcon =
                                        `<i class="fas fa-pen-alt ms-2 pointer" data-id="${productId}"></i>`;
                                    input.closest('td').html(response.price + penIcon);
                                } else {
                                    alert('Cập nhật giá không thành công!');
                                    alert(response.message)
                                    const penIcon =
                                        `<i class="fas fa-pen-alt ms-2 pointer" data-id="${productId}"></i>`;
                                    input.closest('td').html(response.price + penIcon);
                                }
                            },
                            error: function() {
                                alert('Có lỗi xảy ra khi cập nhật giá!');
                            }
                        });
                    }
                }
            }, '.price-input');
        })
    </script>
@endpush

@push('styles')
    <link href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.datatables.net/2.1.8/css/dataTables.dataTables.css" />
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11.14.5/dist/sweetalert2.min.css" rel="stylesheet">

    <style>
        .product-controls{padding:20px;margin-bottom:22px;background:#f8fafc;border:1px solid #e5eaf1;border-radius:8px;}
        .product-controls label{display:block;font-size:13px;font-weight:600;color:#34445c;margin-bottom:8px;}
        .product-controls-top{display:grid;grid-template-columns:minmax(240px,1fr) auto;gap:24px;align-items:end;padding-bottom:18px;margin-bottom:18px;border-bottom:1px solid #e5eaf1;}
        .product-search-field{max-width:560px;min-width:0;}
        .product-search-host{position:relative;}
        .product-search-host>svg{position:absolute;left:14px;top:50%;transform:translateY(-50%);color:#7b8aa0;pointer-events:none;}
        .product-search-host .dt-search{margin:0!important;}
        .product-search-host input.dt-input{height:42px;width:100%;margin:0;padding:9px 14px 9px 42px;border:1px solid #d5dde8;border-radius:6px;background:#fff;font-size:14px;}
        .product-page-size{display:flex;align-items:center;gap:10px;height:42px;color:#697a90;font-size:13px;white-space:nowrap;}
        .product-page-size .dt-length{margin:0;}
        .product-page-size select.dt-input{height:42px;min-width:76px;border:1px solid #d5dde8;border-radius:6px;background:#fff;font-size:14px;}
        .product-filter-grid{display:grid;grid-template-columns:minmax(180px,1.35fr) minmax(150px,1fr) minmax(145px,1fr) minmax(145px,1fr) auto;gap:14px;align-items:start;}
        .product-filter-field{min-width:0;}
        .product-controls .form-select{height:42px;border-color:#d5dde8;border-radius:6px;background-color:#fff;font-size:13px;padding:8px 30px 8px 12px;}
        .product-controls .select2-container{max-width:100%;}
        .product-controls .select2-selection--single{height:42px;border:1px solid #d5dde8;border-radius:6px;}
        .product-controls .select2-selection--single .select2-selection__rendered{line-height:40px;padding-left:12px;font-size:13px;color:#33445c;}
        .product-controls .select2-selection--single .select2-selection__arrow{height:40px;right:6px;}
        .product-reset{display:inline-flex;align-items:center;justify-content:center;gap:7px;height:42px;margin-top:27px;padding:9px 14px;font-size:13px;white-space:nowrap;background:#fff;}
        #product-bulk-host #actionDiv{margin-top:18px;padding-top:16px;border-top:1px solid #e5eaf1;}
        #myTable_wrapper .product-default-controls{display:none;}
        @media(max-width:1199px){.product-filter-grid{grid-template-columns:repeat(2,minmax(0,1fr));}.product-reset{margin-top:0;justify-self:start;}}
        @media(max-width:575px){.product-controls{padding:14px;}.product-controls-top{grid-template-columns:1fr;gap:14px;}.product-search-field{max-width:none;}.product-filter-grid{grid-template-columns:1fr;}.product-reset{width:100%;}}
    </style>
@endpush

@push('scripts')
<script>jQuery(function($){$(document).on('change','.product-featured-toggle',function(){const input=this;const checked=input.checked;input.disabled=true;$.ajax({url:'{{ route('admin.product.featured','__id__') }}'.replace('__id__',input.dataset.id),method:'POST',data:{is_featured:checked?1:0},error:function(xhr){input.checked=!checked;alert(xhr.responseJSON?.message||'Không lưu được sản phẩm nổi bật.')},complete:function(){input.disabled=false}})});});</script>
@endpush


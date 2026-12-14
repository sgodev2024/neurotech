@extends('backend.layouts.master')
@section('title', 'Cấu hình thanh toán')

@section('content')

    <form action="{{ route('admin.config.config-transfer-payment') }}" method="post" enctype="multipart/form-data">
        @csrf
        <input type="hidden" name="id" value="{{ $config->id }}">

        @if ($errors->any())
            <div class="alert alert-danger mb-3">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="card">
            <div class="card-body">

                <div class="form-group mb-3">
                    <label for="" class="form-label">Tiêu đề</label>
                    <input type="text" class="form-control" name="name" value="{{ $config->name }}">
                </div>

                <div class="form-group mb-3">
                    <label for="" class="form-label">Mô tả</label>
                    <textarea name="description" id="" cols="30" rows="3" class="form-control">{{ $config->description }}</textarea>
                </div>

                <div class="form-group mb-4">
                    <label class="form-label fw-bold">QR Code thanh toán</label>
                    @php
                        $currentQr = $config->qr_code ?? ($config->account_details['qr_code'] ?? null);
                        $hasQr = $currentQr && \Illuminate\Support\Facades\Storage::disk('public')->exists($currentQr);
                    @endphp
                    <div class="d-flex align-items-start gap-3 flex-wrap">
                        <div class="border rounded p-2 text-center bg-light" style="width: 180px; min-height: 180px; display:flex; flex-direction:column; align-items:center; justify-content:center;">
                            <img id="qr_preview"
                                 src="{{ $hasQr ? showImage($currentQr) : asset('backend/assets/img/image-default.jpg') }}"
                                 alt="QR Code thanh toán"
                                 class="img-fluid rounded"
                                 style="max-width: 100%; max-height: 150px; object-fit: contain; cursor: pointer;"
                                 onclick="document.getElementById('qr_code_file').click();">
                            <span id="qr_status_text" class="text-muted small mt-1">
                                {{ $hasQr ? 'Ảnh QR Code hiện tại' : 'Chưa có ảnh QR Code' }}
                            </span>
                        </div>
                        <div class="d-flex flex-column gap-2" style="max-width: 440px;">
                            <input type="file"
                                   id="qr_code_file"
                                   name="qr_code"
                                   class="form-control d-none @error('qr_code') is-invalid @enderror"
                                   accept="image/png,image/jpeg,image/jpg,image/webp">
                            <input type="hidden" name="delete_qr_code" id="delete_qr_code" value="0">

                            <div>
                                <button type="button" class="btn btn-outline-primary btn-sm" id="btn_choose_qr" onclick="document.getElementById('qr_code_file').click();">
                                    <i class="fas fa-upload me-1"></i> {{ $hasQr ? 'Thay đổi ảnh' : 'Chọn ảnh QR' }}
                                </button>
                                <button type="button" id="btn_delete_qr" class="btn btn-outline-danger btn-sm {{ $hasQr ? '' : 'd-none' }}" onclick="removeQrCode()">
                                    <i class="fas fa-trash me-1"></i> Xóa ảnh
                                </button>
                            </div>
                            <small class="text-muted">
                                Hỗ trợ tải lên ảnh: PNG, JPG, JPEG, WEBP. Dung lượng tối đa: 2MB. Mã QR này sẽ hiển thị cho khách hàng quét khi thanh toán đơn hàng bằng chuyển khoản.
                            </small>
                            <div id="qr_client_error" class="text-danger small mt-1 d-none"></div>
                            @error('qr_code')
                                <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>

                <div class="form-group mb-3">
                    <table class="table table-bordered table-striped table-hover">
                        <thead>
                            <tr>
                                <th>Tên tài khoản</th>
                                <th>Số tài khoản</th>
                                <th>Tên ngân hàng</th>
                                <th>Hành động</th>
                            </tr>
                        </thead>

                        <tbody>
                            @php
                                $accountDetails = $config->account_details ?? [
                                    'account_name' => [],
                                    'account_number' => [],
                                    'bank_code' => [],
                                ];
                            @endphp

                            @foreach ($accountDetails['account_name'] as $keys => $account_name)
                                <tr>
                                    <td style="width: 25%">
                                        <input class="form-control" type="text" name="account_details[account_name][]"
                                            value="{{ $account_name }}">
                                    </td>
                                    <td style="width: 30%">
                                        <input class="form-control" type="text" name="account_details[account_number][]"
                                            value="{{ $accountDetails['account_number'][$keys] ?? '' }}">
                                    </td>
                                    <td>
                                        <select class="form-control select-bank" name="account_details[bank_code][]">
                                            @foreach ($banks as $key => $item)
                                                <option @selected((string)$key === (string)($accountDetails['bank_code'][$keys] ?? '')) value="{{ $key }}">
                                                    {{ $item }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td style="width: 11%">
                                        <button type="button" class="btn btn-danger btn-sm btn-delete">Xóa</button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>

                        <tfoot>
                            <tr>
                                <td colspan="4">
                                    <button type="button" class="btn btn-success btn-sm">+ Thêm tài khoản</button>
                                </td>
                            </tr>
                        </tfoot>

                    </table>
                </div>
            </div>
        </div>

        <button class="btn btn-primary btn-sm">Lưu thay đổi</button>
    </form>
@endsection

@push('styles')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/css/select2.min.css" rel="stylesheet">
@endpush

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/js/select2.min.js"></script>
    <script>
        var banks = @json($banks);

        function generateBankOptions(selectedBin = '') {
            let options = `<option value="" selected disabled>Chọn ngân hàng</option>`;
            Object.entries(banks).forEach(([bin, name]) => {
                let selected = (bin === selectedBin) ? 'selected' : '';
                options += `<option value="${bin}" ${selected}>${name}</option>`;
            });
            return options;
        }

        initSelect2();
        updateBankOptions();

        function initSelect2() {
            $(".select-bank").not(".select2-hidden-accessible").select2({
                placeholder: "Chọn ngân hàng",
                allowClear: true,
                width: '100%',
            }).on('change', function() {
                updateBankOptions();
            });
        }

        function updateBankOptions() {
            const selected=$('.select-bank').map(function(){return $(this).val()}).get().filter(Boolean);
            $('.select-bank').each(function(){const current=$(this).val();$(this).find('option').each(function(){this.disabled=Boolean(this.value&&this.value!==current&&selected.includes(this.value));});});
        }

        $(".btn-success").click(function() {
            let newRow = `
        <tr>
            <td style="width: 25%"><input class="form-control" type="text" name="account_details[account_name][]"></td>
            <td style="width: 30%"><input class="form-control" type="text" name="account_details[account_number][]"></td>
            <td>
                <select class="form-control select-bank" name="account_details[bank_code][]">
                    ${generateBankOptions()}
                </select>
            </td>
            <td style="width: 11%"><button type="button" class="btn btn-danger btn-sm btn-delete">Xóa</button></td>
        </tr>
    `;
            $("tbody").append(newRow);
            initSelect2();
        });

        $(document).on("click", ".btn-delete", function() {
            if ($("tbody tr").length > 1) {
                $(this).closest("tr").remove();
                updateBankOptions();
            } else {
                alert("Phải có ít nhất một hàng!");
            }
        });

        // Xử lý xem trước và xóa ảnh QR Code
        const defaultPlaceholder = '{{ asset("backend/assets/img/image-default.jpg") }}';

        function previewQrImage(e) {
            const file = e.target.files[0];
            const errorEl = document.getElementById('qr_client_error');
            if (errorEl) {
                errorEl.classList.add('d-none');
                errorEl.textContent = '';
            }

            if (!file) return;

            // Kiểm tra dung lượng (2MB)
            if (file.size > 2 * 1024 * 1024) {
                if (errorEl) {
                    errorEl.textContent = 'Dung lượng ảnh tối đa là 2MB. Vui lòng chọn ảnh nhỏ hơn.';
                    errorEl.classList.remove('d-none');
                } else {
                    alert('Dung lượng ảnh tối đa là 2MB. Vui lòng chọn ảnh nhỏ hơn.');
                }
                e.target.value = '';
                return;
            }

            // Kiểm tra định dạng hợp lệ
            const validTypes = ['image/png', 'image/jpeg', 'image/jpg', 'image/webp'];
            if (!validTypes.includes(file.type)) {
                if (errorEl) {
                    errorEl.textContent = 'Định dạng ảnh không hợp lệ. Chỉ chấp nhận PNG, JPG, JPEG hoặc WEBP.';
                    errorEl.classList.remove('d-none');
                } else {
                    alert('Định dạng ảnh không hợp lệ. Chỉ chấp nhận PNG, JPG, JPEG hoặc WEBP.');
                }
                e.target.value = '';
                return;
            }

            const reader = new FileReader();
            reader.onload = function(evt) {
                document.getElementById('qr_preview').src = evt.target.result;
                document.getElementById('qr_status_text').textContent = 'Ảnh mới đã chọn (chưa lưu)';
                document.getElementById('btn_delete_qr')?.classList.remove('d-none');
                document.getElementById('btn_choose_qr').innerHTML = '<i class="fas fa-upload me-1"></i> Thay đổi ảnh';
                document.getElementById('delete_qr_code').value = '0';
            };
            reader.readAsDataURL(file);
        }

        function removeQrCode() {
            if (confirm('Bạn có chắc chắn muốn xóa ảnh QR Code này?')) {
                document.getElementById('qr_code_file').value = '';
                document.getElementById('delete_qr_code').value = '1';
                document.getElementById('qr_preview').src = defaultPlaceholder;
                document.getElementById('qr_status_text').textContent = 'Đã chọn xóa ảnh QR Code';
                document.getElementById('btn_delete_qr')?.classList.add('d-none');
                document.getElementById('btn_choose_qr').innerHTML = '<i class="fas fa-upload me-1"></i> Chọn ảnh QR';
                const errorEl = document.getElementById('qr_client_error');
                if (errorEl) {
                    errorEl.classList.add('d-none');
                    errorEl.textContent = '';
                }
            }
        }

        document.getElementById('qr_code_file')?.addEventListener('change', previewQrImage);
    </script>
@endpush

@extends('backend.layouts.master')

@section('title', 'Cấu hình SMTP gửi thông báo đơn hàng')

@section('content')
@include('backend.config.partials.tabs')

<div class="row">
    <!-- Cột trái: Form cấu hình SMTP -->
    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-header bg-white py-3">
                <h5 class="card-title mb-0 fw-bold text-primary">
                    <i class="fas fa-envelope-open-text me-2"></i> Cấu hình SMTP gửi thông báo đơn hàng
                </h5>
            </div>
            <div class="card-body">
                <form action="{{ route('admin.config.update-smtp') }}" method="POST" id="smtpForm">
                    @csrf

                    <!-- Bật/Tắt gửi thông báo -->
                    <div class="card bg-light border-0 mb-4">
                        <div class="card-body p-3">
                            <div class="form-check form-switch fs-6 d-flex align-items-center gap-2">
                                <input class="form-check-input" type="checkbox" role="switch"
                                       id="notify_new_order" name="notify_new_order" value="1"
                                       {{ !empty($smtp['notify_new_order']) ? 'checked' : '' }} style="width: 2.5em; height: 1.3em;">
                                <label class="form-check-label fw-bold text-dark ms-2" for="notify_new_order">
                                    Bật tính năng gửi email thông báo cho quản trị viên khi có đơn hàng mới
                                </label>
                            </div>
                            <small class="text-muted d-block mt-1 ps-4">
                                Khi khách hàng hoàn tất đặt hàng trên website, hệ thống sẽ tự động gửi email chi tiết đơn hàng về Gmail của bạn.
                            </small>
                        </div>
                    </div>

                    <!-- Email nhận thông báo của Admin -->
                    <div class="mb-4">
                        <label for="admin_email" class="form-label fw-bold">
                            Email nhận thông báo đơn hàng mới (Gmail quản trị) <span class="text-danger">*</span>
                        </label>
                        <input type="text" id="admin_email" name="admin_email"
                               class="form-control @error('admin_email') is-invalid @enderror"
                               placeholder="VD: banmaigroupvn@gmail.com (hoặc nhiều email cách nhau bằng dấu phẩy)"
                               value="{{ old('admin_email', $smtp['admin_email'] ?? '') }}" required>
                        <small class="text-muted">
                            Hệ thống sẽ gửi thông báo đơn hàng mới về email này. Có thể nhập nhiều email phân cách bằng dấu phẩy (,).
                        </small>
                        @error('admin_email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <hr class="my-4">
                    <h6 class="fw-bold mb-3 text-secondary">
                        <i class="fas fa-server me-1"></i> Thông số máy chủ SMTP
                    </h6>

                    <div class="row">
                        <!-- Mail Mailer -->
                        <div class="col-md-6 mb-3">
                            <label for="mail_mailer" class="form-label fw-bold">Trình gửi mail (Mailer)</label>
                            <input type="text" id="mail_mailer" name="mail_mailer"
                                   class="form-control @error('mail_mailer') is-invalid @enderror"
                                   value="{{ old('mail_mailer', $smtp['mail_mailer'] ?? 'smtp') }}" required readonly>
                            @error('mail_mailer')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Mail Host -->
                        <div class="col-md-6 mb-3">
                            <label for="mail_host" class="form-label fw-bold">Máy chủ SMTP (Host) <span class="text-danger">*</span></label>
                            <input type="text" id="mail_host" name="mail_host"
                                   class="form-control @error('mail_host') is-invalid @enderror"
                                   placeholder="VD: smtp.gmail.com"
                                   value="{{ old('mail_host', $smtp['mail_host'] ?? 'smtp.gmail.com') }}" required>
                            @error('mail_host')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Mail Port -->
                        <div class="col-md-6 mb-3">
                            <label for="mail_port" class="form-label fw-bold">Cổng SMTP (Port) <span class="text-danger">*</span></label>
                            <input type="number" id="mail_port" name="mail_port"
                                   class="form-control @error('mail_port') is-invalid @enderror"
                                   placeholder="587 hoặc 465"
                                   value="{{ old('mail_port', $smtp['mail_port'] ?? '587') }}" required>
                            @error('mail_port')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Mail Encryption -->
                        <div class="col-md-6 mb-3">
                            <label for="mail_encryption" class="form-label fw-bold">Giao thức mã hóa (Encryption)</label>
                            <select id="mail_encryption" name="mail_encryption" class="form-select @error('mail_encryption') is-invalid @enderror">
                                <option value="tls" {{ old('mail_encryption', $smtp['mail_encryption'] ?? 'tls') == 'tls' ? 'selected' : '' }}>TLS (Khuyến nghị - Port 587)</option>
                                <option value="ssl" {{ old('mail_encryption', $smtp['mail_encryption'] ?? '') == 'ssl' ? 'selected' : '' }}>SSL (Port 465)</option>
                                <option value="none" {{ old('mail_encryption', $smtp['mail_encryption'] ?? '') == 'none' ? 'selected' : '' }}>Không mã hóa</option>
                            </select>
                            @error('mail_encryption')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="row">
                        <!-- Mail Username -->
                        <div class="col-md-6 mb-3">
                            <label for="mail_username" class="form-label fw-bold">Tài khoản gửi / Gmail (Username) <span class="text-danger">*</span></label>
                            <input type="text" id="mail_username" name="mail_username"
                                   class="form-control @error('mail_username') is-invalid @enderror"
                                   placeholder="VD: your-gmail@gmail.com"
                                   value="{{ old('mail_username', $smtp['mail_username'] ?? '') }}" required>
                            @error('mail_username')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Mail Password (App Password) -->
                        <div class="col-md-6 mb-3">
                            <label for="mail_password" class="form-label fw-bold">
                                Mật khẩu ứng dụng Gmail (App Password) <span class="text-danger">*</span>
                            </label>
                            <div class="input-group">
                                <input type="password" id="mail_password" name="mail_password"
                                       class="form-control @error('mail_password') is-invalid @enderror"
                                       placeholder="{{ !empty($smtp['mail_password']) ? '•••••••••••••••• (Đã lưu mật khẩu)' : 'Mật khẩu ứng dụng 16 ký tự' }}"
                                       autocomplete="new-password">
                                <button class="btn btn-outline-secondary" type="button" id="togglePasswordBtn" onclick="togglePasswordVisibility()">
                                    <i class="far fa-eye" id="togglePasswordIcon"></i>
                                </button>
                            </div>
                            <small class="text-muted">
                                @if(!empty($smtp['mail_password']))
                                    Mật khẩu đã được lưu an toàn. Để trống nếu bạn không muốn thay đổi.
                                @else
                                    Mật khẩu ứng dụng 16 chữ số tạo từ Google Account (không phải mật khẩu đăng nhập tài khoản thông thường).
                                @endif
                            </small>
                            @error('mail_password')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <hr class="my-4">
                    <h6 class="fw-bold mb-3 text-secondary">
                        <i class="fas fa-id-card me-1"></i> Thông tin hiển thị người gửi
                    </h6>

                    <div class="row">
                        <!-- From Address -->
                        <div class="col-md-6 mb-3">
                            <label for="mail_from_address" class="form-label fw-bold">Địa chỉ email người gửi (From Email)</label>
                            <input type="email" id="mail_from_address" name="mail_from_address"
                                   class="form-control @error('mail_from_address') is-invalid @enderror"
                                   placeholder="VD: your-gmail@gmail.com"
                                   value="{{ old('mail_from_address', $smtp['mail_from_address'] ?? ($smtp['mail_username'] ?? '')) }}">
                            @error('mail_from_address')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- From Name -->
                        <div class="col-md-6 mb-3">
                            <label for="mail_from_name" class="form-label fw-bold">Tên người gửi (From Name)</label>
                            <input type="text" id="mail_from_name" name="mail_from_name"
                                   class="form-control @error('mail_from_name') is-invalid @enderror"
                                   placeholder="VD: An Vinh"
                                   value="{{ old('mail_from_name', $smtp['mail_from_name'] ?? ($config->company_name ?? 'An Vinh')) }}">
                            @error('mail_from_name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="mt-4 pt-2">
                        <button type="submit" class="btn btn-primary px-4 py-2 fw-bold">
                            <i class="fas fa-save me-1"></i> Lưu cấu hình SMTP
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-12">
        <div class="card"><div class="card-body">
            <h5>Gửi email kiểm tra</h5>
            <p class="text-muted">Sử dụng cấu hình SMTP đã lưu. Nếu vừa chỉnh sửa, hãy bấm Lưu cấu hình SMTP trước.</p>
            @if(session('smtp_test_success'))<div class="alert alert-success" role="status">{{ session('smtp_test_success') }}</div>@endif
            @error('smtp_test')<div class="alert alert-danger" role="alert">{{ $message }}</div>@enderror
            <form action="{{ route('admin.config.test-smtp') }}" method="POST" onsubmit="this.querySelector('button').disabled=true;this.querySelector('button').textContent='Đang gửi email thử…';">
                @csrf
                <label for="smtp-test-email" class="form-label">Email nhận thử</label>
                <div class="d-flex gap-2 flex-wrap"><input id="smtp-test-email" name="test_email" type="email" required maxlength="255" class="form-control" style="max-width:420px" value="{{ old('test_email', auth('admin')->user()->email) }}" autocomplete="email"><button class="btn btn-primary" type="submit">Gửi email kiểm tra</button></div>
                @error('test_email')<p class="text-danger">{{ $message }}</p>@enderror
            </form>
        </div></div>
    </div>
    <!-- Cột phải: Hướng dẫn cấu hình Gmail SMTP -->
    <div class="col-lg-4">
        <!-- Hộp hướng dẫn tạo Mật khẩu ứng dụng Gmail -->
        <div class="card shadow-sm border-0 bg-light">
            <div class="card-header bg-transparent py-3">
                <h6 class="card-title mb-0 fw-bold text-dark">
                    <i class="fab fa-google text-danger me-1"></i> Hướng dẫn cấu hình Gmail SMTP
                </h6>
            </div>
            <div class="card-body small text-muted">
                <p class="mb-2">Để gửi email thông qua tài khoản Gmail, bạn cần dùng <strong>Mật khẩu ứng dụng (App Password)</strong>:</p>
                <ol class="ps-3 mb-3">
                    <li class="mb-1">Đăng nhập tài khoản Google của bạn.</li>
                    <li class="mb-1">Bật <strong>Xác minh 2 bước</strong> (2-Step Verification) trong mục <em>Bảo mật</em>.</li>
                    <li class="mb-1">Truy cập tìm kiếm <strong>"Mật khẩu ứng dụng"</strong> (App Passwords).</li>
                    <li class="mb-1">Tạo mật khẩu mới cho ứng dụng (VD: đặt tên là <em>Website An Vinh</em>).</li>
                    <li class="mb-1">Copy mã 16 chữ số và dán vào ô <strong>Mật khẩu ứng dụng Gmail</strong> bên cạnh.</li>
                </ol>
                <div class="p-2 bg-white rounded border">
                    <strong class="d-block text-dark mb-1">Thông số chuẩn:</strong>
                    <div>• Host: <code>smtp.gmail.com</code></div>
                    <div>• Port: <code>587</code> (TLS) hoặc <code>465</code> (SSL)</div>
                    <div>• Username: Địa chỉ Gmail của bạn</div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function togglePasswordVisibility() {
        const passInput = document.getElementById('mail_password');
        const icon = document.getElementById('togglePasswordIcon');
        if (passInput.type === 'password') {
            passInput.type = 'text';
            icon.classList.remove('fa-eye');
            icon.classList.add('fa-eye-slash');
        } else {
            passInput.type = 'password';
            icon.classList.remove('fa-eye-slash');
            icon.classList.add('fa-eye');
        }
    }
</script>
@endpush
@endsection

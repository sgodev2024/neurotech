@php
    $isAdminLogin = request()->routeIs('admin.login') || request()->is('admin/login');
@endphp

<!DOCTYPE html>
<html lang="vi">

<head>
    <title>{{ $isAdminLogin ? 'Đăng nhập quản trị' : 'Đăng nhập' }}</title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1.0">
    <meta name="format-detection" content="telephone=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('backend/assets/vendor/toastr/toastr.min.css') }}">
    <link rel="stylesheet" type="text/css" href="{{ asset('auth/css/style.css') }}">
    <link rel="icon" href="https://sgomedia.vn/wp-content/uploads/2023/06/cropped-favicon-sgomedia-32x32.png" type="image/x-icon">

    <script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="{{ asset('backend/assets/vendor/toastr/toastr.min.js') }}"></script>
</head>

<style type="text/css">
    #toast-container>div {
        width: auto !important;
    }

    .error_txt {
        color: red;
    }

    .active {
        display: none;
    }

    .btn {
        margin-top: 20px;
    }

    .pointer {
        cursor: pointer;
    }

    .logo_login img {
        margin-bottom: 20px;
    }

    .loginButton:disabled {
        cursor: no-drop;
        opacity: .75;
    }

    .auth-link-row {
        display: flex;
        justify-content: flex-end;
        gap: 16px;
        margin-top: 14px;
        flex-wrap: wrap;
    }

    .auth-link-row a {
        color: #0d6efd;
        font-size: 14px;
        text-decoration: none;
    }

    .auth-link-row a:hover {
        text-decoration: underline;
    }

    .remember-row {
        color: #333;
        font-size: 14px;
        margin: 12px 0 0;
    }

    .login_page .ct_right .ct_right_ct .login_form .form_group .list_group input {
        padding-left: 56px !important;
        padding-right: 14px;
    }

    .login_page .ct_right .ct_right_ct .login_form .list_group .feild_icon {
        pointer-events: none;
        z-index: 3;
    }

    @media (min-width: 768px) {
        .login_page .ct_left,
        .login_page .ct_right {
            min-height: 625px;
        }

        .add_phone {
            display: block;
            text-align: right;
        }
    }

    @media (min-width: 375px) and (max-width: 550px) {
        .add_phone {
            display: block;
            text-align: right;
        }
    }

    .support-list {
        list-style: none;
        padding: 0;
        margin: 0;
    }

    .support-item {
        display: flex;
        align-items: center;
    }

    .diff_strong {
        font-weight: bold;
        color: #fff;
        flex-shrink: 0;
        margin-right: 20px;
    }

    .phone-wrapper {
        display: flex;
        flex-direction: column;
        text-align: right;
    }

    .phone-wrapper span {
        justify-content: flex-end;
        align-items: center;
        gap: 10px;
    }

    .normal_strong {
        font-weight: normal;
        color: #fff;
    }

    p {
        margin: 0;
        font-size: 14px;
        color: #ddd;
    }
</style>

<body class="form_page">
    <div id="qb_content_navi_2021">
        <div class="login_display_02 login_page">
            <div class="ct_left">
                <h2 class="title_login">Liên hệ với chúng tôi</h2>
                <div class="ct_left_ct">
                    <ul class="support-list">
                        <li>
                            <div class="support-item">
                                <strong class="diff_strong">Hỗ trợ kỹ thuật:</strong>
                                <div class="phone-wrapper">
                                    <span>
                                        <strong class="normal_strong">(024) 62 927 089</strong>
                                        <p>(24/7)</p>
                                    </span>
                                    <span>
                                        <strong class="normal_strong">0981 185 620</strong>
                                        <p>(24/7)</p>
                                    </span>
                                </div>
                            </div>
                        </li>
                        <li>
                            <div class="support-item">
                                <strong class="diff_strong">Hỗ trợ hoá đơn:</strong>
                                <div class="phone-wrapper">
                                    <span>
                                        <strong class="normal_strong">(024) 62 927 089</strong>
                                        <p>(8h30 - 18h00)</p>
                                    </span>
                                    <span>
                                        <strong class="normal_strong">0912 399 322</strong>
                                        <p>(8h30 - 18h00)</p>
                                    </span>
                                </div>
                            </div>
                        </li>
                        <li>
                            <div class="support-item">
                                <strong class="diff_strong">Hỗ trợ gia hạn:</strong>
                                <div class="phone-wrapper">
                                    <span>
                                        <strong class="normal_strong">(024) 62 927 089</strong>
                                        <p>(8h30 - 18h00)</p>
                                    </span>
                                    <span>
                                        <strong class="normal_strong">0981 185 620</strong>
                                        <p>(8h30 - 18h00)</p>
                                    </span>
                                </div>
                            </div>
                        </li>
                        <li>
                            <div class="support-item">
                                <strong class="diff_strong">Email:</strong>
                                <span><strong class="normal_strong">info@sgomedia.vn</strong></span>
                            </div>
                        </li>
                    </ul>
                </div>
            </div>

            <div class="ct_right">
                <div class="ct_right_ct">
                    <figure class="logo_login">
                        <a href="{{ url('/') }}">
                            <img style="width: 210px !important" src="{{ asset('cms-logo.svg') }}" alt="logo-sgo-media">
                        </a>
                    </figure>

                    <div class="login_form">
                        @if ($isAdminLogin)
                            <form method="POST" id="form-admin-login" action="{{ route('admin.login') }}">
                                @csrf

                                <div class="form_group" style="display: block;">
                                    <div class="list_group">
                                        <input type="email" name="email" autocomplete="off" required placeholder="Địa chỉ Email" id="admin-email" value="{{ old('email') }}">
                                        <figure class="feild_icon"><img src="{{ asset('auth/images/login_user_icon.png') }}" alt=""></figure>
                                        @error('email')
                                            <small class="text-danger mb-2">{{ $message }}</small>
                                        @enderror
                                    </div>

                                    <div class="list_group">
                                        <input type="password" name="password" autocomplete="off" required placeholder="Mật khẩu" id="admin-password">
                                        <figure class="feild_icon"><img src="{{ asset('auth/images/login_padlock_icon.png') }}" alt=""></figure>
                                        @error('password')
                                            <small class="text-danger mb-2">{{ $message }}</small>
                                        @enderror
                                    </div>

                                    <div class="form-check remember-row">
                                        <input class="form-check-input" name="remember" value="1" type="checkbox" id="admin-remember">
                                        <label class="form-check-label" for="admin-remember">Ghi nhớ đăng nhập</label>
                                    </div>

                                    <div class="btn">
                                        <button type="submit" class="loginButton">Đăng nhập</button>
                                    </div>
                                </div>
                            </form>
                        @else
                            <form method="POST" id="form-login" action="{{ route('auth.authenticate') }}">
                                @csrf

                                <div class="form_group" style="display: block;">
                                    <div class="list_group">
                                        <input type="email" name="email" autocomplete="off" required placeholder="Địa chỉ Email" id="email" value="{{ old('email') }}">
                                        <figure class="feild_icon"><img src="{{ asset('auth/images/login_user_icon.png') }}" alt=""></figure>
                                    </div>

                                    <div class="list_group">
                                        <input type="password" name="password" autocomplete="off" required placeholder="Mật khẩu" id="password">
                                        <figure class="feild_icon"><img src="{{ asset('auth/images/login_padlock_icon.png') }}" alt=""></figure>
                                    </div>

                                    <div class="form-check remember-row">
                                        <input class="form-check-input" name="remember" value="1" type="checkbox" id="remember">
                                        <label class="form-check-label" for="remember">Ghi nhớ đăng nhập</label>
                                    </div>

                                    <div class="btn">
                                        <button type="submit" class="loginButton">Đăng nhập</button>
                                    </div>
                                </div>
                            </form>

                            <form method="POST" id="form-register" action="{{ route('auth.register') }}" style="display: none;">
                                @csrf

                                <div class="form_group" style="display: block;">
                                    <div class="list_group">
                                        <input type="text" name="name" autocomplete="off" required placeholder="Họ và tên" id="register-name" value="{{ old('name') }}">
                                        <figure class="feild_icon"><img src="{{ asset('auth/images/login_user_icon.png') }}" alt=""></figure>
                                    </div>

                                    <div class="list_group">
                                        <input type="email" name="email" autocomplete="off" required placeholder="Địa chỉ Email" id="register-email" value="{{ old('email') }}">
                                        <figure class="feild_icon"><img src="{{ asset('auth/images/login_user_icon.png') }}" alt=""></figure>
                                    </div>

                                    <div class="list_group">
                                        <input type="password" name="password" autocomplete="off" required placeholder="Mật khẩu" id="register-password">
                                        <figure class="feild_icon"><img src="{{ asset('auth/images/login_padlock_icon.png') }}" alt=""></figure>
                                    </div>

                                    <div class="list_group">
                                        <input type="password" name="password_confirmation" autocomplete="off" required placeholder="Nhập lại mật khẩu" id="register-password-confirmation">
                                        <figure class="feild_icon"><img src="{{ asset('auth/images/login_padlock_icon.png') }}" alt=""></figure>
                                    </div>

                                    <div class="btn">
                                        <button type="submit" class="loginButton">Đăng ký</button>
                                    </div>
                                </div>
                            </form>

                            <div class="auth-link-row">
                                <a href="javascript:void(0)" id="show-register">Tạo tài khoản</a>
                                <a href="javascript:void(0)" id="show-login" style="display: none;">Quay lại đăng nhập</a>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>

</html>

<script type="text/javascript">
    $(function() {
        if (@json($isAdminLogin)) {
            return;
        }

        toastr.options = {
            closeButton: true,
            progressBar: true,
            positionClass: 'toast-top-right',
            timeOut: 3500
        };

        function setMode(mode) {
            var isRegister = mode === 'register';

            $('#form-login').toggle(!isRegister);
            $('#form-register').toggle(isRegister);
            $('#show-register').toggle(!isRegister);
            $('#show-login').toggle(isRegister);
        }

        function setSubmitState($form, isSubmitting) {
            var $button = $form.find('button[type="submit"]');

            if (!$button.data('default-text')) {
                $button.data('default-text', $button.text());
            }

            $button.prop('disabled', isSubmitting);
            $button.text(isSubmitting ? 'Đang xử lý...' : $button.data('default-text'));
        }

        function showErrors(xhr, fallbackMessage) {
            var response = xhr.responseJSON || {};

            if (xhr.status === 422 && response.errors) {
                $.each(response.errors, function(_, messages) {
                    $.each(messages, function(__, message) {
                        toastr.error(message);
                    });
                });
                return;
            }

            toastr.error(response.message || response.error || fallbackMessage);
        }

        $('#show-register').on('click', function() {
            setMode('register');
        });

        $('#show-login').on('click', function() {
            setMode('login');
        });

        $('#form-login').on('submit', function(e) {
            e.preventDefault();

            var $form = $(this);
            setSubmitState($form, true);

            $.ajax({
                url: $form.attr('action'),
                type: 'POST',
                data: $form.serialize(),
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                },
                success: function(res) {
                    if (Number(res.status_code) === 200) {
                        toastr.success(res.message);
                        window.location.href = res.redirect || '/';
                        return;
                    }

                    toastr.error(res.message || 'Đăng nhập thất bại.');
                },
                error: function(xhr) {
                    showErrors(xhr, 'Email hoặc mật khẩu không chính xác.');
                },
                complete: function() {
                    setSubmitState($form, false);
                }
            });
        });

        $('#form-register').on('submit', function(e) {
            e.preventDefault();

            var $form = $(this);
            setSubmitState($form, true);

            $.ajax({
                url: $form.attr('action'),
                type: 'POST',
                data: $form.serialize(),
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                },
                success: function(res) {
                    if (res.status === true) {
                        toastr.success(res.message);
                        window.location.href = res.redirect || '/';
                        return;
                    }

                    toastr.error(res.message || 'Đăng ký thất bại.');
                },
                error: function(xhr) {
                    setMode('register');
                    showErrors(xhr, 'Đăng ký thất bại.');
                },
                complete: function() {
                    setSubmitState($form, false);
                }
            });
        });
    });
</script>

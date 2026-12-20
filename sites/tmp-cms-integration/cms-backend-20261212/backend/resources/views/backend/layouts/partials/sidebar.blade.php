<div class="sidebar" data-background-color="dark">
    <div class="sidebar-logo">
        <!-- Logo Header -->
        <div class="logo-header nc-cms-logo-header" data-background-color="white">
            <a href="{{ route('admin.access-home') }}" class="logo nc-cms-logo" aria-label="Neurotech Care — Quản trị">
                <img src="{{ asset('cms-logo.svg') }}" alt="Neurotech Care"
                    class="navbar-brand" width="150" height="54" />
            </a>
            <div class="nav-toggle">
                <button class="btn btn-toggle toggle-sidebar">
                    <i class="gg-menu-right"></i>
                </button>
                <button class="btn btn-toggle sidenav-toggler">
                    <i class="gg-menu-left"></i>
                </button>
            </div>
            <button class="topbar-toggler more">
                <i class="gg-more-vertical-alt"></i>
            </button>
        </div>
        <!-- End Logo Header -->
    </div>

    <div class="sidebar-wrapper scrollbar scrollbar-inner">
        <div class="sidebar-content">
            <ul class="nav nav-secondary">
                @if(\App\Services\AdminAccess::allows(auth('admin')->user(),'dashboard'))
<li class="nav-item {{ activeMenu('admin.dashboard') }}">
                    <a href="{{ route('admin.dashboard') }}" class="collapsed">
                        <i class="fas fa-chart-line"></i>
                        <p>Dashboard</p>
                    </a>
                </li>
@endif

                <li class="nav-item">
                    <a target="_blank" href="{{ url('/') }}" class="collapsed">
                        <i class="fas fa-home"></i>
                        <p>Quay lại trang chủ</p>
                    </a>
                </li>

                @if(\App\Services\AdminAccess::allows(auth('admin')->user(),'orders'))
<li class="nav-item">
                    <a data-bs-toggle="collapse" href="#order">
                        <i class="fas fa-receipt"></i>
                        <p>Đơn hàng</p>
                        <span class="caret"></span>
                    </a>
                    <div class="collapse {{ request()->routeIs('admin.order.*','admin.quote-requests.*')?'show':'' }}" id="order">
                        <ul class="nav nav-collapse">
                            <li class="nav-item {{ activeMenu('admin.order.index') }}">
                                <a href="{{ route('admin.order.index') }}">
                                    <span class="sub-item">Danh sách đơn hàng</span>
                                </a>
                            </li>
                            <li class="nav-item {{ request()->routeIs('admin.quote-requests.*')?'active':'' }}"><a href="{{ route('admin.quote-requests.index') }}"><span class="sub-item">Yêu cầu báo giá</span></a></li>
                            <li class="nav-item {{ activeMenu('admin.order.transfer-history') }}">
                                <a href="{{ route('admin.order.transfer-history') }}">
                                    <span class="sub-item">Lịch sử chuyển khoản</span>
                                </a>
                            </li>
                        </ul>
                    </div>
                </li>
@endif

                @if(\App\Services\AdminAccess::allows(auth('admin')->user(),'catalog'))
<li class="nav-item {{ request()->routeIs('admin.catalog-review.*') ? 'active' : '' }}">
                    <a href="{{ route('admin.catalog-review.index') }}">
                        <i class="fas fa-file-import"></i><p>Nhập & duyệt sản phẩm</p>
                    </a>
                </li>
@endif

                @if(\App\Services\AdminAccess::allows(auth('admin')->user(),'products') || \App\Services\AdminAccess::allows(auth('admin')->user(),'categories') || \App\Services\AdminAccess::allows(auth('admin')->user(),'brands'))
<li class="nav-item {{ request()->routeIs('admin.product.*') || request()->routeIs('admin.category.*') || request()->routeIs('admin.attributes.*') || request()->routeIs('admin.brands.*') ? 'active submenu' : '' }}">
                    <a data-bs-toggle="collapse" class="has-children" href="#product">
                        <i class="fas fa-box-open"></i>
                        <p>Sản phẩm</p>
                        <span class="caret"></span>
                    </a>
                    <div class="collapse {{ request()->routeIs('admin.product.*') || request()->routeIs('admin.category.*') || request()->routeIs('admin.attributes.*') || request()->routeIs('admin.brands.*') ? 'show' : '' }}" id="product">
                        <ul class="nav nav-collapse">
                            @if(\App\Services\AdminAccess::allows(auth('admin')->user(),'products'))
<li class="nav-item {{ activeMenu('admin.product.index') }}">
                                <a href="{{ route('admin.product.index') }}">
                                    <span class="sub-item">Danh sách sản phẩm</span>
                                </a>
                            </li>
@endif
                            @if(\App\Services\AdminAccess::allows(auth('admin')->user(),'categories'))
<li class="nav-item {{ activeMenu('admin.category.index') }}">
                                <a href="{{ route('admin.category.index') }}">
                                    <span class="sub-item">Danh sách danh mục</span>
                                </a>
                            </li>
@endif
                            @if(\App\Services\AdminAccess::allows(auth('admin')->user(),'brands'))
<li class="nav-item {{ activeMenu('admin.brands.index') }}"><a href="{{ route('admin.brands.index') }}"><span class="sub-item">Danh sách thương hiệu</span></a></li>
@endif
                            @if(\App\Services\AdminAccess::allows(auth('admin')->user(),'categories'))
<li class="nav-item {{ activeMenu('admin.attributes.index') }}">
                                <a href="{{ route('admin.attributes.index') }}">
                                    <span class="sub-item">Danh sách thuộc tính</span>
                                </a>
                            </li>
@endif
                        </ul>
                    </div>
                </li>
@endif

                {{-- @if(\App\Services\AdminAccess::allows(auth('admin')->user(),'brands'))
<li class="nav-item {{ request()->routeIs('admin.brands.*') ? 'active submenu' : '' }}">
                    <a data-bs-toggle="collapse" class="has-children" href="#brand">
                        <i class="fas fa-tags"></i>
                        <p>Quản lý thương hiệu</p>
                        <span class="caret"></span>
                    </a>
                    <div class="collapse {{ request()->routeIs('admin.brands.*') ? 'show' : '' }}" id="brand">
                        <ul class="nav nav-collapse">
                            @if(\App\Services\AdminAccess::allows(auth('admin')->user(),'brands'))
<li class="nav-item {{ activeMenu('admin.brands.index') }}">
                                <a href="{{ route('admin.brands.index') }}">
                                    <span class="sub-item">Danh sách thương hiệu</span>
                                </a>
                            </li>
@endif
                        </ul>
                    </div>
                </li>
@endif --}}

                @php
                    $isPromotionAdmin = request()->routeIs('admin.promotion.*', 'admin.promotion-programs.*', 'admin.monthly-sales.*', 'admin.brand-promotions.*');
                    $isMonthlyPromotionAdmin = request()->routeIs('admin.monthly-sales.*')
                        || (request()->routeIs('admin.promotion-programs.*') && ($type ?? request('type')) === 'monthly');
                    $isRegularPromotionAdmin = request()->routeIs('admin.promotion-programs.*') && !$isMonthlyPromotionAdmin;
                @endphp
                @if(\App\Services\AdminAccess::allows(auth('admin')->user(),'promotions'))
<li class="nav-item {{ $isPromotionAdmin ? 'active submenu' : '' }}">
                    <a data-bs-toggle="collapse" class="has-children" href="#promotion">
                        <i class="fab fa-salesforce"></i>
                        <p>Chương trình ưu đãi</p>
                        <span class="caret"></span>
                    </a>
                    <div class="collapse {{ $isPromotionAdmin ? 'show' : '' }}" id="promotion">
                        <ul class="nav nav-collapse">
                            @if (false)
                            <li class="nav-item {{ activeMenu('admin.promotion.index') }}">
                                <a href="{{ route('admin.promotion.index') }}">
                                    <span class="sub-item">Danh sách Voucher / Khuyến mãi</span>
                                </a>
                            </li>
                            @endif
                            <li class="nav-item {{ $isRegularPromotionAdmin ? 'active' : '' }}">
                                <a href="{{ route('admin.promotion-programs.index') }}">
                                    <span class="sub-item">Ưu đãi theo chương trình</span>
                                </a>
                            </li>
                            <li class="nav-item {{ $isMonthlyPromotionAdmin ? 'active' : '' }}">
                                <a href="{{ route('admin.monthly-sales.index') }}">
                                    <span class="sub-item">Sale theo tháng</span>
                                </a>
                            </li>
                            {{-- Ưu đãi thương hiệu --}}
                            <li class="nav-item {{ request()->routeIs('admin.brand-promotions.*') ? 'active' : '' }}">
                                <a href="{{ route('admin.brand-promotions.index') }}">
                                    <span class="sub-item">Ưu đãi thương hiệu</span>
                                </a>
                            </li>
                        </ul>
                    </div>
                </li>
@endif

                @if(\App\Services\AdminAccess::allows(auth('admin')->user(),'news'))
<li class="nav-item">
                    <a data-bs-toggle="collapse" class="has-children" href="#news">
                        <i class="fas fa-newspaper"></i>
                        <p>Bài viết</p>
                        <span class="caret"></span>
                    </a>
                    <div class="collapse" id="news">
                        <ul class="nav nav-collapse">
                            <li class="nav-item {{ activeMenu('admin.news.index') }}">
                                <a href="{{ route('admin.news.index') }}">
                                    <span class="sub-item">Danh sách bài viết</span>
                                </a>
                            </li>
                            <li class="nav-item {{ activeMenu('admin.news.create') }}">
                                <a href="{{ route('admin.news.create') }}">
                                    <span class="sub-item">Thêm bài viết</span>
                                </a>
                            </li>
                        </ul>
                    </div>
                </li>
@endif

                {{-- @if(\App\Services\AdminAccess::allows(auth('admin')->user(),'settings'))
<li class="nav-item">
                    <a data-bs-toggle="collapse" href="#home">
                        <i class="fas fa-newspaper"></i>
                        <p>Cấu hình page</p>
                        <span class="caret"></span>
                    </a>
                    <div class="collapse" id="home">
                        <ul class="nav nav-collapse">
                            <li class="nav-item {{ activeMenu('admin.home.index') }}">
                <a href="{{ route('admin.home.index') }}">
                    <span class="sub-item">Danh sách </span>
                </a>
                </li>
                <li class="nav-item {{ activeMenu('admin.home.create') }}">
                    <a href="{{ route('admin.home.create') }}">
                        <span class="sub-item">Thêm</span>
                    </a>
                </li>
            </ul>
        </div>
        </li>
@endif --}}

        @if(\App\Services\AdminAccess::allows(auth('admin')->user(),'marketing'))
<li class="nav-item">
            <a data-bs-toggle="collapse" class="has-children" href="#marketing">
                <i class="fas fa-users"></i>
                <p>Marketing</p>
                <span class="caret"></span>
            </a>
            <div class="collapse" id="marketing">
                <ul class="nav nav-collapse">
                    <li class="nav-item"><a href="{{ route('admin.marketing.videos.index') }}"><span class="sub-item">Quản lý video</span></a></li>
<li class="nav-item {{ activeMenu('admin.marketing.history-search') }}">
                        <a href="{{ route('admin.marketing.history-search') }}">
                            <span class="sub-item">Danh sách từ khóa tìm kiếm</span>
                        </a>
                    </li>
                </ul>
            </div>
        </li>
@endif

        @if(\App\Services\AdminAccess::allows(auth('admin')->user(),'contacts'))
<li class="nav-item">
            <a data-bs-toggle="collapse" class="has-children" href="#contact">
                <i class="fa fa-bullhorn"></i>
                <p>Liên hệ</p>
                <span class="caret"></span>
            </a>
            <div class="collapse" id="contact">
                <ul class="nav nav-collapse">
                    <li class="nav-item {{ activeMenu('admin.contact.index') }}">
                        <a href="{{ route('admin.contact.index') }}">
                            <span class="sub-item">Danh sách liên hệ</span>
                        </a>
                    </li>
                </ul>
            </div>
        </li>
@endif

        @if(\App\Services\AdminAccess::allows(auth('admin')->user(),'pages'))
<li class="nav-item">
            <a data-bs-toggle="collapse" class="has-children" href="#pages">
                <i class="fas fa-file-alt"></i>
                <p>Trang</p>
                <span class="caret"></span>
            </a>

            <div class="collapse" id="pages">
                <ul class="nav nav-collapse">

                    <li class="nav-item {{ activeMenu('admin.page.index') }}">
                        <a href="{{ route('admin.page.index') }}">
                            <span class="sub-item">Danh sách trang</span>
                        </a>
                    </li>

                    <li class="nav-item {{ activeMenu('admin.page.create') }}">
                        <a href="{{ route('admin.page.create') }}">
                            <span class="sub-item">Thêm mới trang</span>
                        </a>
                    </li>

                </ul>
            </div>
        </li>
@endif

        @if(\App\Services\AdminAccess::allows(auth('admin')->user(),'seo'))
        <li class="nav-item"><a href="{{ route('admin.seo.indexing.index') }}"><i class="fas fa-search"></i><p>SEO - Quản lý lập chỉ mục</p></a></li>
        @endif
        @php($accessUser=auth('admin')->user())
        @if(\App\Services\AdminAccess::allows($accessUser,'settings') || \App\Services\AdminAccess::allows($accessUser,'users') || \App\Services\AdminAccess::allows($accessUser,'roles'))
        <li class="nav-item">
            <a data-bs-toggle="collapse" class="has-children" href="#configuration" aria-expanded="{{ request()->is('admin/config*')?'true':'false' }}"><i class="fas fa-cogs"></i><p>Cấu hình</p><span class="caret"></span></a>
            <div id="configuration" class="collapse {{ request()->is('admin/config*')?'show':'' }}"><ul class="nav nav-collapse">
                @foreach(['settings'=>['admin.config.index','Cấu hình chung'],'users'=>['admin.access-users.index','Người dùng'],'roles'=>['admin.access-roles.index','Phân quyền']] as $module=>[$route,$label])
                @if(\App\Services\AdminAccess::allows($accessUser,$module))<li class="nav-item {{ activeMenu($route) }}"><a href="{{ route($route) }}"><span class="sub-item">{{ $label }}</span></a></li>@endif
                @endforeach
            </ul></div>
        </li>
        @endif

        </ul>
    </div>
</div>
</div>

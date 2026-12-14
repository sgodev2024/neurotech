<ul class="nav nav-tabs mb-3" id="myTab" role="tablist">
    <li class="nav-item"><a class="nav-link {{ request()->routeIs('admin.config.website-status*') ? 'active' : '' }}" href="{{ route('admin.config.website-status') }}">Bảo trì & Google Bot</a></li>
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('admin.config.index') ? 'active' : '' }}"
            href="{{ route('admin.config.index') }}">Cấu hình chung</a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('admin.config.config-payment') ? 'active' : '' }}"
            href="{{ route('admin.config.config-payment') }}">Cấu hình thanh toán</a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('admin.config.config-slider') ? 'active' : '' }}"
            href="{{ route('admin.config.config-slider') }}">Cấu hình slider</a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('admin.config.config-filter') ? 'active' : '' }}"
            href="{{ route('admin.config.config-filter') }}">Cấu hình bộ lọc</a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('admin.config.config-support') ? 'active' : '' }}"
            href="{{ route('admin.config.config-support') }}">Thông tin hỗ trợ</a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('admin.contact-channels.*') ? 'active' : '' }}"
            href="{{ route('admin.contact-channels.index') }}">Quản lý liên hệ</a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('admin.config.footer') ? 'active' : '' }}"
            href="{{ route('admin.config.footer') }}">Cấu hình footer</a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('admin.config.smtp') ? 'active' : '' }}"
            href="{{ route('admin.config.smtp') }}">Cấu hình SMTP</a>
    </li>
</ul>

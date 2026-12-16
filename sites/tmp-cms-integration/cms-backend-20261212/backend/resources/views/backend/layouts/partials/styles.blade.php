<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="icon" href="{{ showImage($settings->icon) }}" sizes="32x32" />
<link rel="icon" href="{{ showImage($settings->icon) }}" sizes="192x192" />
<link href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css" rel="stylesheet" />
<link
    href="https://fonts.googleapis.com/css2?family=Roboto:ital,wght@0,100;0,300;0,400;0,500;0,700;0,900;1,100;1,300;1,400;1,500;1,700;1,900&display=swap"
    rel="stylesheet">


<!-- CSS Files -->

<link rel="stylesheet" href="{{ asset('backend/assets/css/bootstrap.min.css') }}" />
<link rel="stylesheet" href="{{ asset('backend/assets/css/plugins.min.css') }}" />
<link rel="stylesheet" href="{{ asset('backend/assets/css/kaiadmin.min.css') }}" />
<link rel="stylesheet" href="{{ asset('backend/assets/css/image-uploader.min.css') }}" />

<!-- CSS Just for demo purpose, don't include it in your project -->
<link rel="stylesheet" href="{{ asset('backend/assets/css/demo.css') }}" />

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.1/css/all.min.css">
{{-- <style>
    * {
    outline: 1px solid red;
}

</style> --}}

<style>
    #actionSelect {
        border-radius: 4px 0 0 4px;
    }

    #applyAction{
        border-radius: 0px 4px 4px 0px;
    }

    /* ── Đồng bộ bảng dữ liệu & thành phần Admin ── */
    .table > :not(caption) > * > * {
        vertical-align: middle;
    }

    .table th {
        font-weight: 600;
        font-size: 13px;
        white-space: nowrap;
        background-color: #f8fafc !important;
    }

    .table td {
        font-size: 13px;
    }

    .table .btn-group .btn,
    .table .btn-sm {
        font-size: 12px;
        padding: 5px 10px;
        border-radius: 3px;
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }

    .badge {
        font-weight: 600;
        letter-spacing: 0.02em;
        padding: 5px 9px;
        border-radius: 4px;
        font-size: 11px;
    }

    .form-control, .form-select {
        border-radius: 4px;
        font-size: 13px;
        border-color: #e2e8f0;
    }

    .form-control:focus, .form-select:focus {
        border-color: #3b82f6;
        box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.15);
    }

    .card {
        border-radius: 6px;
        border: 1px solid #eef2f6;
        box-shadow: 0 1px 3px rgba(0,0,0,0.03);
    }

    .card-header {
        border-bottom: 1px solid #f1f5f9;
        background-color: #ffffff;
    }
</style>

@stack('styles')

<style>
/* Keep the complete logo inside the existing 70px CMS toolbar. */
.logo-header.nc-cms-logo-header {height:70px!important;min-height:70px;display:flex;align-items:center;justify-content:space-between;gap:12px;padding:8px 16px!important;overflow:hidden;background:#fff!important;box-sizing:border-box;}
.nc-cms-logo-header .nc-cms-logo {display:flex!important;align-items:center;justify-content:flex-start;flex:1 1 auto;min-width:0;width:auto!important;height:54px!important;max-width:170px;padding:0!important;line-height:1;}
.nc-cms-logo-header .nc-cms-logo .navbar-brand {display:block!important;max-width:150px!important;width:100%!important;height:54px!important;max-height:54px!important;object-fit:contain;object-position:left center;margin:0!important;}
.nc-cms-logo-header .nav-toggle {position:static!important;flex:0 0 auto;margin:0!important;}
.nc-cms-logo-header .btn-toggle,.nc-cms-logo-header .topbar-toggler {color:#28445c!important;}
.nc-cms-logo-header .topbar-toggler {flex:0 0 auto;}
</style>

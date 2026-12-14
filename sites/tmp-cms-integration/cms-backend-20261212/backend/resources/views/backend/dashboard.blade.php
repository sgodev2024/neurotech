@extends('backend.layouts.master')

@section('content')
    <form method="GET" action="{{ route('admin.dashboard') }}">
        <div class="form-group">
    <div class="w-25 mb-3">
        <label for="year">Chọn năm:</label>
        <select name="year" id="year" class="form-select" onchange="this.form.submit()">
            @php($year = is_numeric($year) ? $year : date('Y'))
            @for ($i = $year - 5; $i <= date('Y'); $i++)
                <option value="{{ $i }}" {{ $i == $year ? 'selected' : '' }}>{{ $i }}</option>
            @endfor
        </select>
    </div>
    </div>
    </form>

    <div class="row gap-2">
        <div class="col d-flex align-items-center p-3 rounded" style="background-color: #f8d7da">
            <div class="icon rounded-circle bg-light me-3" style="padding: .8rem 1rem !important">
                <i class="fas fa-shopping-cart"></i>
            </div>
            <div class="result">
                <p class="m-0">Tổng đơn hàng trong năm</p>
                <h4 class="mb-0"><strong>{{ formatAmount($metrics['orders']) }} đơn hàng</strong></h4>
            </div>
        </div>
        <div class="col d-flex align-items-center p-3 rounded" style="background-color: #f8d7da">
            <div class="icon rounded-circle bg-light me-3" style="padding: .8rem 1rem !important">
                <i class="fas fa-hand-holding-usd"></i>
            </div>
            <div class="result">
                <p class="m-0">Doanh thu đơn hoàn thành</p>
                <h4 class="mb-0"><strong>{{ $total }} VND</strong></h4>
            </div>
        </div>
        <div class="col d-flex align-items-center p-3 rounded" style="background-color: #f8d7da">
            <div class="icon rounded-circle bg-light me-3" style="padding: .8rem 1rem !important">
                <i class="fas fa-yen-sign"></i>
            </div>
            <div class="result">
                <p class="m-0">Lợi nhuận ước tính</p>
                <h4 class="mb-0"><strong>{{ $metrics['profit'] === null ? 'Chưa đủ dữ liệu' : formatAmount($metrics['profit']).' VND' }}</strong></h4>
            </div>
        </div>
        <div class="col d-flex align-items-center p-3 rounded" style="background-color: #f8d7da">
            <div class="icon rounded-circle bg-light me-3" style="padding: .8rem 1rem !important">
                <i class="fas fa-dolly-flatbed"></i>
            </div>
            <div class="result">
                <p class="m-0">Số lượng tồn kho hiện tại</p>
                <h4 class="mb-0"><strong>{{ formatAmount($metrics['stockUnits']) }} đơn vị</strong></h4>
            </div>
        </div>
    </div>


    <div class="mt-3 p-3 bg-white rounded">
        <p class="mb-2">Đang chờ xử lý: <strong>{{ $metrics['pending'] }}</strong> · Hoàn thành: <strong>{{ $metrics['completed'] }}</strong> · Đã hủy: <strong>{{ $metrics['cancelled'] }}</strong> · Yêu cầu báo giá: <strong>{{ $metrics['quotes'] }}</strong></p>
        <p class="mb-2">Giá trị đơn hàng chưa hủy: <strong>{{ formatAmount($metrics['orderValue']) }} VND</strong>. Chỉ đơn hoàn thành được ghi nhận doanh thu.</p>
        <p class="mb-0 text-muted">Kho hiện có {{ formatAmount($metrics['stockProducts']) }}/{{ formatAmount($metrics['products']) }} sản phẩm còn hàng, không phụ thuộc năm tạo sản phẩm. @if($metrics['profit'] === null) Chưa đủ giá nhập để ước tính lợi nhuận. @else Lợi nhuận ước tính theo giá nhập hiện tại, chưa trừ chi phí vận hành. @endif</p>
    </div>
    <div class="row mt-5">
        <div class="col-lg-8">
            {!! $chart->container() !!}
        </div>
        <div class="col-md-4">
            {!! $topProductsChart->container() !!}
        </div>
    </div>
@endsection

@push('scripts')
    {!! $topProductsChart->script() !!}
    {!! $chart->script() !!}
@endpush

@push('styles')
    <style>
        .chartjs-render-monitor {
            height: auto !important;
        }

        /* .page-inner {
            padding-right: 0 !important;
        } */
    </style>
@endpush

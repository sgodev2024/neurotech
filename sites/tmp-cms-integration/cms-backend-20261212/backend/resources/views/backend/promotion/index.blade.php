@extends('backend.layouts.master')
@section('title', 'Danh sách khuyến mại')

@section('content')
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h4 class="card-title mb-0">Danh sách Voucher / Khuyến mãi</h4>
        <a href="{{ route('admin.promotion.create') }}" class="btn btn-primary btn-sm">
            <i class="fas fa-plus"></i> Thêm mới Voucher
        </a>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped table-hover" id="categoryTable" style="width:100%">
                <thead>
                    <tr>
                        <th>Khuyến mãi </th>
                        <th>Discount </th>
                        <th>Mô tả</th>
                        <th>Hành động</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    td a{
        padding: 8px 11px !important;
        border-radius: 5px;
        color: white;
        display: inline-block;
    }
    .edit{
        background: #ffc107;
        margin: 0px 15px;
    }
    .delete{
        background: #dc3545;
        padding: 8px 12px !important;
    }
</style>
{{-- <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.datatables.net/1.12.1/css/dataTables.bootstrap5.min.css" rel="stylesheet"> --}}
@endpush

@push('scripts')
{{-- <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.12.1/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.12.1/js/dataTables.bootstrap5.min.js"></script> --}}

<script type="text/javascript">
    $(document).ready(function () {
        $('#categoryTable').DataTable({
            processing: true,
            serverSide: true,
            ajax: '{{ route('admin.promotion.index') }}',
            columns: [
                { data: 'name', name: 'name' },
                { data: 'discount', name: 'discount' },
                { data: 'description', name: 'description' },
                { data: 'action', name: 'action', orderable: false, searchable: false }
            ],
            columnDefs: [
                { width: '20%', targets: 0 }, // Cột Name chiếm 20% độ rộng bảng
                { width: '20%', targets: 1 }, // Cột Description chiếm 30%
                { width: '45%', targets: 2 }, // Cột Category Parent ID chiếm 25%
                { width: '15%', targets: 3 }  // Cột Actions chiếm 25%
            ],
            pagingType: "full_numbers", // Kiểu phân trang
            language: {
                paginate: {
                    previous: '&laquo;', // Nút trước
                    next: '&raquo;'      // Nút sau
                },
                lengthMenu: "Hiển thị _MENU_ mục mỗi trang",
                zeroRecords: "Không tìm thấy dữ liệu",
                info: "Hiển thị _START_ đến _END_ của _TOTAL_ mục",
                infoEmpty: "Không có dữ liệu để hiển thị",
                infoFiltered: "(lọc từ _MAX_ mục)"
            },
            dom: '<"row"<"col-md-6"l><"col-md-6"f>>t<"row"<"col-md-6"i><"col-md-6"p>>',
            lengthMenu: [10, 25, 50, 100],
        });
    });
</script>
@endpush

@extends('backend.layouts.master')

@section('title', 'Danh sách đơn hàng')

@section('content')
    <div class="card">
        <div class="card-header d-flex justify-content-between">
            <h4 class="card-title">Danh sách đơn hàng</h4>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table id="myTable" class="display" style="width:100%">
                    <thead>
                        <th>STT</th>
                        <th>NGÀY TẠO</th>
                        <th>Khách hàng</th>
                        <th>LOẠI KHÁCH</th>
                        <th>TỔNG TIỀN</th>
                        <th>PHƯƠNG THỨC THANH TOÁN</th>
                        <th>TRẠNG THÁI THANH TOÁN</th>
                        <th>Hành động</th>
                    </thead>
                </table>
            </div>
        </div>
    </div>

@endsection

@push('scripts')
    <script src="https://cdn.datatables.net/2.1.8/js/dataTables.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.14.5/dist/sweetalert2.all.min.js"></script>

    <script>
        $(document).ready(function() {
            var table = $('#myTable').DataTable({
                processing: true,
                serverSide: true,
                ajax: '{{ route('admin.order.index') }}',
                columns: [{
                        data: 'DT_RowIndex',
                        name: 'id',
                        orderable: false,
                        searchable: false,
                        width: '5%'
                    },
                    {
                        data: 'created_at',
                        name: 'created_at'
                    },
                    {
                        data: 'email',
                        name: 'email',
                        orderable: false,
                        // searchable: false
                    },
                    {
                        data: 'customer_type',
                        name: 'customer_type',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'total_price',
                        name: 'total_price'
                    },
                    {
                        data: 'payment_method',
                        name: 'payment_method',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'payment_status',
                        name: 'payment_status',
                        orderable: false,
                        searchable: false
                    },
                    {data:'action',name:'action',orderable:false,searchable:false},
                    // {
                    //     data: 'status',
                    //     name: 'status',
                    //     orderable: false,
                    //     searchable: false
                    // },
                ],
                order: [
                    [1, 'desc']
                ],
                scrollX: true,
            });
            $('#myTable').on('click', '.delete-order', async function () {
                const button=this;
                const answer=await Swal.fire({title:'Xóa đơn hàng?',text:'Đơn sẽ được gỡ khỏi danh sách. Lịch sử được giữ lại và tồn kho không thay đổi.',icon:'warning',showCancelButton:true,confirmButtonText:'Xóa đơn hàng',cancelButtonText:'Hủy',confirmButtonColor:'#d92332'});
                if(!answer.isConfirmed)return;
                button.disabled=true;
                $.ajax({url:button.dataset.url,type:'DELETE',headers:{'X-CSRF-TOKEN':@json(csrf_token()),'Accept':'application/json'}})
                    .done(()=>table.ajax.reload(null,false))
                    .fail(()=>Swal.fire('Không thể xóa','Vui lòng tải lại trang và thử lại.','error'))
                    .always(()=>button.disabled=false);
            });
        });
    </script>
@endpush

@push('styles')
    <link rel="stylesheet" href="https://cdn.datatables.net/2.1.8/css/dataTables.dataTables.css" />
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11.14.5/dist/sweetalert2.min.css" rel="stylesheet">
    <style>
        table tr td p {
            margin: 0;
        }
    </style>
@endpush

@extends('backend.layouts.master')
@section('title', 'Danh sách liên hệ')

@section('content')

<div class="card">
    <div class="card-header d-flex justify-content-between">
        <h4 class="card-title">Danh sách liên hệ</h4>

    </div>

    <div class="card-body">

        <table id="myTable" class="display" style="width:100%">
            <thead>
                <tr>
                    <th></th>
                    <th>
                        <input type="checkbox" id="selectAll">
                    </th>
                    <th>HỌ TÊN</th>
                    <th>EMAIL</th>
                    <th>TIÊU ĐỀ</th>
                    <th>NỘI DUNG</th>
                    <th>THỜI GIAN</th>
                    <th>THAO TÁC</th>
                </tr>
            </thead>
        </table>

    </div>
</div>
@endsection


@push('scripts')

<script src="https://cdn.datatables.net/2.1.8/js/dataTables.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

@include('backend.contact.columns')

<script>

$(function () {

    const api = "{{ route('admin.contact.index') }}";

    dataTables(
        api,
        columns,
        'ContactRequest',
        false,
        true
    );

    handleDestroy();

});

</script>

@endpush


@push('styles')

<link rel="stylesheet"
href="https://cdn.datatables.net/2.1.8/css/dataTables.dataTables.css">

<link rel="stylesheet"
href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">

<style>
    /* Ẩn filter chỉ trên trang Contact */
    .catalogue-filter,
    .attribute-filter,
    #resetCatalogueBtn{
        display: none !important;
    }
</style>

@endpush
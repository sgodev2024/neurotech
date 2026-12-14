@extends('backend.layouts.master')

@section('title', 'Danh sách trang')

@section('content')
<div class="card">
    <div class="card-header d-flex justify-content-between">
        <h4 class="card-title">Danh sách trang</h4>

        <div class="card-tools">
            <a href="{{ route('admin.page.create') }}" class="btn btn-primary btn-sm">
                Thêm mới trang (+)
            </a>
        </div>
    </div>

    <div class="card-body">
        <table id="myTable" class="table table-bordered table-hover align-middle">
            <thead class="table-light">
                <tr>
                    <th width="60">#</th>
                    <th>Tiêu đề</th>
                    <th>Slug</th>
                    <th>Đường dẫn</th>
                    <th width="120">Trạng thái</th>
                    <th width="220">Thao tác</th>
                </tr>
            </thead>

            <tbody>
                @forelse ($pages as $page)
                <tr>

                    <td>{{ $loop->iteration }}</td>

                    <td>
                        <a href="{{ \App\Services\StorefrontPages::url($page->slug) }}"
                            target="_blank"
                            class="fw-bold text-primary text-decoration-none">
                            {{ $page->title }}
                        </a>
                    </td>

                    <td>
                        <code>{{ $page->slug }}</code>
                    </td>

                    <td>
                        <a href="{{ \App\Services\StorefrontPages::url($page->slug) }}"
                            target="_blank"
                            class="text-decoration-none">
                            {{ \App\Services\StorefrontPages::url($page->slug) }}
                        </a>
                    </td>

                    <td>
                        @if($page->status)
                        <span class="badge bg-success">
                            Hiển thị
                        </span>
                        @else
                        <span class="badge bg-secondary">
                            Ẩn
                        </span>
                        @endif
                    </td>

                    <td>
                        <div class="d-flex align-items-center gap-2 flex-nowrap">

                            <a href="{{ \App\Services\StorefrontPages::url($page->slug) }}"
                                target="_blank"
                                class="btn btn-sm btn-info">
                                <i class="fas fa-external-link-alt"></i> Xem
                            </a>

                            <a href="{{ route('admin.page.edit',$page) }}"
                                class="btn btn-sm btn-warning">
                                <i class="fas fa-edit"></i> Sửa
                            </a>

                            <form action="{{ route('admin.page.toggle-status',$page) }}"
                                method="POST"
                                class="m-0">

                                @csrf
                                @method('PATCH')

                                <button
                                    type="submit"
                                    class="btn btn-sm {{ $page->status ? 'btn-secondary' : 'btn-success' }}"
                                    onclick="return confirm('Bạn có chắc chắn muốn thay đổi trạng thái?')">

                                    @if($page->status)
                                    <i class="fas fa-eye-slash"></i> Ẩn
                                    @else
                                    <i class="fas fa-eye"></i> Hiện
                                    @endif

                                </button>

                            </form>

                        </div>
                    </td>

                </tr>
                @empty

                <tr>
                    <td colspan="5" class="text-center">
                        Chưa có trang nào.
                    </td>
                </tr>

                @endforelse
            </tbody>

        </table>
    </div>
</div>
@endsection

@push('styles')
<link rel="stylesheet" href="https://cdn.datatables.net/2.1.8/css/dataTables.dataTables.css">
@endpush

@push('scripts')
<script src="https://cdn.datatables.net/2.1.8/js/dataTables.js"></script>


@endpush
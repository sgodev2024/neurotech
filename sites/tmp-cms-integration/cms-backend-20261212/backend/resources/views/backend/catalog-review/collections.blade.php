@extends('backend.layouts.master')
@section('content')
<h2>Nhập danh mục theo đợt</h2><a href="{{ route('admin.catalog-review.index') }}">Kho hồ sơ chờ duyệt</a>
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<div class="card mt-3"><div class="card-body"><form method="post" enctype="multipart/form-data" action="{{ route('admin.catalog-collections.store') }}">@csrf
<label class="form-label">URL danh mục nguồn (Hoàng Phúc)</label><input type="url" name="source_url" class="form-control mb-3" placeholder="https://mayxaydunghoangphuc.vn/may-cat-sat">
<label>Hoặc chọn nhiều JSON · tối đa 20 tệp, tổng 20 MB / 2.000 sản phẩm</label><input type="file" name="files[]" multiple accept=".json" class="form-control mb-3">
<p class="text-muted small">Tất cả tệp trong đợt dùng chung danh mục đích bên dưới. Chỉ chọn các tệp thuộc cùng danh mục.</p><label>Danh mục đích An Vinh</label><select name="category_id" class="form-select mb-3" required>@foreach($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select>
<label>Giới hạn sản phẩm trong đợt (tối đa 2.000)</label><input name="limit_count" type="number" min="1" max="2000" value="2000" class="form-control mb-3">
<label>Sản phẩm trùng mã/slug</label><select name="duplicate_mode" class="form-select mb-3"><option value="review">Tạo đề xuất để đối chiếu, không ghi đè</option><option value="skip">Bỏ qua nếu trùng chính xác SKU/slug</option></select>
<p class="text-muted">Hệ thống chạy nền, đọc phân trang có liên kết HTML; không thực thi JavaScript của website nguồn. Nếu danh mục dùng nút xem thêm chỉ qua JavaScript, cần bộ đọc riêng. Không tự viết lại bằng AI; bài ngắn vẫn được duyệt hồ sơ khi dữ liệu hợp lệ và được đánh dấu Nội dung cần bổ sung.</p><button class="btn btn-primary">Tạo đợt & bắt đầu</button></form></div></div>
<table class="table"><thead><tr><th>Đợt</th><th>URL</th><th>Ngày tạo</th><th></th></tr></thead><tbody>@foreach($runs as $run)<tr><td>#{{ $run->id }}</td><td>{{ $run->source_url ?: 'JSON hàng loạt' }}</td><td>{{ $run->created_at }}</td><td><a href="{{ route('admin.catalog-collections.show',$run->id) }}">Xem tiến độ</a></td></tr>@endforeach</tbody></table>{{ $runs->links() }}
@endsection

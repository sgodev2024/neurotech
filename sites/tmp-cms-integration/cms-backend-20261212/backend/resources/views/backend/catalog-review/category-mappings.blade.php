@extends('backend.layouts.master')
@section('content')
<h2>Ánh xạ danh mục nguồn → An Vinh</h2><a href="{{ route('admin.catalog-review.index') }}">← Kho chờ duyệt</a>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<p class="mt-3">Chọn một lần cho mỗi danh mục nguồn. Khi lưu, hệ thống tự áp dụng cho hồ sơ chưa có danh mục. Trùng chính xác tên/slug và chỉ có một kết quả được tự nhận diện; trường hợp chưa rõ cần xác nhận. Không tự tạo danh mục mới.</p>
<form method="post" action="{{ route('admin.catalog-category-mappings.save') }}">@csrf
<div class="table-responsive"><table class="table"><thead><tr><th>Website / danh mục nguồn</th><th>Hồ sơ / chưa gán</th><th>Danh mục chính thức</th></tr></thead><tbody>
@foreach($groups as $key=>$g)<tr><td>{{ $g['source_host'] }}<br><b>{{ $g['source_name'] }}</b><small class="d-block">/{{ $g['source_slug'] }} · {{ $g['saved']?'Đã lưu ánh xạ':($g['category_id']?'Tự nhận diện chính xác':'Cần xác nhận danh mục') }}</small></td><td>{{ $g['total'] }} / {{ $g['missing'] }}</td><td><select name="mappings[{{ $key }}]" class="form-select category-search"><option value="">Chưa chọn</option>@foreach($categories as $c)<option value="{{ $c->id }}" @selected($g['category_id']===$c->id)>{{ $c->name }} · /{{ $c->slug }}</option>@endforeach</select></td></tr>@endforeach
</tbody></table></div><button class="btn btn-primary">Lưu & áp dụng ánh xạ</button></form>
<form method="post" class="mt-3" action="{{ route('admin.catalog-category-mappings.apply') }}">@csrf<button class="btn btn-success">Áp dụng cho hồ sơ chưa có danh mục</button><p class="small text-muted mt-2">Giữ nguyên danh mục đã chọn và sản phẩm đã nhập. Hồ sơ được thay đổi sẽ cần duyệt lại. Danh mục chưa rõ tiếp tục để trống.</p></form>
@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset('backend/assets/css/select2.min.css') }}">
<style>.select2-container{min-width:260px;max-width:100%}.select2-container .select2-selection--single{height:38px;border:1px solid #d8dee8;border-radius:6px}.select2-container--default .select2-selection--single .select2-selection__rendered{line-height:36px}.select2-container--default .select2-selection--single .select2-selection__arrow{height:36px}.select2-search__field{min-height:36px}</style>
@endpush
@push('scripts')
<script src="{{ asset('backend/assets/js/plugin/select2/select2.full.min.js') }}"></script>
<script>
jQuery(function($){
 const normalize=value=>(value||'').normalize('NFD').replace(/[\u0300-\u036f]/g,'').replace(/[đĐ]/g,'d').toLowerCase();
 $('.category-search').select2({width:'100%',placeholder:'Tìm và chọn danh mục',allowClear:true,minimumResultsForSearch:0,
  matcher:function(params,data){const term=normalize(params.term).trim();return !term||normalize(data.text).includes(term)?data:null},
  language:{noResults:()=> 'Không tìm thấy danh mục',searching:()=> 'Đang tìm…'}
 }).on('select2:open',function(){setTimeout(()=>{const field=document.querySelector('.select2-container--open .select2-search__field');if(field){field.placeholder='Nhập tên hoặc slug danh mục…';field.setAttribute('aria-label','Tìm danh mục chính thức');field.focus()}},0)});
});
</script>
@endpush

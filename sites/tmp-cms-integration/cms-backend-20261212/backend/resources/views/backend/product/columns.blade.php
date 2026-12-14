<script>
    const columns = [
        {
            className: 'dt-control',
            orderable: false,
            data: null,
            defaultContent: ''
        },
        {
            data: "checkbox",
            name: "checkbox",
            orderable: false,
            searchable: false,
            width: "5px",
            className: "text-center"
        },
        {
            data: 'name',
            name: 'name',
            render: function(data, type, row) {
                return '<a href="' + '{{ route('admin.product.detail', '__id__') }}'
                    .replace('__id__', row.id) + '"><strong>' + data + '</strong></a>';
            }
        },
        {
            data: 'published',
            name: 'published',
            searchable: false,
            className: 'text-center text-nowrap',
            render: function(data, type) {
                const published = data === true || data === 1 || data === '1';
                if (type !== 'display') return published ? 1 : 0;
                return published
                    ? '<span class="badge bg-success">Đã xuất bản</span>'
                    : '<span class="badge bg-secondary">Chưa xuất bản</span>';
            }
        },
        {data:'is_featured',name:'is_featured',searchable:false,className:'text-center',render:function(data,type,row){const checked=data===true||data===1||data==='1';if(type!=='display')return checked?1:0;return '<input type="checkbox" class="product-featured-toggle" data-id="'+Number(row.id)+'" aria-label="Sản phẩm nổi bật" '+(checked?'checked':'')+'>'; }},
        {
            data: 'quantity',
            name: 'quantity',
        },
        {
            data: 'import_price',
            name: 'import_price'
        },
        {
            data: 'price',
            name: 'price',
        },
        {
            data:'effective_price',name:'effective_price',orderable:false,searchable:false,
            render:function(data,type){if(type!=='display')return data;return data===null?'':Number(data).toLocaleString('vi-VN');}
        },
        {
            data: 'category_id',
            name: 'category_id'
        },
        {
            data: 'view_count',
            name: 'view_count',
            width: '10%',
        },
    ];
</script>

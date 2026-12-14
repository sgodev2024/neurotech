<section id="product-list-controls" class="product-controls" aria-label="Tìm kiếm và lọc sản phẩm">
    <div class="product-controls-top">
        <div class="product-search-field">
            <label for="product-search">Tìm sản phẩm</label>
            <div id="product-search-host" class="product-search-host"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><circle cx="10" cy="10" r="6"/><path d="m15 15 6 6"/></svg></div>
        </div>
        <div class="product-page-size"><span>Hiển thị</span><div id="product-length-host"></div><span>/ trang</span></div>
    </div>
    <div class="product-filter-grid">
        <div class="product-filter-field"><label for="catalogueFilter">Danh mục sản phẩm</label><select id="catalogueFilter" class="form-select"><option value="">Tất cả danh mục</option></select></div>
        <div class="product-filter-field"><label for="attributeFilter">Thuộc tính</label><select id="attributeFilter" class="form-select"><option value="">Tất cả thuộc tính</option></select><select id="attributeValueFilter" class="form-select d-none mt-2" aria-label="Giá trị thuộc tính"><option value="">Tất cả giá trị</option></select></div>
        <div class="product-filter-field"><label for="publicationFilter">Trạng thái xuất bản</label><select id="publicationFilter" class="form-select"><option value="">Tất cả trạng thái</option><option value="published">Đã xuất bản</option><option value="unpublished">Chưa xuất bản</option></select></div>
        <div class="product-filter-field"><label for="featuredFilter">Sản phẩm nổi bật</label><select id="featuredFilter" class="form-select"><option value="">Tất cả sản phẩm</option><option value="featured">Sản phẩm nổi bật</option><option value="regular">Không nổi bật</option></select></div>
        <button type="button" id="resetCatalogueBtn" class="btn btn-outline-secondary product-reset"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M3 10a9 9 0 1 1 2 8M3 3v7h7"/></svg>Đặt lại</button>
    </div>
    <div id="product-bulk-host"></div>
</section>

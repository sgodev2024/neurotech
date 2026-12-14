<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Page;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PageController extends Controller
{
    /**
     * Danh sách trang
     */
    public function index()
    {
        $pages = Page::latest()->paginate(10);

        return view('backend.page.index', compact('pages'));
    }

    /**
     * Form thêm mới
     */
    public function create()
    {
        return view('backend.page.create');
    }

    /**
     * Lưu trang mới
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'title'   => 'required|string|max:255',
            'slug'    => 'required|string|max:255|unique:pages,slug',
            'content' => 'nullable',
            'status'  => 'required|boolean',
        ]);

        // Chuẩn hóa slug
        $data['slug'] = Str::slug($data['slug']);
        $data['content'] = $data['content'] ?? '';

        Page::create($data);

        return redirect()
            ->route('admin.page.index')
            ->with('success', 'Thêm trang thành công.');
    }

    /**
     * Form sửa
     */
    public function edit(Page $page)
    {
        return view('backend.page.edit', compact('page'));
    }

    /**
     * Cập nhật
     */
    public function update(Request $request, Page $page)
    {
        $data = $request->validate([
            'title'   => 'required|string|max:255',
            'slug'    => 'required|string|max:255|unique:pages,slug,' . $page->id,
            'content' => 'nullable',
            'status'  => 'required|boolean',
        ]);

        $data['slug'] = Str::slug($data['slug']);
        $data['content'] = $data['content'] ?? '';

        $page->update($data);

        return redirect()
            ->route('admin.page.index')
            ->with('success', 'Cập nhật trang thành công.');
    }

    /**
     * Xóa
     */
    public function destroy(Page $page)
    {
        $page->delete();

        return redirect()
            ->route('admin.page.index')
            ->with('success', 'Xóa trang thành công.');
    }

    public function toggleStatus(Page $page)
{
    $page->update([
        'status' => !$page->status
    ]);

    return back()->with('success', 'Đã cập nhật trạng thái.');
}
}
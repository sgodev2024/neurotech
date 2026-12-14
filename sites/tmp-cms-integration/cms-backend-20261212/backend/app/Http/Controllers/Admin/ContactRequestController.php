<?php

namespace App\Http\Controllers\Admin;

use Yajra\DataTables\Facades\DataTables;
use App\Http\Controllers\Controller;
use App\Models\ContactRequest;

class ContactRequestController extends Controller
{
    public function index()
    {
        // Request từ DataTable
        if (request()->ajax()) {

            $query = ContactRequest::query()->latest();

            return DataTables::of($query)

                ->addColumn('checkbox', function ($item) {
                    return '<input type="checkbox" class="checkboxItem" value="'.$item->id.'">';
                })

                ->addColumn('responsive', function () {
                    return '';
                })

                ->addColumn('created_at', function ($item) {
                    return $item->created_at->format('d/m/Y H:i');
                })

                ->addColumn('action', function ($item) {
                    return '
                        <a href="'.route('admin.contact.show', $item->id).'" class="btn btn-info btn-sm">Xem</a>
                    ';
                })

                ->rawColumns(['checkbox', 'action'])
                ->make(true);
        }

        // Request mở trang bình thường
        return view('backend.contact.index');
    }

    public function show(ContactRequest $contact)
    {
     
        if (!$contact->is_read) {
            $contact->update([
                'is_read' => 1
            ]);
        }
        return view('backend.contact.show', compact('contact'));
    }

    public function destroy(ContactRequest $contact)
    {
        $contact->delete();
        return back()->with('success', 'Xóa liên hệ thành công');
    }
}


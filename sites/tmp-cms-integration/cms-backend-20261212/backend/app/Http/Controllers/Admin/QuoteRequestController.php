<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\QuoteRequest;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class QuoteRequestController extends Controller
{
    public function index(Request $request)
    {
        $v = $request->validate(['q' => 'nullable|string|max:120', 'status' => ['nullable', Rule::in(array_keys(QuoteRequest::STATUSES))]]);
        $query = QuoteRequest::query()->orderByDesc('created_at')->orderByDesc('id');
        if ($v['status'] ?? null) {
            $query->where('status', $v['status']);
        }
        if ($term = trim($v['q'] ?? '')) {
            $query->where(function ($q) use ($term) {
                $q->where('id', 'like', '%'.$term.'%')->orWhereRaw('LOWER(contact) LIKE ?', ['%'.mb_strtolower($term).'%'])->orWhereRaw('LOWER(items) LIKE ?', ['%'.mb_strtolower($term).'%']);
            });
        }

        return view('backend.quote-requests.index', ['requests' => $query->paginate(20)->withQueryString(), 'counts' => QuoteRequest::selectRaw('status, COUNT(*) as aggregate')->groupBy('status')->pluck('aggregate', 'status'), 'statuses' => QuoteRequest::STATUSES, 'title' => 'Yêu cầu báo giá']);
    }

    public function show(QuoteRequest $quoteRequest)
    {
        return view('backend.quote-requests.show', ['rfq' => $quoteRequest->load('handler'), 'statuses' => QuoteRequest::STATUSES, 'title' => 'Chi tiết yêu cầu báo giá']);
    }

    public function update(Request $request, QuoteRequest $quoteRequest)
    {
        $v = $request->validate(['status' => ['required', Rule::in(array_keys(QuoteRequest::STATUSES))], 'internal_notes' => 'nullable|string|max:10000', 'version' => 'required|integer|min:1']);
        DB::transaction(function () use ($request, $quoteRequest, $v) {
            $rfq = QuoteRequest::whereKey($quoteRequest->id)->lockForUpdate()->firstOrFail();
            if ((int) $rfq->version !== (int) $v['version']) {
                throw ValidationException::withMessages(['version' => 'Yêu cầu đã được người khác cập nhật. Hãy tải lại trang trước khi lưu.']);
            }
            $rfq->status = $v['status'];
            $rfq->internal_notes = $v['internal_notes'] ?? null;
            $rfq->handled_by = $request->user('admin')->id;
            $rfq->version++;
            $rfq->save();
        });

        return redirect()->route('admin.quote-requests.show', $quoteRequest)->with('success', 'Đã cập nhật yêu cầu báo giá.');
    }

    public function pdf(QuoteRequest $quoteRequest)
    {
        return Pdf::loadView('api.quote', ['rfq' => $quoteRequest, 'items' => $quoteRequest->items ?? [], 'contact' => $quoteRequest->contact ?? []])->setOption('isRemoteEnabled', false)->download('yeu-cau-bao-gia-'.$quoteRequest->id.'.pdf');
    }
}

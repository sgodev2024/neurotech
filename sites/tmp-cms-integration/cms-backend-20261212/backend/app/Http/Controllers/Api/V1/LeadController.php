<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\SgoProduct;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class LeadController extends Controller
{
    public function contact(Request $r)
    {
        $v = $r->validate(['name' => 'required|string|max:120', 'phone' => ['required', 'regex:/^[0-9]{5,10}$/D'], 'email' => 'nullable|email|max:255', 'subject' => 'nullable|string|max:255', 'message' => 'required|string|max:5000', 'consent' => 'required|accepted']);
        $id = DB::table('contact_requests')->insertGetId(['name' => $v['name'], 'phone' => $v['phone'], 'email' => $v['email'] ?? '', 'subject' => $v['subject'] ?? 'Liên hệ An Vinh', 'message' => $v['message'], 'consent' => true, 'is_read' => false, 'created_at' => now(), 'updated_at' => now()]);

        return response()->json(['data' => ['id' => (string) $id]], 201);
    }

    public function store(Request $r)
    {
        $v = $r->validate(['contact.name' => 'required|string|max:120', 'contact.phone' => ['required', 'regex:/^[0-9]{5,10}$/D'], 'contact.email' => 'nullable|email|max:255', 'contact.company' => 'nullable|string|max:255', 'contact.tax' => 'nullable|string|max:30', 'items' => 'nullable|array|max:100', 'requirements' => 'nullable|string|max:5000', 'delivery_address' => 'nullable|string|max:1000', 'requested_delivery' => 'nullable|string|max:100', 'request_source' => 'nullable|string|max:100', 'items.*.sku' => 'required|string|max:100|distinct', 'items.*.quantity' => 'required|integer|min:1|max:999', 'items.*.unit' => 'nullable|string|max:30', 'notes' => 'nullable|string|max:5000', 'note' => 'nullable|string|max:5000', 'consent' => 'required|accepted']);
        abort_unless(! empty($v['items']) || ! empty($v['requirements']), 422, 'Chọn sản phẩm hoặc mô tả thiết bị cần báo giá.');
        $items = collect($v['items'] ?? [])->map(function ($line) {
            $p = SgoProduct::where('code', $line['sku'])->where('published', true)->firstOrFail();

            return ['sku' => $p->code, 'name' => $p->name, 'unit' => $p->unit, 'qty' => $line['quantity'], 'price' => $p->sell_mode === 'QUOTE_ONLY' || ! $p->price ? null : \App\Services\ProductPrice::value($p), 'spec' => $p->description_short ?? ''];
        });
        $id = (string) Str::uuid();
        $secret = Str::random(64);
        DB::table('anvinh_rfqs')->insert(['id' => $id, 'user_id' => $r->user()?->id, 'contact' => json_encode($v['contact'], JSON_UNESCAPED_UNICODE), 'items' => $items->toJson(JSON_UNESCAPED_UNICODE), 'notes' => $v['notes'] ?? $v['note'] ?? '', 'context' => json_encode(['note' => $v['notes'] ?? $v['note'] ?? '', 'requirements' => $v['requirements'] ?? '', 'delivery_address' => $v['delivery_address'] ?? '', 'requested_delivery' => $v['requested_delivery'] ?? '', 'request_source' => $v['request_source'] ?? 'selection'], JSON_UNESCAPED_UNICODE), 'status' => 'NEW', 'version' => 1, 'access_hash' => hash('sha256', $secret), 'consent' => true, 'created_at' => now(), 'updated_at' => now()]);
        $r->session()->put('rfq_access.'.$id, $secret);

        return response()->json(['data' => ['id' => $id, 'version' => 1, 'status' => 'NEW', 'downloadUrl' => url('/api/v1/rfqs/'.$id.'/quote.pdf')]], 201);
    }

    public function pdf(Request $r, string $id)
    {
        $rfq = DB::table('anvinh_rfqs')->where('id', $id)->first();
        abort_unless($rfq, 404);
        $owned = $r->user() && $rfq->user_id && (int) $r->user()->id === (int) $rfq->user_id;
        $secret = $r->session()->get('rfq_access.'.$id, '');
        abort_unless($owned || ($secret && hash_equals($rfq->access_hash, hash('sha256', $secret))), 404);

        $hotline = preg_replace('/[^0-9+]/', '', \App\Models\SgoContactChannel::where('icon','hotline')->value('url') ?? '0941960592');
        $pdf = Pdf::loadView('api.quote', ['rfq' => $rfq, 'items' => json_decode($rfq->items, true), 'contact' => json_decode($rfq->contact, true), 'context'=>json_decode($rfq->context ?? '{}',true) ?: [], 'hotline'=>preg_replace('/^(0\d{3})(\d{3})(\d{3})$/','$1.$2.$3',$hotline)])
            ->setPaper('a4')->setOption('isRemoteEnabled',false);
        $pdf->render();
        $pdf->getDomPDF()->getCanvas()->page_text(468, 813, 'Trang {PAGE_NUM} / {PAGE_COUNT}', $pdf->getDomPDF()->getFontMetrics()->getFont('DejaVu Sans'), 7, [0.4,0.46,0.53]);
        return $pdf->download('bao-gia-'.$id.'.pdf');
    }
}

<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ConfigPayment;
use App\Models\SgoOrder;
use App\Models\SgoProduct;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CheckoutController extends Controller
{
    private function productQuery(string $sku)
    {
        // Match the public API contract: an uncoded product uses its database ID.
        $coded = SgoProduct::where('code', $sku);
        if ($coded->exists()) return $coded;
        return SgoProduct::whereKey(ctype_digit($sku) ? (int) $sku : 0)
            ->where(fn ($q) => $q->whereNull('code')->orWhere('code', ''));
    }

    private function validatePayment(Request $r): void
    {
        $v = $r->validate(['payment_method' => 'required|in:COD,BANK']);
        $type = $v['payment_method'] === 'BANK' ? 'bacs' : 'cod';
        abort_unless(ConfigPayment::where('type', $type)->where('published', true)->exists(), 422, 'Phương thức thanh toán chưa được CMS kích hoạt.');
    }
    private function purchasable(SgoProduct $p, int $qty): void
    {
        abort_unless($p->published && $p->sell_mode === 'PUBLIC_PRICE' && \App\Services\ProductPrice::value($p) > 0 && ! in_array($p->stock_status, ['OUT_OF_STOCK', 'DISCONTINUED']) && $qty <= $p->quantity, 409, 'Sản phẩm cần báo giá hoặc không đủ tồn kho.');
    }

    public function cart(Request $r)
    {
        return response()->json(['data' => array_values($r->session()->get('api_cart', []))]);
    }

    public function cartPreview(Request $r)
    {
        $r->validate(['voucher' => 'nullable|string|max:100', 'selected_item_ids' => 'required|array|min:1', 'selected_item_ids.*' => 'integer|distinct']);
        abort_if($r->filled('voucher'), 422, 'Chưa hỗ trợ mã ưu đãi. Vui lòng liên hệ An Vinh.');
        $cart = $r->session()->get('api_cart', []);
        $subtotal = 0;
        foreach ($r->selected_item_ids as $id) {
            abort_unless(isset($cart[$id]), 409, 'Sản phẩm đã thay đổi trong giỏ.');
            $p = SgoProduct::findOrFail($id);
            $this->purchasable($p, $cart[$id]['qty']);
            $subtotal += \App\Services\ProductPrice::value($p) * $cart[$id]['qty'];
        }

        return response()->json(['data' => ['subtotal' => $subtotal, 'discount' => 0, 'shipping' => null, 'total' => null, 'message' => 'Đã cập nhật giá sản phẩm; phí giao hàng được xác nhận khi đặt hàng.']]);
    }

    public function add(Request $r)
    {
        $v = $r->validate(['sku' => 'required|string|max:100', 'quantity' => 'required|integer|min:1|max:999', 'unit' => 'nullable|string|max:30']);
        $p = $this->productQuery($v['sku'])->firstOrFail();
        $cart = $r->session()->get('api_cart', []);
        $qty = ($cart[$p->id]['qty'] ?? 0) + $v['quantity'];
        $this->purchasable($p, $qty);
        $cart[$p->id] = ['id' => $p->id, 'qty' => $qty, 'unit' => $p->unit, 'selected' => true, 'priceSeen' => \App\Services\ProductPrice::value($p)];
        $r->session()->put('api_cart', $cart);

        return $this->cart($r);
    }

    public function update(Request $r, int $id)
    {
        $cart = $r->session()->get('api_cart', []);
        abort_unless(isset($cart[$id]), 404);
        if ($r->isMethod('delete')) {
            unset($cart[$id]);
        } else {
            $v = $r->validate(['qty' => 'sometimes|required|integer|min:1|max:999', 'selected' => 'sometimes|required|boolean']);
            $p = SgoProduct::findOrFail($id);
            $this->purchasable($p, $v['qty'] ?? $cart[$id]['qty']);
            $cart[$id] = array_merge($cart[$id], $v, ['priceSeen' => \App\Services\ProductPrice::value($p)]);
        }
        $r->session()->put('api_cart', $cart);

        return $this->cart($r);
    }

    private function lines(Request $r, bool $lock = false): array
    {
        $v = $r->validate(['items' => 'required|array|min:1|max:100', 'items.*.sku' => 'required|string|distinct|max:100', 'items.*.quantity' => 'required|integer|min:1|max:999', 'shipping_method' => 'required|in:delivery,pickup']);
        $lines = [];
        // Stable ordering prevents opposite lock acquisition when two customers order the same SKUs.
        $items = collect($v['items'])->sortBy('sku');
        foreach ($items as $item) {
            $q = $this->productQuery($item['sku']);
            if ($lock) {
                $q->lockForUpdate();
            }
            $p = $q->firstOrFail();
            $this->purchasable($p, $item['quantity']);
            $lines[] = ['product' => $p, 'qty' => $item['quantity'], 'price' => \App\Services\ProductPrice::value($p)];
        }

        return $lines;
    }

    private function totals(Request $r, array $lines): array
    {
        $subtotal = collect($lines)->sum(fn ($l) => $l['price'] * $l['qty']);
        $shipping = $r->shipping_method === 'pickup' ? 0 : (collect($lines)->contains(fn ($l) => $l['product']->shipping_fee === null) ? null : collect($lines)->sum(fn ($l) => (int) $l['product']->shipping_fee * $l['qty']));

        return ['subtotal' => $subtotal, 'shipping' => $shipping, 'total' => $shipping === null ? null : $subtotal + $shipping];
    }

    private function fingerprint(Request $r, array $lines): string
    {
        return hash('sha256', json_encode([$r->input('delivery_address'), $r->shipping_method, $r->payment_method, collect($lines)->map(fn ($l) => [$l['product']->id, $l['qty'], $l['price'], $l['product']->shipping_fee])->all()]));
    }

    public function preview(Request $r)
    {
        $this->validatePayment($r);
        $lines = $this->lines($r);
        $totals = $this->totals($r, $lines);
        $token = Str::random(64);
        $r->session()->put('checkout_preview', ['token' => $token, 'hash' => $this->fingerprint($r, $lines), 'expires' => time() + 900]);

        return response()->json(['data' => array_merge($totals, ['changed' => false, 'token' => $token])]);
    }

    public function store(Request $r)
    {
        $this->validatePayment($r);
        $v = $r->validate(['contact.name' => 'required|string|max:120', 'contact.phone' => ['required', 'regex:/^[0-9]{5,10}$/D'], 'contact.email' => 'nullable|email|max:255', 'contact.company' => 'nullable|string|max:255', 'contact.tax' => 'nullable|string|max:30', 'delivery_address' => 'required|string|max:1000', 'payment_method' => 'required|in:COD,BANK', 'consent' => 'required|accepted', 'note' => 'nullable|string|max:5000', 'preview_token' => 'required|string', 'selected_cart_item_ids' => 'nullable|array', 'selected_cart_item_ids.*' => 'integer|distinct']);
        $order = DB::transaction(function () use ($r, $v) {
            $lines = $this->lines($r, true);
            $totals = $this->totals($r, $lines);
            $preview = $r->session()->get('checkout_preview');
            abort_unless($preview && $preview['expires'] >= time() && hash_equals($preview['token'], $v['preview_token']) && hash_equals($preview['hash'], $this->fingerprint($r, $lines)), 409, 'Vui lòng xác nhận lại giá và phí giao hàng.');
            $id = DB::table('sgo_orders')->insertGetId(['code' => 'AV-'.Str::upper(Str::random(12)), 'fullname' => $v['contact']['name'], 'first_name' => $v['contact']['name'], 'last_name' => '', 'country' => 'VN', 'city' => '', 'company_name' => $v['contact']['company'] ?? null, 'tax_code' => $v['contact']['tax'] ?? null, 'address' => $v['delivery_address'], 'phone' => $v['contact']['phone'], 'email' => $v['contact']['email'] ?? '', 'notes' => $v['note'] ?? null, 'payment_method' => $v['payment_method'] === 'BANK' ? 'bacs' : 'cod', 'payment_status' => 0, 'deposit_amount' => 0, 'status' => 'pending', 'user_id' => $r->user()?->id, 'shipping_fee_pending' => $totals['shipping'] === null, 'total_price' => $totals['total'] ?? $totals['subtotal'], 'created_at' => now(), 'updated_at' => now()]);
            foreach ($lines as $l) {
                DB::table('sgo_products')->where('id', $l['product']->id)->decrement('quantity', $l['qty']);
                DB::table('order_product')->insert(['order_id' => $id, 'product_id' => $l['product']->id, 'p_name' => $l['product']->name, 'p_image' => $l['product']->image ?? '', 'p_price' => $l['price'], 'p_qty' => $l['qty'], 'p_sku' => $l['product']->code, 'p_unit' => $l['product']->unit, 'p_spec' => $l['product']->description_short]);
            }

            return SgoOrder::with('products')->findOrFail($id);
        });
        $r->session()->put('guest_orders.'.$order->code, true);
        $cart = $r->session()->get('api_cart', []);
        foreach ($v['selected_cart_item_ids'] ?? [] as $id) {
            if ($order->products->contains('id', $id)) {
                unset($cart[$id]);
            }
        }
        $r->session()->put('api_cart', $cart);

        app()->terminating(function () use ($order) {
            event(new \App\Events\OrderPlaced($order));
        });

        return response()->json(['data' => $this->orderData($order)], 201);
    }

    public function order(Request $r, string $id)
    {
        $o = SgoOrder::with('products')->where('code', $id)->firstOrFail();
        abort_unless(($r->user() && $o->user_id && (int) $o->user_id === (int) $r->user()->id) || $r->session()->get('guest_orders.'.$o->code) === true, 404);

        return response()->json(['data' => $this->orderData($o)]);
    }

    public function orderData(SgoOrder $o): array
    {
        $bank = $o->payment_method === 'bacs' ? ConfigPayment::where('type', 'bacs')->where('published', true)->first() : null;

        $accounts=[];
        if($bank){
            $details=$bank->account_details??[];
            $names=$details['account_name']??[];$numbers=$details['account_number']??[];$codes=$details['bank_code']??[];
            $bankNames=\App\Services\BankDirectory::names();
            foreach($numbers as $index=>$number){if(trim((string)$number)==='')continue;$code=$codes[$index]??$bank->bank_code;
                $accounts[]=['accountName'=>$names[$index]??'','accountNumber'=>(string)$number,'bankName'=>$bankNames[$code]??(string)$code];
            }
            if(!$accounts&&$bank->account_number)$accounts[]=['accountName'=>'','accountNumber'=>(string)$bank->account_number,'bankName'=>$bankNames[$bank->bank_code]??(string)$bank->bank_code];
        }
        return ['id' => $o->code, 'customerId' => (string) ($o->user_id ?? 'guest'), 'createdAt' => $o->created_at->toIso8601String(), 'status' => match ($o->status) {
            'confirmed' => 'CONFIRMED','completed' => 'DELIVERED','cancelled' => 'CANCELLED',default => 'PENDING'
        }, 'payment' => (int) $o->payment_status === 1 ? 'paid' : 'unpaid', 'shipment' => $o->status === 'completed' ? 'delivered' : 'pending', 'items' => $o->products->map(fn ($p) => ['sku' => $p->pivot->p_sku ?? $p->code, 'name' => $p->pivot->p_name, 'unit' => $p->pivot->p_unit ?? $p->unit, 'qty' => (int) $p->pivot->p_qty, 'price' => (float) $p->pivot->p_price, 'spec' => $p->pivot->p_spec ?? $p->description_short ?? '']), 'subtotal' => $o->products->sum(fn ($p) => (float) $p->pivot->p_price * (int) $p->pivot->p_qty), 'discount' => 0, 'shipping' => $o->shipping_fee_pending ? null : (float) $o->total_price - $o->products->sum(fn ($p) => (float) $p->pivot->p_price * (int) $p->pivot->p_qty), 'total' => $o->shipping_fee_pending ? null : (float) $o->total_price, 'contact' => ['payment' => $o->payment_method === 'bacs' ? 'BANK' : 'COD', 'name' => $o->fullname, 'phone' => $o->phone, 'email' => $o->email, 'address' => $o->address, 'company' => $o->company_name ?? '', 'tax' => $o->tax_code ?? ''], 'history' => [], 'mock' => false, 'bankTransfer' => $bank ? ['accounts'=>$accounts, 'bankCode' => $bank->bank_code, 'accountNumber' => $bank->account_number, 'accountDetails' => $bank->account_details, 'qrUrl' => ($bank->qr_code ?? ($bank->account_details['qr_code'] ?? null)) ? showImage($bank->qr_code ?? $bank->account_details['qr_code']) : null, 'reference' => $o->code, 'amount' => $o->shipping_fee_pending ? null : (float) $o->total_price] : null];
    }
}

<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PaymentWebhookController extends Controller
{
    // payOS payment-requests signature: https://payos.vn/docs/tich-hop-webhook/kiem-tra-du-lieu-voi-signature/
    public static function signature(array $data, string $key): string
    {
        ksort($data);
        $parts = [];
        foreach ($data as $k => $v) {
            if ($v === null || $v === 'null' || $v === 'undefined') {
                $v = '';
            }
            if (is_array($v)) {
                $v = json_encode(array_map(function ($item) {
                    if (is_array($item)) {
                        ksort($item);
                    }

return $item;
                }, $v), JSON_UNESCAPED_UNICODE);
            }
            $parts[] = $k.'='.(string) $v;
        }

        return hash_hmac('sha256', implode('&', $parts), $key);
    }

    public function __invoke(Request $r)
    {
        $key = config('services.payos.checksum_key');
        abort_unless(config('services.payos.enabled') && is_string($key) && $key !== '', 503, 'Thanh toán trực tuyến chưa được cấu hình.');
        $v = $r->validate(['signature' => 'required|string|size:64', 'data' => 'required|array', 'data.orderCode' => 'required|integer|min:1', 'data.amount' => 'required|integer|min:1', 'data.reference' => 'required|string|max:255', 'data.currency' => 'required|in:VND', 'data.code' => 'required|in:00']);
        abort_unless(hash_equals(self::signature($v['data'], $key), $v['signature']), 401, 'Chữ ký không hợp lệ.');
        DB::transaction(function () use ($v) {
            $a = DB::table('payment_attempts')->where('provider_code', (string) $v['data']['orderCode'])->lockForUpdate()->first();
            abort_unless($a, 404);
            abort_unless((int) $a->amount === (int) $v['data']['amount'], 409, 'Số tiền không khớp.');
            if ($a->status === 'paid') {
                abort_unless($a->reference === $v['data']['reference'], 409);

                return;
            }
            $order = DB::table('sgo_orders')->where('id', $a->order_id)->lockForUpdate()->first();
            abort_unless($order && $order->status !== 'cancelled' && !$order->shipping_fee_pending, 409);
            abort_if(DB::table('payment_attempts')->where('reference', $v['data']['reference'])->exists(), 409);
            $paid = (int) $order->deposit_amount + (int) $a->amount;
            abort_if($paid > (int) $order->total_price, 409, 'Giao dịch vượt số tiền còn lại.');
            DB::table('payment_attempts')->where('id', $a->id)->update(['reference' => $v['data']['reference'], 'status' => 'paid', 'updated_at' => now()]);
            DB::table('sgo_orders')->where('id', $order->id)->update(['payment_status' => $paid === (int) $order->total_price ? 1 : 2, 'deposit_amount' => $paid, 'updated_at' => now()]);
            DB::table('transaction_histories')->insert(['sgo_order_id' => $order->id, 'transaction_amount' => $a->amount, 'transaction_notes' => 'payOS '.$v['data']['reference'], 'transaction_date' => now(), 'created_at' => now(), 'updated_at' => now()]);
        });

        return response()->json(['data' => ['received' => true]]);
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SgoOrder;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderApiController extends Controller
{
    /**
     * Verify API authentication via X-API-KEY header or Bearer token.
     */
    protected function authenticate(Request $request): bool
    {
        $expectedKey = config('services.huongchat_api.key');
        
        $providedKey = $request->header('X-API-KEY') ?: $request->bearerToken();

        return !empty($expectedKey) && !empty($providedKey) && hash_equals((string) $expectedKey, (string) $providedKey);
    }

    /**
     * Get paginated order list.
     */
    public function index(Request $request): JsonResponse
    {
        if (!$this->authenticate($request)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized: Invalid or missing API key',
            ], 401);
        }

        $query = SgoOrder::query()->with('products');

        // Search by code, customer name, phone, or email
        if ($request->filled('search')) {
            $search = trim($request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                  ->orWhere('id', 'like', "%{$search}%")
                  ->orWhere('fullname', 'like', "%{$search}%")
                  ->orWhere('first_name', 'like', "%{$search}%")
                  ->orWhere('last_name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        // Filter by order status
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        // Filter by payment status
        if ($request->has('payment_status') && $request->input('payment_status') !== '' && $request->input('payment_status') !== null) {
            $query->where('payment_status', $request->input('payment_status'));
        }

        // Filter by date range (created_at)
        if ($request->filled('start_date')) {
            $query->whereDate('created_at', '>=', $request->input('start_date'));
        }
        if ($request->filled('end_date')) {
            $query->whereDate('created_at', '<=', $request->input('end_date'));
        }

        // Order by latest
        $query->orderBy('created_at', 'desc')->orderBy('id', 'desc');

        $perPage = min(max((int) $request->input('per_page', 20), 1), 100);
        $orders = $query->paginate($perPage);

        $data = $orders->getCollection()->map(function (SgoOrder $order) {
            return $this->formatOrder($order);
        });

        return response()->json([
            'success' => true,
            'data' => $data,
            'pagination' => [
                'current_page' => $orders->currentPage(),
                'per_page' => $orders->perPage(),
                'total' => $orders->total(),
                'last_page' => $orders->lastPage(),
            ],
        ]);
    }

    /**
     * Get single order details.
     */
    public function show(Request $request, $id): JsonResponse
    {
        if (!$this->authenticate($request)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized: Invalid or missing API key',
            ], 401);
        }

        $order = SgoOrder::with('products')->find($id);

        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => 'Đơn hàng không tồn tại',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $this->formatOrder($order, true),
        ]);
    }

    /**
     * Format SgoOrder entity to API response.
     */
    protected function formatOrder(SgoOrder $order, bool $includeDetails = false): array
    {
        $code = !empty($order->code) ? $order->code : 'HC-' . str_pad((string) $order->id, 5, '0', STR_PAD_LEFT);
        $fullNameCombined = trim(($order->first_name ?? '') . ' ' . ($order->last_name ?? ''));
        $customerName = !empty($order->fullname) ? $order->fullname : (!empty($fullNameCombined) ? $fullNameCombined : $order->customer_display_name);
        $displayAddress = $order->display_address;


        $statusTextMap = [
            'pending' => 'Chờ xử lý',
            'confirmed' => 'Đã xác nhận',
            'completed' => 'Đã hoàn thành',
            'cancelled' => 'Đã hủy',
        ];

        $paymentStatusTextMap = [
            '0' => 'Chờ thanh toán',
            '1' => 'Đã thanh toán',
            '2' => 'Thanh toán đặt cọc',
            '3' => 'Thất bại',
            '4' => 'Đã hủy',
            'cancelled' => 'Đã hủy',
        ];

        $paymentMethodTextMap = [
            'cod' => 'Thanh toán khi nhận hàng (COD)',
            'bacs' => 'Chuyển khoản ngân hàng',
            'deposit' => 'Thanh toán đặt cọc',
        ];

        $paymentStatusKey = (string) $order->payment_status;

        $formatted = [
            'id' => $order->id,
            'code' => $code,
            'customer_name' => $customerName,
            'phone' => $order->phone ?: '',
            'email' => $order->email ?: '',
            'address' => $displayAddress ?: '',
            'total_price' => (float) $order->total_price,
            'deposit_amount' => (float) ($order->deposit_amount ?? 0),
            'payment_method' => $order->payment_method ?: '',
            'payment_method_text' => $paymentMethodTextMap[$order->payment_method] ?? ($order->payment_method ?: 'Chưa xác định'),
            'payment_status' => (int) $order->payment_status,
            'payment_status_text' => $paymentStatusTextMap[$paymentStatusKey] ?? 'Chờ thanh toán',
            'status' => $order->status ?: 'pending',
            'status_text' => $statusTextMap[$order->status] ?? ($order->status ?: 'Chờ xử lý'),
            'notes' => $order->notes ?: '',
            'items_count' => $order->products ? $order->products->count() : 0,
            'created_at' => $order->created_at ? $order->created_at->toIso8601String() : null,
            'updated_at' => $order->updated_at ? $order->updated_at->toIso8601String() : null,
        ];

        if ($includeDetails) {
            $formatted['products'] = $order->products->map(function ($product) {
                return [
                    'id' => $product->id,
                    'name' => $product->pivot->p_name ?? $product->name ?? '',
                    'image' => $product->pivot->p_image ?? $product->image ?? '',
                    'price' => (float) ($product->pivot->p_price ?? $product->price ?? 0),
                    'quantity' => (int) ($product->pivot->p_qty ?? 1),
                ];
            })->values()->all();
        }

        return $formatted;
    }
}

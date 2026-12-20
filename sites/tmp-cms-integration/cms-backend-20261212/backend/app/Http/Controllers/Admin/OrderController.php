<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\OrderStatus;
use App\Mail\OrderStatusMail;
use App\Models\SgoOrder;
use App\Models\SgoOrderDetail;
use App\Models\TransactionHistory;
use Barryvdh\DomPDF\Facade\Pdf;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $page = 'Đơn hàng';
        $title = 'Danh sách dơn hàng';
        if ($request->ajax()) {
            return datatables()->of(SgoOrder::select(['code', 'id', 'user_id', 'fullname', 'email', 'payment_method', 'phone', 'total_price', 'shipping_fee_pending', 'status', 'created_at', 'payment_status'])->get())
                ->addColumn('total_price', function ($row) {
                    return number_format($row->total_price, 0, ',', '.') . ' VND' . ($row->shipping_fee_pending?' · Chờ phí vận chuyển':'');
                })
                ->addColumn('email', function ($row) {
                    return "
                    <p>$row->fullname</p>
                    <p>$row->email</p>
                    <p>$row->phone</p>
                    ";
                })
                ->addColumn('customer_type', function ($row) {
                    if ($row->user_id) {
                        return '<span class="customer-badge customer-registered">
                    <i class="fas fa-user text-success"></i>
                    Có tài khoản
                </span>';
                    }

                    return '<span class="customer-badge customer-guest">
                <i class="fas fa-user text-muted"></i>
                Khách vãng lai
            </span>';
                })
                ->addColumn('id', function ($row) {
                    return '<a href="' . route('admin.order.detail', $row->id) . '">' . $row->id . '</a>';
                })
                ->addColumn('payment_method', function ($row) {
                    if ($row->payment_method == 'cod') {
                        return 'Thanh toán khi nhận hàng (COD)';
                    } elseif ($row->payment_method == 'bacs') {
                        return 'Thanh toán chuyển khoản';
                    } else {
                        return 'Thanh toán đặt cọc';
                    };
                })
                ->addColumn('status', function ($row) {
                    return statusColor($row->status);
                })
                ->addColumn('payment_status', function ($row) {
                    return paymentStatus($row->payment_status);
                })
                ->addColumn('created_at', function ($row) {
                    return Carbon::parse($row->created_at)->format('d/m/Y');
                })
                ->addColumn('action', function ($row) {
                    return '<a class="btn btn-sm btn-outline-primary" href="'.e(route('admin.order.detail', $row->id)).'">Xem</a> <button type="button" class="btn btn-sm btn-outline-danger delete-order" data-url="'.e(route('admin.order.destroy', $row->id)).'">Xóa</button>';
                })
                ->rawColumns([
                    'action',
                    'id',
                    'email',
                    'customer_type',
                    'payment_method',
                    'status',
                    'payment_status'
                ])
                ->addIndexColumn()
                ->make(true);
        }
        return view('backend.order.index', compact('page', 'title'));
    }

    public function destroy(string $id)
    {
        SgoOrder::findOrFail($id)->delete();
        return response()->json(['message' => 'Đã xóa đơn hàng khỏi danh sách.']);
    }

    public function detail($id)
    {
        $page = 'Đơn hàng';
        $title = 'Thông tin đơn hàng';
        // Lấy đơn hàng từ bảng sgo_orders
        $orderItems = SgoOrder::with('products')->where('id', $id)->firstOrFail();

        // Trả về thông tin chi tiết sản phẩm dưới dạng JSON
        return view('backend.order.detail', compact('orderItems', 'page', 'title'));
    }

    public function updateOrderStatus(Request $request)
    {
        try {
            $order = SgoOrder::findOrFail($request->id);

            $orderDetails = SgoOrderDetail::where('order_id', $order->id)->first();

            $order->status = $request->input('order_status');

            Mail::to($order->email)->send(new OrderStatus($order, $orderDetails));

            $order->save();

            return response()->json(['success' => true]);
        } catch (Exception $e) {
            Log::error("Failed to change this order's status: " . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Cập nhật trạng thái đơn hàng thất bại', 'error' => $e->getMessage()]);
        }
    }

    public function exportPDF(Request $request)
    {
        $orderId = $request->input('order_id');

        $order = SgoOrder::with('products')->find($orderId);

        if (!$order) {
            return response()->json(['error' => 'Order not found'], 404);
        }

        $pdf = Pdf::loadView('invoices.template', compact('order'));

        return $pdf->download('hoa-don-' . $orderId . '.pdf');
    }

    public function changeOrderStatus(Request $request)
    {
        $order = SgoOrder::query()->findOrFail($request->orderId);

        $status = changeStatus($order->status);

        if ($status == 'completed') {
            if ($order->payment_status != 1) {
                return response()->json([
                    'status' => false,
                    'message' => 'Vui lòng xác nhận thanh toán trước khi toàn tất đơn hàng!'
                ], 400);
            }
        }

        $order->status = $status;

        $order->save();

        if ($order->status == 'confirmed') Mail::to($order->email)->send(new OrderStatusMail($order));

        return response()->json([
            'status' => true,
            'value' => $order->status
        ]);
    }

    public function cancelOrder(Request $request, string $id)
    {
        $request->validate(
            [
                'reason' => 'required|min:5|max:100'
            ]
        );

        $order = SgoOrder::query()->findOrFail($id);

        if ($order->status == 'completed') {
            return response()->json([
                'status' => false,
                'message' => 'Không thể hủy khi đơn hàng đã hoàn thành.'
            ]);
        }

        $order->status = 'cancelled';
        $order->reason = $request->reason;
        $order->updated_at = now();

        $order->save();

        Mail::to($order->email)->send(new OrderStatusMail($order));

        return response()->json([
            'status' => true,
            'message' => 'Đơn hàng đã hủy thành công.',
            'reason' => $order->reason
        ]);
    }

    public function confirmShipping(Request $request, string $id)
    {
        $values=$request->validate(['shipping_fee'=>'required|integer|min:0|max:100000000']);
        \Illuminate\Support\Facades\DB::transaction(function()use($values,$id){
            $order=SgoOrder::whereKey($id)->lockForUpdate()->firstOrFail();
            abort_unless($order->shipping_fee_pending && $order->status!=='cancelled' && (int)$order->payment_status===0,409,'Đơn hàng không còn chờ xác nhận phí vận chuyển.');
            $subtotal=$order->products()->get()->sum(fn($p)=>(float)$p->pivot->p_price*(int)$p->pivot->p_qty);
            $order->total_price=$subtotal+$values['shipping_fee'];
            $order->shipping_fee_pending=false;
            $order->save();
        });
        return back()->with('success','Đã xác nhận phí vận chuyển và cập nhật tổng thanh toán.');
    }

    public function confirmPayment(string $id)
    {
        $order = SgoOrder::query()->findOrFail($id);

        abort_if($order->shipping_fee_pending,409,'Vui lòng xác nhận phí vận chuyển trước khi xác nhận thanh toán.');

        if ($order->payment_method == 'currency' && $order->deposit_amount < $order->total_price) {
            return response()->json([
                'status' => false,
                'message' => 'Số tiền còn thiếu. Vui lòng kiểm tra lại.'
            ], 400);
        }

        if ($order->status == 'pending') {
            return response()->json([
                'status' => false,
                'message' => 'Đơn hàng chưa được xác nhận.'
            ], 400);
        }

        $order->payment_status = 1;
        $order->updated_at = now();
        $order->save();

        return response()->json([
            'status' => true,
            'message' => 'Xác nhận thanh toán thành công.'
        ]);
    }

    public function transferHistory()
    {

        if (request()->ajax()) {
            return datatables()->of(
                TransactionHistory::query()->with('order.user')->orderBy('sgo_order_id', 'desc')
                    ->latest('transaction_date')->get()
            )
                ->addColumn('transaction_amount', function ($row) {
                    return formatAmount($row->transaction_amount) . ' VND';
                })
                ->addColumn('total_price', function ($row) {
                    return formatAmount($row->order->total_price) . ' VND';
                })
                ->addColumn('email', function ($row) {
                    $order = $row->order;
                    $name = $order?->customer_display_name ?? 'Khách vãng lai';
                    $email = $order?->email ?? '';
                    $phone = $order?->phone ?? '';

                    return "
                    <p>" . e($name) . "</p>
                    <p>" . e($email) . "</p>
                    <p>" . e($phone) . "</p>
                    ";
                })
                ->addColumn('code', function ($row) {
                    return '<a href="' . route('admin.order.detail', $row->order->id) . '">' . $row->order->code . '</a>';
                })
                ->addColumn('transaction_date', function ($row) {
                    return Carbon::parse($row->transaction_date)->format('d/m/Y');
                })
                ->rawColumns(['transaction_date', 'code', 'email', 'transaction_notes'])
                ->addIndexColumn()
                ->make(true);
        }
        return view('backend.order.ransfer-history');
    }
}

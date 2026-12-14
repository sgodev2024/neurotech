<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thông báo đơn hàng mới #{{ $order->code }}</title>
</head>
<body style="margin: 0; padding: 24px 0; background-color: #f4f6f8; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #2d3748; line-height: 1.6;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color: #f4f6f8; padding: 20px 0;">
        <tr>
            <td align="center">
                <table role="presentation" width="620" cellspacing="0" cellpadding="0" border="0" style="max-width: 620px; width: 100%; background-color: #ffffff; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 18px rgba(0,0,0,0.06); border: 1px solid #e2e8f0;">
                    <!-- Header -->
                    <tr>
                        <td style="background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); padding: 32px 28px; text-align: center; color: #ffffff;">
                            <h1 style="margin: 0 0 6px; font-size: 22px; font-weight: 700; color: #ffffff; letter-spacing: 0.5px;">THÔNG BÁO ĐƠN HÀNG MỚI</h1>
                            <p style="margin: 0; font-size: 14px; color: #94a3b8;">Hệ thống vừa ghi nhận đơn hàng mới từ website</p>
                        </td>
                    </tr>

                    <!-- Order Summary Badge -->
                    <tr>
                        <td style="padding: 24px 28px 12px;">
                            <table width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color: #f8fafc; border-radius: 8px; border: 1px dashed #cbd5e1; padding: 14px 18px;">
                                <tr>
                                    <td style="font-size: 14px; color: #475569;">
                                        Mã đơn hàng: <strong style="font-size: 16px; color: #0f172a;">#{{ $order->code }}</strong>
                                    </td>
                                    <td align="right" style="font-size: 13px; color: #64748b;">
                                        {{ $order->created_at ? $order->created_at->format('H:i d/m/Y') : now()->format('H:i d/m/Y') }}
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Customer Info -->
                    <tr>
                        <td style="padding: 12px 28px;">
                            <h3 style="margin: 0 0 12px; font-size: 15px; font-weight: 700; color: #0f172a; text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 2px solid #e2e8f0; padding-bottom: 6px;">
                                Thông tin khách hàng
                            </h3>
                            <table width="100%" cellspacing="0" cellpadding="6" border="0" style="font-size: 14px;">
                                <tr>
                                    <td width="35%" style="color: #64748b; font-weight: 500;">Họ và tên:</td>
                                    <td width="65%" style="color: #0f172a; font-weight: 600;">{{ $order->fullname }}</td>
                                </tr>
                                <tr>
                                    <td style="color: #64748b; font-weight: 500;">Số điện thoại:</td>
                                    <td style="color: #0f172a; font-weight: 600;">
                                        <a href="tel:{{ $order->phone }}" style="color: #0284c7; text-decoration: none;">{{ $order->phone }}</a>
                                    </td>
                                </tr>
                                <tr>
                                    <td style="color: #64748b; font-weight: 500;">Email:</td>
                                    <td style="color: #0f172a;">{{ $order->email ?: 'Không có' }}</td>
                                </tr>
                                <tr>
                                    <td style="color: #64748b; font-weight: 500;">Địa chỉ giao hàng:</td>
                                    <td style="color: #0f172a;">{{ $order->display_address }}</td>
                                </tr>
                                @if(!empty($order->notes))
                                <tr>
                                    <td style="color: #64748b; font-weight: 500;">Ghi chú:</td>
                                    <td style="color: #b45309; font-style: italic;">{{ $order->notes }}</td>
                                </tr>
                                @endif
                                <tr>
                                    <td style="color: #64748b; font-weight: 500;">Phương thức thanh toán:</td>
                                    <td style="color: #0f172a; font-weight: 600;">
                                        @if($order->payment_method === 'bacs')
                                            Chuyển khoản ngân hàng
                                        @elseif($order->payment_method === 'cod')
                                            Thanh toán khi nhận hàng (COD)
                                        @else
                                            {{ strtoupper($order->payment_method) }}
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <td style="color: #64748b; font-weight: 500;">Trạng thái đơn hàng:</td>
                                    <td>
                                        @if($order->status === 'pending')
                                            <span style="display: inline-block; padding: 2px 10px; background-color: #fef3c7; color: #b45309; border-radius: 99px; font-size: 12px; font-weight: 600;">Chờ xử lý</span>
                                        @elseif($order->status === 'confirmed')
                                            <span style="display: inline-block; padding: 2px 10px; background-color: #dbeafe; color: #1d4ed8; border-radius: 99px; font-size: 12px; font-weight: 600;">Đã xác nhận</span>
                                        @elseif($order->status === 'completed')
                                            <span style="display: inline-block; padding: 2px 10px; background-color: #dcfce7; color: #15803d; border-radius: 99px; font-size: 12px; font-weight: 600;">Hoàn thành</span>
                                        @elseif($order->status === 'cancelled')
                                            <span style="display: inline-block; padding: 2px 10px; background-color: #fee2e2; color: #b91c1c; border-radius: 99px; font-size: 12px; font-weight: 600;">Đã hủy</span>
                                        @else
                                            <span style="display: inline-block; padding: 2px 10px; background-color: #f1f5f9; color: #475569; border-radius: 99px; font-size: 12px; font-weight: 600;">{{ ucfirst($order->status) }}</span>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <td style="color: #64748b; font-weight: 500;">Trạng thái thanh toán:</td>
                                    <td>
                                        @if($order->payment_status == 1)
                                            <span style="display: inline-block; padding: 2px 10px; background-color: #dcfce7; color: #15803d; border-radius: 99px; font-size: 12px; font-weight: 600;">Đã thanh toán</span>
                                        @else
                                            <span style="display: inline-block; padding: 2px 10px; background-color: #fef3c7; color: #b45309; border-radius: 99px; font-size: 12px; font-weight: 600;">Chờ thanh toán (Pending)</span>
                                        @endif
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Product Table -->
                    <tr>
                        <td style="padding: 16px 28px;">
                            <h3 style="margin: 0 0 12px; font-size: 15px; font-weight: 700; color: #0f172a; text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 2px solid #e2e8f0; padding-bottom: 6px;">
                                Chi tiết sản phẩm
                            </h3>
                            <table width="100%" cellspacing="0" cellpadding="8" border="0" style="font-size: 13px; border-collapse: collapse;">
                                <thead>
                                    <tr style="background-color: #f1f5f9; color: #475569; text-align: left; font-size: 12px; text-transform: uppercase;">
                                        <th style="padding: 8px 10px; border-bottom: 1px solid #cbd5e1;">Sản phẩm</th>
                                        <th style="padding: 8px 10px; border-bottom: 1px solid #cbd5e1; text-align: center;">SL</th>
                                        <th style="padding: 8px 10px; border-bottom: 1px solid #cbd5e1; text-align: right;">Đơn giá</th>
                                        <th style="padding: 8px 10px; border-bottom: 1px solid #cbd5e1; text-align: right;">Thành tiền</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($order->products as $prod)
                                        @php
                                            $qty = $prod->pivot->p_qty ?? 1;
                                            $price = $prod->pivot->p_price ?? $prod->price;
                                            $subtotal = $qty * $price;
                                        @endphp
                                        <tr style="border-bottom: 1px solid #f1f5f9;">
                                            <td style="padding: 10px 10px; color: #0f172a; font-weight: 600;">
                                                {{ $prod->pivot->p_name ?? $prod->name }}
                                            </td>
                                            <td style="padding: 10px 10px; text-align: center; color: #475569;">
                                                {{ $qty }}
                                            </td>
                                            <td style="padding: 10px 10px; text-align: right; color: #475569;">
                                                {{ number_format($price, 0, ',', '.') }}₫
                                            </td>
                                            <td style="padding: 10px 10px; text-align: right; color: #0f172a; font-weight: 600;">
                                                {{ number_format($subtotal, 0, ',', '.') }}₫
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <td colspan="3" style="padding: 14px 10px 6px; text-align: right; font-weight: 700; font-size: 14px; color: #0f172a;">
                                            Tổng giá trị đơn hàng:
                                        </td>
                                        <td style="padding: 14px 10px 6px; text-align: right; font-weight: 700; font-size: 16px; color: #e11d48;">
                                            {{ number_format($order->total_price, 0, ',', '.') }}₫
                                        </td>
                                    </tr>
                                </tfoot>
                            </table>
                        </td>
                    </tr>

                    <!-- CTA Action Button -->
                    <tr>
                        <td align="center" style="padding: 20px 28px 32px;">
                            <a href="{{ route('admin.order.detail', $order->id) }}"
                               style="display: inline-block; background-color: #0284c7; color: #ffffff; text-decoration: none; padding: 12px 28px; font-size: 14px; font-weight: 600; border-radius: 8px; box-shadow: 0 2px 6px rgba(2,132,199,0.35);">
                                Xem chi tiết đơn hàng trong Quản trị
                            </a>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style="background-color: #f8fafc; padding: 18px 28px; text-align: center; font-size: 12px; color: #94a3b8; border-top: 1px solid #e2e8f0;">
                            Email tự động gửi từ hệ thống website An Vinh.<br>
                            Vui lòng không trả lời trực tiếp email này.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>

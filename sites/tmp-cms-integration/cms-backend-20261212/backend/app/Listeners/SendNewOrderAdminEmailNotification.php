<?php

namespace App\Listeners;

use App\Events\OrderPlaced;
use App\Mail\NewOrderAdminNotification;
use App\Models\SgoConfig;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendNewOrderAdminEmailNotification
{
    /**
     * Cache ID các đơn hàng đã được gửi thông báo trong request hiện tại để tránh gửi trùng
     *
     * @var array<int|string, bool>
     */
    protected static array $processedOrders = [];

    /**
     * Handle the event.
     */
    public function handle(OrderPlaced $event): void
    {
        try {
            $order = $event->order;
            if (empty($order) || empty($order->id)) {
                return;
            }

            // Tránh gửi trùng lặp email cho cùng một đơn hàng
            if (isset(self::$processedOrders[$order->id])) {
                return;
            }

            $siteConfig = SgoConfig::first();
            $smtp = $siteConfig?->smtp_config;

            if (empty($smtp) || empty($smtp['notify_new_order'])) {
                return;
            }

            $adminEmail = trim($smtp['admin_email'] ?? '');
            if (empty($adminEmail)) {
                return;
            }

            // Kiểm tra cấu hình SMTP tối thiểu trước khi gửi
            if (empty($smtp['mail_host']) || empty($smtp['mail_username']) || empty($smtp['mail_password'])) {
                Log::warning('Cấu hình SMTP chưa hoàn tất (thiếu Host, Username hoặc App Password), bỏ qua gửi email thông báo đơn hàng.', [
                    'order_code' => $order->code ?? null,
                ]);
                return;
            }

            // Thiết lập runtime config cho SMTP
            self::applySmtpConfig($smtp);

            // Gửi email đến danh sách admin (hỗ trợ nhiều email phân tách bằng dấu phẩy)
            $recipients = array_values(array_filter(array_map('trim', explode(',', $adminEmail)), function ($email) {
                return filter_var($email, FILTER_VALIDATE_EMAIL);
            }));

            if (!empty($recipients)) {
                Mail::to($recipients)->send(new NewOrderAdminNotification($order));
                self::$processedOrders[$order->id] = true;

                Log::info('Đã gửi email thông báo đơn hàng mới thành công đến quản trị viên.', [
                    'order_code' => $order->code ?? null,
                    'recipients' => $recipients,
                ]);
            }
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            if (!empty($smtp['mail_password'])) {
                $msg = str_replace($smtp['mail_password'], '***', $msg);
            }

            Log::error('Lỗi gửi email thông báo đơn hàng mới qua SMTP: ' . $msg, [
                'order_code' => $event->order->code ?? null,
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
        }
    }

    /**
     * Cấu hình động runtime settings cho mailer
     */
    public static function applySmtpConfig(array $smtp): void
    {
        $transport = !empty($smtp['mail_mailer']) ? $smtp['mail_mailer'] : 'smtp';
        $host = !empty($smtp['mail_host']) ? trim($smtp['mail_host']) : 'smtp.gmail.com';
        $port = !empty($smtp['mail_port']) ? (int) $smtp['mail_port'] : 587;
        $encryption = !empty($smtp['mail_encryption']) ? trim($smtp['mail_encryption']) : 'tls';
        $username = !empty($smtp['mail_username']) ? trim($smtp['mail_username']) : '';
        $password = !empty($smtp['mail_password']) ? trim($smtp['mail_password']) : '';
        $fromAddress = !empty($smtp['mail_from_address']) ? trim($smtp['mail_from_address']) : $username;
        $fromName = !empty($smtp['mail_from_name']) ? trim($smtp['mail_from_name']) : config('app.name', 'Hương Chất VN');

        Config::set('mail.default', $transport);
        Config::set('mail.mailers.smtp.transport', 'smtp');
        Config::set('mail.mailers.smtp.url', null);
        Config::set('mail.mailers.smtp.scheme', $port === 465 ? 'smtps' : 'smtp');
        Config::set('mail.mailers.smtp.timeout', 10);
        Config::set('mail.mailers.smtp.host', $host);
        Config::set('mail.mailers.smtp.port', $port);
        Config::set('mail.mailers.smtp.encryption', $encryption === 'none' ? null : $encryption);
        Config::set('mail.mailers.smtp.username', $username);
        Config::set('mail.mailers.smtp.password', $password);
        Config::set('mail.from.address', $fromAddress ?: 'no-reply@huongchat.vn');
        Config::set('mail.from.name', $fromName);

        // Reset singleton mail.manager để nhận config mới ngay lập tức (ngoại trừ khi đang dùng MailFake trong unit test)
        if (!app()->runningUnitTests() || !(Mail::getFacadeRoot() instanceof \Illuminate\Support\Testing\Fakes\MailFake)) {
            Mail::purge('smtp');
        }
    }

    /**
     * Dùng cho test suite để reset trạng thái đã gửi giữa các test cases
     */
    public static function resetProcessedOrders(): void
    {
        self::$processedOrders = [];
    }
}

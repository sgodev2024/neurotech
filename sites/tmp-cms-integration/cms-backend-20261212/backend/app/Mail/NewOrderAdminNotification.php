<?php

namespace App\Mail;

use App\Models\SgoOrder;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class NewOrderAdminNotification extends Mailable
{
    use Queueable, SerializesModels;

    public SgoOrder $order;

    /**
     * Create a new message instance.
     */
    public function __construct(SgoOrder $order)
    {
        $this->order = $order;
    }

    /**
     * Build the message.
     */
    public function build(): self
    {
        $order = $this->order->loadMissing(['products']);

        return $this->subject("[An Vinh] Có đơn hàng mới - #{$order->code}")
                    ->view('emails.orders.new_order_admin')
                    ->with([
                        'order' => $order,
                    ]);
    }
}

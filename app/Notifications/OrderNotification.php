<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class OrderNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Order $order,
        public string $type,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'order_id' => $this->order->id,
            'order_number' => $this->order->order_number,
            'type' => $this->type,
            'message' => $this->message(),
            'url' => route('customer.orders.show', $this->order->order_number),
        ];
    }

    private function message(): string
    {
        $number = $this->order->order_number;

        return match ($this->type) {
            'paid' => "Pembayaran pesanan #{$number} berhasil dikonfirmasi.",
            'shipped' => 'Pesanan Anda telah dikirim! Nomor resi: '.$this->order->tracking_number,
            'digital_notes' => 'Kredensial produk digital manual Anda telah dikirim!',
            'completed' => "Pesanan #{$number} telah selesai. Terima kasih telah berbelanja!",
            default => "Pembaruan pada pesanan #{$number}.",
        };
    }
}

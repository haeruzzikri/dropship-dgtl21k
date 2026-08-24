<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Support\Str;
use Midtrans\Config;
use Midtrans\Snap;

class MidtransService
{
    protected string $serverKey;

    protected string $clientKey;

    protected bool $production;

    protected bool $sanitized;

    protected bool $is3ds;

    protected bool $mock;

    public function __construct()
    {
        $this->serverKey = (string) config('midtrans.server_key');
        $this->clientKey = (string) config('midtrans.client_key');
        $this->production = (bool) config('midtrans.is_production');
        $this->sanitized = (bool) config('midtrans.is_sanitized', true);
        $this->is3ds = (bool) config('midtrans.is_3ds', true);
        $this->mock = $this->serverKey === '' || $this->clientKey === '';

        // Konfigurasi global SDK Midtrans hanya saat kredensial tersedia.
        if (! $this->mock) {
            Config::$serverKey = $this->serverKey;
            Config::$clientKey = $this->clientKey;
            Config::$isProduction = $this->production;
            Config::$isSanitized = $this->sanitized;
            Config::$is3ds = $this->is3ds;
        }
    }

    public function isMock(): bool
    {
        return $this->mock;
    }

    public function clientKey(): string
    {
        return $this->clientKey;
    }

    public function snapJsUrl(): string
    {
        return $this->production
            ? 'https://app.midtrans.com/snap/snap.js'
            : 'https://app.sandbox.midtrans.com/snap/snap.js';
    }

    /**
     * Token Snap untuk popup pembayaran di frontend.
     */
    public function getSnapToken(Order $order): string
    {
        if ($this->mock) {
            return 'mock-'.Str::uuid()->toString();
        }

        return $this->snapTokenFromSdk($this->payload($order));
    }

    /**
     * Alias kompatibilitas untuk pemanggil lama.
     */
    public function createTransaction(Order $order): string
    {
        return $this->getSnapToken($order);
    }

    /**
     * Panggilan SDK resmi Midtrans; dipisah agar mudah di-mock pada pengujian.
     */
    protected function snapTokenFromSdk(array $payload): string
    {
        return (string) Snap::getSnapToken($payload);
    }

    public function isSignatureVerified(string $orderId, string $statusCode, string $grossAmount, string $signature): bool
    {
        $computed = hash('sha512', $orderId.$statusCode.$grossAmount.$this->serverKey);

        return hash_equals($computed, $signature);
    }

    protected function payload(Order $order): array
    {
        $items = $order->items()->with('product')->get()->map(function (OrderItem $item) {
            return [
                'id' => (string) $item->product_id,
                'price' => (int) $item->price,
                'quantity' => $item->quantity,
                'name' => Str::limit($item->product->title, 50),
            ];
        })->values()->all();

        if ((int) $order->shipping_fee > 0) {
            $items[] = ['id' => 'SHIPPING', 'price' => (int) $order->shipping_fee, 'quantity' => 1, 'name' => 'Ongkos Kirim'];
        }

        if ((int) $order->discount_amount > 0) {
            $items[] = ['id' => 'DISCOUNT', 'price' => -(int) $order->discount_amount, 'quantity' => 1, 'name' => 'Diskon Promo'];
        }

        $address = $order->shipping_address_json ?? [];

        // Expiry tidak dikirim eksplisit (custom_expiry dihapus): biarkan Midtrans
        // memakai default 24 jam dengan waktu server mereka, agar tidak bentrok
        // zona waktu antara mesin lokal dan server Midtrans.
        return [
            'transaction_details' => [
                'order_id' => $order->order_number,
                'gross_amount' => (int) $order->grand_total,
            ],
            'item_details' => $items,
            'customer_details' => [
                'first_name' => $address['recipient_name'] ?? $order->user->name,
                'email' => $order->user->email,
                'phone' => $address['phone'] ?? null,
            ],
            'enabled_payments' => config('midtrans.enabled_payments'),
        ];
    }
}

<x-mail::message>
# Pesanan Anda Sedang Dalam Perjalanan! 🚚

Kabar gembira! Pesanan Anda dengan nomor tagihan **#{{ $order->order_number }}** telah kami serahkan ke kurir.

Anda dapat melacak status pengiriman melalui dashboard pelanggan DGTL21K menggunakan resi: **{{ $order->tracking_number }}**

<x-mail::panel>
**Nomor Resi:** {{ $order->tracking_number }}
</x-mail::panel>

**Ringkasan Pesanan:**
@foreach ($order->items as $item)
- {{ $item->product->title }} x{{ $item->quantity }} — Rp {{ number_format($item->subtotal, 0, ',', '.') }}
@endforeach

Total pembayaran: **Rp {{ number_format($order->grand_total, 0, ',', '.') }}**

Terima kasih telah berbelanja di DGTL21K!

Salam,
{{ config('app.name') }}
</x-mail::message>

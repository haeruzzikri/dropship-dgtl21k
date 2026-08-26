<?php

namespace App\Http\Controllers;

use App\Models\Discount;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\CartService;
use App\Services\MidtransService;
use App\Services\ShippingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;

class CheckoutController extends Controller
{
    public function __construct(
        protected CartService $cart,
        protected ShippingService $shipping,
        protected MidtransService $midtrans,
    ) {}

    public function index(): RedirectResponse|View
    {
        $items = $this->cart->items();

        if ($items->isEmpty()) {
            return redirect()->route('cart.index')
                ->with('error', 'Keranjang Anda masih kosong. Silakan pilih produk terlebih dahulu.');
        }

        $addresses = auth()->user()->shippingAddresses()->latest()->get();

        $totalWeight = $this->cart->totalWeight();
        $shippingOptions = null;

        // Keranjang pure digital: bebas ongkir, form kurir & alamat tidak ditampilkan.
        $isPureDigital = ! $this->cart->hasPhysicalItems();

        if (! $isPureDigital && $defaultAddress = $addresses->first()) {
            if (filled($defaultAddress->destination_id)) {
                try {
                    $costs = $this->shipping->checkoutCosts($defaultAddress->destination_id, $items);
                    $shippingOptions = $costs['options'];
                } catch (RuntimeException) {
                    $shippingOptions = null;
                }
            }
        }

        return view('checkout.index', [
            'items' => $items,
            'addresses' => $addresses,
            'totalProductAmount' => $this->cart->totalAmount(),
            'totalWeight' => $totalWeight,
            'shippingOptions' => $shippingOptions,
            'isPureDigital' => $isPureDigital,
        ]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $hasPhysical = $this->cart->hasPhysicalItems();

        // Alamat hanya wajib jika ada produk fisik yang harus dikirim.
        $validated = $request->validate([
            'address_id' => [Rule::requiredIf($hasPhysical), 'integer'],
            'discount_code' => ['nullable', 'string', 'max:50'],
            'shipping_level' => ['nullable', Rule::in(['hemat', 'reguler'])],
            'customer_note' => ['nullable', 'string', 'max:500'],
        ]);

        $items = $this->cart->items();

        if ($items->isEmpty()) {
            return redirect()->route('cart.index')
                ->with('status', 'Keranjang Anda kosong.');
        }

        $totalProductAmount = $this->cart->totalAmount();

        if ($hasPhysical) {
            $address = auth()->user()->shippingAddresses()->find($validated['address_id'] ?? null);

            if (! $address) {
                throw ValidationException::withMessages(['address_id' => 'Alamat pengiriman tidak ditemukan.']);
            }

            if (blank($address->destination_id)) {
                throw ValidationException::withMessages(['shipping' => 'Alamat pengiriman belum memiliki destinasi yang valid. Silakan perbarui alamat Anda.']);
            }

            try {
                $costs = $this->shipping->checkoutCosts($address->destination_id, $items);
            } catch (RuntimeException $e) {
                throw ValidationException::withMessages(['shipping' => $e->getMessage()]);
            }

            // Level layanan global pilihan pembeli: hemat (default) atau reguler.
            $selectedOption = $costs['options'][$validated['shipping_level'] ?? 'hemat'];

            $shippingFee = (int) $selectedOption['fee'];
            $shippingMarkup = (int) array_sum(array_column($selectedOption['packages'], 'markup'));
        } else {
            // Pure digital: tanpa pengiriman, ongkir nol.
            $address = null;
            $selectedOption = null;
            $shippingFee = 0;
            $shippingMarkup = 0;
        }

        $discountCode = null;
        $discountAmount = 0;

        if (! blank($validated['discount_code'] ?? null)) {
            $discount = Discount::where('code', $validated['discount_code'])->first();

            if (! $discount || ! $discount->isValid()) {
                throw ValidationException::withMessages(['discount_code' => 'Kode promo tidak valid atau sudah kedaluwarsa.']);
            }

            if ($discount->min_order_amount !== null && $totalProductAmount < (int) $discount->min_order_amount) {
                throw ValidationException::withMessages([
                    'discount_code' => 'Minimal belanja untuk promo ini adalah Rp '.number_format((int) $discount->min_order_amount, 0, ',', '.'),
                ]);
            }

            $discountAmount = $discount->type === 'percentage'
                ? min((int) round($totalProductAmount * (int) $discount->value / 100), $totalProductAmount)
                : min((int) $discount->value, $totalProductAmount);

            $discountCode = $discount->code;
        }

        $grandTotal = $totalProductAmount - $discountAmount + $shippingFee;

        // Snapshot alamat lengkap agar siap di-copy ke kurir/Shopee tanpa lookup API lagi,
        // plus breakdown ongkir per paket/origin supplier untuk transparansi admin.
        $order = DB::transaction(function () use ($items, $address, $selectedOption, $totalProductAmount, $shippingFee, $shippingMarkup, $discountCode, $discountAmount, $grandTotal, $validated) {
            $order = Order::create([
                'order_number' => $this->generateOrderNumber(),
                'user_id' => auth()->id(),
                'total_product_amount' => $totalProductAmount,
                'shipping_fee' => $shippingFee,
                'shipping_markup' => $shippingMarkup,
                'discount_code' => $discountCode,
                'discount_amount' => $discountAmount,
                'grand_total' => $grandTotal,
                'status' => 'pending',
                'shipping_address_json' => $address ? [
                    'recipient_name' => $address->recipient_name,
                    'phone' => $address->phone,
                    'destination_id' => $address->destination_id,
                    'detail_address' => $address->detail_address,
                    'district_name' => $address->district_name,
                    'city_name' => $address->city_name,
                    'province_name' => $address->province_name,
                    'postal_code' => $address->postal_code,
                ] : null,
                'shipping_packages_json' => $selectedOption['packages'] ?? null,
                'shipping_courier' => $selectedOption['label'] ?? null,
                'customer_note' => $validated['customer_note'] ?? null,
            ]);

            foreach ($items as $item) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $item->product_id,
                    'quantity' => $item->quantity,
                    'price' => $item->product->price,
                    'subtotal' => $item->subtotal(),
                ]);

                $item->product->decrement('stock', $item->quantity);
            }

            // Memastikan customer_note terisi dan dipaksa simpan
            $order->customer_note = request('customer_note') ?? $validated['customer_note'] ?? null;
            $order->save();

            return $order;
        });

        $this->cart->clear();

        $snapToken = $this->midtrans->createTransaction($order);
        $order->update(['snap_token' => $snapToken]);

        // AJAX dari halaman checkout: frontend memakai snap_token untuk popup Midtrans Snap.
        if ($request->expectsJson()) {
            return response()->json([
                'snap_token' => $snapToken,
                'mock' => $this->midtrans->isMock(),
                'order_number' => $order->order_number,
                'redirect_url' => route('customer.orders.show', $order),
            ]);
        }

        return redirect()->route('customer.orders.show', $order)
            ->with('status', 'Pesanan berhasil dibuat. Silakan selesaikan pembayaran.');
    }

    protected function generateOrderNumber(): string
    {
        // Timestamp penuh + random alfanumerik: praktis mustahil berulang
        // meskipun database di-reset, sehingga order_id Snap tidak duplikat.
        return 'DGT-'.date('YmdHis').'-'.strtoupper(Str::random(6));
    }
}

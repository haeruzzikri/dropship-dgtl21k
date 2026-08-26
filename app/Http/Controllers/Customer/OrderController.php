<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\MidtransService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(): View
    {
        $orders = auth()->user()->orders()
            ->with(['items.product'])
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('orders.index', compact('orders'));
    }

    public function show(Order $order): View
    {
        abort_unless($order->user_id === auth()->id(), 403);

        $order->load(['items.product', 'reviews']);

        return view('orders.show', [
            'order' => $order,
            'isMock' => str_starts_with((string) $order->snap_token, 'mock-'),
            'snapJsUrl' => app(MidtransService::class)->snapJsUrl(),
            'clientKey' => app(MidtransService::class)->clientKey(),
        ]);
    }

    public function mockSuccess(Order $order, MidtransService $midtrans): RedirectResponse
    {
        abort_unless($order->user_id === auth()->id(), 403);
        abort_unless($midtrans->isMock(), 403, 'Mode simulasi hanya tersedia saat Midtrans belum dikonfigurasi.');
        abort_unless(str_starts_with((string) $order->snap_token, 'mock-'), 403);

        $order->markAsPaid('mock');

        return redirect()->route('customer.orders.show', $order)
            ->with('status', 'Pembayaran simulasi berhasil. Pesanan Anda sedang diproses.');
    }
}

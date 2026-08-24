<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Notifications\OrderShippedNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(): View
    {
        $orders = Order::query()
            ->with(['user', 'items.product'])
            ->latest()
            ->paginate(15);

        return view('admin.orders.index', compact('orders'));
    }

    public function show(Order $order): View
    {
        $order->load(['user', 'items.product']);

        return view('admin.orders.show', compact('order'));
    }

    public function ship(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'tracking_number' => ['required', 'string', 'max:100'],
        ]);

        $order->update([
            'tracking_number' => $validated['tracking_number'],
            'status' => 'shipped',
        ]);

        $order->user->notify(new OrderShippedNotification($order));

        return redirect()->route('admin.orders.show', $order)
            ->with('status', 'Nomor resi disimpan dan email notifikasi terkirim ke pelanggan.');
    }

    public function updateStatus(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(['processing', 'completed', 'cancelled'])],
        ]);

        if ($validated['status'] === 'cancelled') {
            $order->markAsCancelled();
        } else {
            $order->update(['status' => $validated['status']]);
        }

        return redirect()->route('admin.orders.show', $order)
            ->with('status', 'Status pesanan diperbarui.');
    }
}

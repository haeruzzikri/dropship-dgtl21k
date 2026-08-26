<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Notifications\OrderNotification;
use App\Notifications\OrderShippedNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrderController extends Controller
{
    private const STATUSES = ['pending', 'paid', 'processing', 'shipped', 'completed', 'cancelled'];

    public function index(Request $request): View
    {
        // Index hanya butuh data user + jumlah item (withCount),
        // bukan seluruh baris item & produk per pesanan.
        $orders = Order::query()
            ->with('user')
            ->withCount('items')
            ->when($request->filled('search'), function ($query) use ($request) {
                $term = '%'.$request->string('search').'%';

                $query->where(function ($inner) use ($term) {
                    $inner->where('order_number', 'like', $term)
                        ->orWhereHas('user', function ($user) use ($term) {
                            $user->where('name', 'like', $term)
                                ->orWhere('email', 'like', $term);
                        });
                });
            })
            ->when($request->filled('status'), function ($query) use ($request) {
                // Whitelist agar nilai tak dikenal diabaikan, bukan error.
                $status = $request->string('status')->toString();

                if (in_array($status, self::STATUSES, true)) {
                    $query->where('status', $status);
                }
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.orders.index', [
            'orders' => $orders,
            'statuses' => self::STATUSES,
        ]);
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
        $order->user->notify(new OrderNotification($order, 'shipped'));

        return redirect()->route('admin.orders.show', $order)
            ->with('status', 'Nomor resi disimpan dan email notifikasi terkirim ke pelanggan.');
    }

    public function saveDigitalNotes(Request $request, Order $order): RedirectResponse
    {
        // Kredensial kini per-item: items[itemId][digital_notes].
        $validated = $request->validate([
            'items' => ['nullable', 'array'],
            'items.*.digital_notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $submitted = $validated['items'] ?? [];

        foreach ($submitted as $itemId => $payload) {
            // Hanya item milik order ini yang boleh diperbarui.
            /** @var OrderItem|null $item */
            $item = $order->items()->find($itemId);

            if (! $item) {
                continue;
            }

            $notes = trim($payload['digital_notes'] ?? '');

            if ($notes === '') {
                continue;
            }

            $item->update(['digital_notes' => $notes]);
        }

        // Snapshot gabungan ke orders.digital_notes agar halaman pesanan pembeli
        // (yang menampilkan catatan level order) tetap menampilkan semua kredensial.
        $combined = $order->items()
            ->whereNotNull('digital_notes')
            ->where('digital_notes', '!=', '')
            ->get()
            ->filter(fn (OrderItem $item) => $item->product && $item->product->type === 'digital_manual')
            ->map(fn (OrderItem $item) => "=== {$item->product->title} ===\n{$item->digital_notes}")
            ->implode("\n\n");

        if ($combined !== '') {
            $order->update(['digital_notes' => $combined]);
            $order->user->notify(new OrderNotification($order, 'digital_notes'));
        } elseif ($order->items()->whereNotNull('digital_notes')->count() > 0) {
            $order->update(['digital_notes' => null]);
        }

        return redirect()->route('admin.orders.show', $order)
            ->with('status', 'Catatan kredensial digital disimpan dan tampil di halaman pesanan pembeli.');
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

            if ($validated['status'] === 'completed') {
                $order->user->notify(new OrderNotification($order, 'completed'));
            }
        }

        return redirect()->route('admin.orders.show', $order)
            ->with('status', 'Status pesanan diperbarui.');
    }
}

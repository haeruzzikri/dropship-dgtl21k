<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'order_id' => ['required', 'integer', 'exists:orders,id'],
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        $order = auth()->user()->orders()->find($validated['order_id']);

        abort_unless($order, 403);
        abort_unless($order->status === 'completed', 403, 'Ulasan hanya dapat diberikan untuk pesanan yang sudah selesai.');

        $order->load('items');

        abort_unless(
            $order->items->contains('product_id', (int) $validated['product_id']),
            403,
            'Anda hanya dapat mengulas produk yang ada di pesanan ini.',
        );

        $alreadyReviewed = Review::where('user_id', auth()->id())
            ->where('order_id', $order->id)
            ->where('product_id', $validated['product_id'])
            ->exists();

        abort_if($alreadyReviewed, 409, 'Anda sudah mengirim ulasan untuk produk ini pada pesanan tersebut.');

        Review::create([
            'user_id' => auth()->id(),
            'product_id' => $validated['product_id'],
            'order_id' => $order->id,
            'rating' => (int) $validated['rating'],
            'comment' => $validated['comment'] ?? null,
            'is_approved' => true,
        ]);

        return redirect()->route('customer.orders.show', $order)
            ->with('status', 'Terima kasih! Ulasan Anda berhasil dikirim.');
    }
}
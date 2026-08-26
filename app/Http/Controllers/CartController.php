<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function __construct(
        protected CartService $cart,
    ) {}

    public function index(): View
    {
        $items = $this->cart->items();

        return view('cart.index', [
            'items' => $items,
            'totalAmount' => $this->cart->totalAmount(),
            'totalWeight' => $this->cart->totalWeight(),
        ]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:99'],
        ]);

        $product = Product::active()->findOrFail($validated['product_id']);

        $currentQuantity = $this->cart->quantityOf($product->id);

        if ($currentQuantity + $validated['quantity'] > $product->stock) {
            if ($request->ajax()) {
                return response()->json(['message' => 'Stok produk tidak mencukupi.'], 422);
            }

            return back()->withErrors(['quantity' => 'Stok produk tidak mencukupi.']);
        }

        $this->cart->add($product->id, $validated['quantity']);

        // AJAX kartu produk (homepage/katalog): UI diperbarui tanpa reload halaman.
        if ($request->ajax()) {
            return response()->json([
                'message' => 'Produk ditambahkan ke keranjang.',
                'cart_count' => $this->cart->count(),
            ]);
        }

        return back()->with('status', 'Produk ditambahkan ke keranjang.');
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'quantity' => ['required', 'integer', 'min:0', 'max:99'],
        ]);

        $product = Product::find($validated['product_id']);

        if ($product && $validated['quantity'] > $product->stock) {
            return back()->withErrors(['quantity' => 'Stok produk tidak mencukupi.']);
        }

        $this->cart->update($validated['product_id'], $validated['quantity']);

        return redirect()->route('cart.index');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $this->cart->remove($product->id);

        return redirect()->route('cart.index');
    }

    public function clear(): RedirectResponse
    {
        $this->cart->clear();

        return redirect()->route('cart.index')->with('status', 'Keranjang berhasil dikosongkan.');
    }
}

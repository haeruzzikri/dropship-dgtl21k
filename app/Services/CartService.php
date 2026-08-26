<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\User;
use Illuminate\Support\Collection;

class CartService
{
    public function current(): Cart
    {
        if (auth()->check()) {
            return $this->userCart(auth()->user());
        }

        return $this->sessionCart();
    }

    public function items(): Collection
    {
        return $this->current()->items()->with('product')->get();
    }

    public function count(): int
    {
        $cart = $this->existingCart();

        return $cart ? $cart->count() : 0;
    }

    public function totalAmount(): int
    {
        // Agregat di database (SUM join products) — tanpa menghidrasi semua item.
        return (int) $this->current()->items()
            ->join('products', 'products.id', '=', 'cart_items.product_id')
            ->selectRaw('SUM(products.price * cart_items.quantity) as total')
            ->value('total');
    }

    public function totalWeight(): int
    {
        // Berat ongkir hanya dihitung dari produk fisik; produk digital bebas ongkir.
        return (int) $this->current()->items()
            ->join('products', 'products.id', '=', 'cart_items.product_id')
            ->where('products.type', 'physical')
            ->selectRaw('SUM(COALESCE(products.weight_grams, 0) * cart_items.quantity) as total')
            ->value('total');
    }

    /**
     * True jika keranjang memuat minimal satu produk fisik (perlu pengiriman).
     */
    public function hasPhysicalItems(): bool
    {
        return $this->current()->items()
            ->whereHas('product', fn ($query) => $query->where('type', 'physical'))
            ->exists();
    }

    /**
     * Kuantitas produk tertentu di keranjang saat ini (0 jika belum ada).
     */
    public function quantityOf(int $productId): int
    {
        return (int) $this->current()->items()
            ->where('product_id', $productId)
            ->value('quantity');
    }

    public function add(int $productId, int $quantity): CartItem
    {
        $cart = $this->current();
        $item = $cart->items()->where('product_id', $productId)->first();

        if ($item) {
            $item->increment('quantity', $quantity);
        } else {
            $item = $cart->items()->create(['product_id' => $productId, 'quantity' => $quantity]);
        }

        return $item;
    }

    public function update(int $productId, int $quantity): void
    {
        $cart = $this->current();
        $item = $cart->items()->where('product_id', $productId)->first();

        if (! $item) {
            return;
        }

        if ($quantity <= 0) {
            $item->delete();

            return;
        }

        $item->update(['quantity' => $quantity]);
    }

    public function remove(int $productId): void
    {
        $this->current()->items()->where('product_id', $productId)->delete();
    }

    public function clear(): void
    {
        $this->current()->items()->delete();
    }

    protected function existingCart(): ?Cart
    {
        if (auth()->check()) {
            return Cart::where('user_id', auth()->id())->first();
        }

        return Cart::where('session_id', session()->getId())->whereNull('user_id')->first();
    }

    protected function userCart(User $user): Cart
    {
        $cart = Cart::firstOrCreate(['user_id' => $user->id]);

        $sessionCart = Cart::where('session_id', session()->getId())
            ->whereNull('user_id')
            ->first();

        if ($sessionCart && $sessionCart->items()->exists()) {
            // Satu query untuk kuantitas produk yang sudah ada di keranjang user,
            // bukan SELECT per item (menghindari N+1 saat merge keranjang guest).
            $existingQuantities = $cart->items()
                ->pluck('quantity', 'product_id');

            $newItems = [];

            foreach ($sessionCart->items as $item) {
                if (($existingQuantities[$item->product_id] ?? 0) > 0) {
                    $cart->items()
                        ->where('product_id', $item->product_id)
                        ->increment('quantity', $item->quantity);
                } else {
                    $newItems[] = ['product_id' => $item->product_id, 'quantity' => $item->quantity];
                }
            }

            if ($newItems !== []) {
                $cart->items()->createMany($newItems);
            }

            $sessionCart->delete();
        }

        return $cart;
    }

    protected function sessionCart(): Cart
    {
        return Cart::firstOrCreate(
            ['session_id' => session()->getId()],
            ['user_id' => null],
        );
    }
}

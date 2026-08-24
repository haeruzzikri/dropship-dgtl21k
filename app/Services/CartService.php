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
        return (int) $this->items()->sum(fn (CartItem $item) => $item->subtotal());
    }

    public function totalWeight(): int
    {
        return (int) $this->items()->sum(
            fn (CartItem $item) => ($item->product->weight_grams ?? 0) * $item->quantity
        );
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
            foreach ($sessionCart->items as $item) {
                $existing = $cart->items()->where('product_id', $item->product_id)->first();

                if ($existing) {
                    $existing->increment('quantity', $item->quantity);
                } else {
                    $cart->items()->create(['product_id' => $item->product_id, 'quantity' => $item->quantity]);
                }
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

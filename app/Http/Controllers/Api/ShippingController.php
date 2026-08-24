<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\CartService;
use App\Services\ShippingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use RuntimeException;

class ShippingController extends Controller
{
    public function __construct(
        protected ShippingService $shipping,
        protected CartService $cart,
    ) {}

    /**
     * Pencarian destinasi domestik Komerce (menggantikan endpoint provinces & cities).
     */
    public function destinations(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['required', 'string', 'min:3', 'max:100'],
        ]);

        return response()->json([
            'mock' => $this->shipping->isMock(),
            'data' => $this->shipping->searchDestinations($validated['search']),
        ]);
    }

    public function cost(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'destination' => ['required', 'string', 'max:20'],
            'weight' => ['required', 'integer', 'min:1'],
            'courier' => ['required', 'string', Rule::in(config('rajaongkir.couriers'))],
        ]);

        try {
            $result = $this->shipping->calculateCost(
                $this->shipping->resolveOrigin(),
                $validated['destination'],
                $validated['weight'],
                $validated['courier'],
            );
        } catch (RuntimeException $e) {
            abort(422, $e->getMessage());
        }

        return response()->json([
            'mock' => $this->shipping->isMock(),
            'data' => $result,
        ]);
    }

    public function standard(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'destination' => ['required', 'string', 'max:20'],
            'weight' => ['required', 'integer', 'min:1'],
        ]);

        try {
            $option = $this->shipping->standardCost(
                $validated['destination'],
                $validated['weight'],
            );
        } catch (RuntimeException $e) {
            abort(422, $e->getMessage());
        }

        return response()->json([
            'mock' => $this->shipping->isMock(),
            'data' => $option,
        ]);
    }

    /**
     * Ongkir checkout multi-origin: item keranjang dikelompokkan per origin produk.
     */
    public function checkoutCost(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'address_id' => ['required', 'integer'],
        ]);

        $address = auth()->user()->shippingAddresses()->find($validated['address_id']);

        abort_if(! $address, 422, 'Alamat pengiriman tidak ditemukan.');
        abort_if(blank($address->destination_id), 422, 'Alamat belum memiliki destinasi yang valid.');

        try {
            $costs = $this->shipping->checkoutCosts($address->destination_id, $this->cart->items());
        } catch (RuntimeException $e) {
            abort(422, $e->getMessage());
        }

        return response()->json([
            'mock' => $this->shipping->isMock(),
            'data' => $costs,
        ]);
    }
}

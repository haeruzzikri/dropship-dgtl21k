<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DiscountRequest;
use App\Models\Discount;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class DiscountController extends Controller
{
    public function index(): View
    {
        return view('admin.discounts.index', [
            'discounts' => Discount::query()->latest()->paginate(10)->withQueryString(),
        ]);
    }

    public function create(): View
    {
        return view('admin.discounts.form', [
            'discount' => new Discount,
        ]);
    }

    public function store(DiscountRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active');

        Discount::create($data);

        return redirect()->route('admin.discounts.index')
            ->with('status', 'Kode promo berhasil ditambahkan.');
    }

    public function edit(Discount $discount): View
    {
        return view('admin.discounts.form', compact('discount'));
    }

    public function update(DiscountRequest $request, Discount $discount): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active');

        $discount->update($data);

        return redirect()->route('admin.discounts.index')
            ->with('status', 'Kode promo berhasil diperbarui.');
    }

    public function destroy(Discount $discount): RedirectResponse
    {
        $discount->delete();

        return redirect()->route('admin.discounts.index')
            ->with('status', 'Kode promo berhasil dihapus.');
    }
}

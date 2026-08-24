<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\AddressRequest;
use App\Models\ShippingAddress;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AddressController extends Controller
{
    public function index(): View
    {
        $addresses = auth()->user()->shippingAddresses()->latest()->get();

        return view('customer.addresses.index', [
            'addresses' => $addresses,
        ]);
    }

    public function store(AddressRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['user_id'] = auth()->id();
        $data['is_primary'] = $request->boolean('is_primary');

        if ($data['is_primary']) {
            $this->clearPrimary();
        }

        ShippingAddress::create($data);

        return redirect()->route('customer.addresses.index')
            ->with('status', 'Alamat berhasil ditambahkan.');
    }

    public function update(AddressRequest $request, ShippingAddress $address): RedirectResponse
    {
        abort_unless($address->user_id === auth()->id(), 403);

        $data = $request->validated();
        $data['is_primary'] = $request->boolean('is_primary');

        if ($data['is_primary']) {
            $this->clearPrimary();
        }

        $address->update($data);

        return redirect()->route('customer.addresses.index')
            ->with('status', 'Alamat berhasil diperbarui.');
    }

    public function destroy(ShippingAddress $address): RedirectResponse
    {
        abort_unless($address->user_id === auth()->id(), 403);

        $address->delete();

        if (auth()->user()->shippingAddresses()->where('is_primary', true)->doesntExist()) {
            auth()->user()->shippingAddresses()->latest()->first()?->update(['is_primary' => true]);
        }

        return redirect()->route('customer.addresses.index')
            ->with('status', 'Alamat berhasil dihapus.');
    }

    protected function clearPrimary(): void
    {
        auth()->user()->shippingAddresses()->update(['is_primary' => false]);
    }
}

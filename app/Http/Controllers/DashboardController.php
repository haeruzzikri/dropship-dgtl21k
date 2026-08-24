<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();

        return view('dashboard', [
            'ordersCount' => $user->orders()->count(),
            'addressesCount' => $user->shippingAddresses()->count(),
            'orders' => $user->orders()->latest()->paginate(10),
        ]);
    }
}

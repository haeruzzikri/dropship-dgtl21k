<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Models\Visitor;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        return view('admin.dashboard', [
            'ordersCount' => Order::count(),
            'pendingOrdersCount' => Order::where('status', 'pending')->count(),
            'productsCount' => Product::count(),
            'customersCount' => User::where('role', 'customer')->count(),
            'revenue' => (float) Order::whereIn('status', ['paid', 'processing', 'shipped', 'completed'])
                ->sum('grand_total'),
            'visitorsToday' => Visitor::where('visited_date', today()->toDateString())->count(),
            'visitorsTotal' => Visitor::count(),
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $products = Product::with(['category', 'gallery'])
            ->where('is_active', true)
            ->latest()
            ->take(12)
            ->get();

        return view('landing', [
            'products' => $products,
        ]);
    }
}
